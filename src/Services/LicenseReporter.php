<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Models\Organization;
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
            ])->values()->all(),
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
