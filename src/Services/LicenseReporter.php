<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Reports this product's organizations and their subscription state to the shared
 * license.axcore.org server, so Fahad sees signups/active/expiring across all 4 products
 * from one dashboard. Runs on Laravel's scheduler (see CoreSaasServiceProvider::boot()).
 * Requests are HMAC-signed with a per-product secret, the same pattern axcore-agent-hub
 * already uses for its own signed actions.
 */
class LicenseReporter
{
    /** @var (callable(Organization): array<string,int|float>)|null */
    private static $metricsResolver = null;

    /** Products register their own usage numbers (members, patients...) for the dashboard. */
    public static function metricsUsing(callable $resolver): void
    {
        self::$metricsResolver = $resolver;
    }

    /** Who owns the account, when they started, how big it is, when anyone last used it. */
    private function profile(Organization $org): array
    {
        $users = DB::table('users')->where('organization_id', $org->id)->orderBy('id')->get(['id', 'name', 'email']);
        $owner = $users->first();
        $lastActive = null;
        try {
            $ts = $users->isEmpty() ? null : DB::table('sessions')->whereIn('user_id', $users->pluck('id'))->max('last_activity');
            $lastActive = $ts ? date('c', (int) $ts) : null;
        } catch (\Throwable) {
        }
        $metrics = [];
        try {
            $metrics = self::$metricsResolver ? (self::$metricsResolver)($org) : [];
        } catch (\Throwable $e) {
            Log::warning('LicenseReporter: metrics failed: '.$e->getMessage());
        }

        return [
            'owner_name' => $owner->name ?? null,
            'owner_email' => $org->billing_email ?: ($owner->email ?? null),
            'login_email' => $owner->email ?? null,
            'users_count' => $users->count(),
            'last_active_at' => $lastActive,
            'metrics' => $metrics,
        ];
    }

    public function reportAll(): void
    {
        $url = rtrim(config('core-saas.license_server.url'), '/').'/api/report';
        $secret = config('core-saas.license_server.secret');

        if (! $secret) {
            Log::warning('LicenseReporter: no license_server secret configured, skipping report.');
            return;
        }

        $payload = [
            'product' => config('core-saas.product'),
            'reported_at' => now()->toIso8601String(),
            'organizations' => Organization::with('activeSubscription')->get()->map(fn (Organization $org) => [
                'org_ref' => (string) $org->id,
                'name' => $org->name,
                'plan' => $org->activeSubscription?->plan,
                'status' => $org->activeSubscription?->status ?? 'none',
                'trial_ends_at' => $org->activeSubscription?->trial_ends_at,
                'renews_at' => $org->activeSubscription?->renews_at,
                'created_at' => $org->created_at,
            ] + $this->profile($org))->values()->all(),
        ];

        $body = json_encode($payload);
        $signature = hash_hmac('sha256', $body, $secret);

        $response = Http::withBody($body, 'application/json')
            ->withHeaders(['X-Axcore-Signature' => $signature])
            ->timeout(15)
            ->post($url);

        if (! $response->successful()) {
            Log::error('LicenseReporter: report to license.axcore.org failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }
    }
}
