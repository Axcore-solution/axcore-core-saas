<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Exceptions\BillingException;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Models\PlanSubscription;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client of the central billing hub (license.axcore.org). The hub owns Stripe/PayPal, prices and
 * subscription state; the app only asks it for a checkout URL, reads/cancels the state and receives
 * its push (see LicenseBillingWebhookController). Requests are signed with
 * X-Axcore-Signature = hex HMAC-SHA256(raw body, core-saas.license_server.secret) and carry "ts".
 */
class LicenseBilling
{
    public const PLANS = ['monthly', 'yearly'];
    public const PROVIDERS = ['stripe', 'paypal'];
    public const STATUSES = ['none', 'active', 'past_due', 'cancelled'];
    public const CURRENCIES = ['USD', 'EUR', 'GBP'];
    public const TS_WINDOW = 300;

    public static function sign(string $rawBody, string $secret): string
    {
        return hash_hmac('sha256', $rawBody, $secret);
    }

    /** Timing-safe check of a signature and of the "ts" (unix seconds, +-300 s) inside the JSON body. */
    public static function verify(string $rawBody, ?string $signature, ?string $secret, ?int $now = null): bool
    {
        if (! $secret || ! $signature || ! hash_equals(self::sign($rawBody, $secret), strtolower(trim($signature)))) {
            return false;
        }

        $decoded = json_decode($rawBody, true);
        $ts = is_array($decoded) ? ($decoded['ts'] ?? null) : null;

        return is_numeric($ts) && abs(($now ?? time()) - (int) $ts) <= self::TS_WINDOW;
    }

    /** Returns the hub-hosted checkout URL to redirect the browser to. */
    public function checkout(Organization $org, string $plan, string $provider, ?string $currency = null): string
    {
        if (! in_array($plan, self::PLANS, true) || ! in_array($provider, self::PROVIDERS, true)) {
            throw new BillingException(__('core-saas::billing.checkout_failed'));
        }

        $currency = $currency && in_array(strtoupper($currency), self::CURRENCIES, true) ? strtoupper($currency) : $org->billingCurrency();
        $return = route('billing.index');

        $data = $this->call('checkout', [
            'product' => (string) config('core-saas.product'),
            'org_ref' => (string) $org->id,
            'org_name' => (string) $org->name,
            'email' => (string) ($org->billing_email ?: (auth()->user()?->email ?? '')),
            'plan' => $plan,
            'currency' => $currency,
            'provider' => $provider,
            'success_url' => $return,
            'cancel_url' => $return,
        ]);

        $url = (string) ($data['url'] ?? '');

        if (! preg_match('#^https://#i', $url)) {
            throw new BillingException(__('core-saas::billing.checkout_failed'));
        }

        return $url;
    }

    /** @return array{status:string,plan:?string,currency:?string,provider:?string,renews_at:?string,cancel_at_period_end:bool,started_at:?string} */
    public function status(Organization $org): array
    {
        $data = $this->call('status', $this->ref($org));

        return [
            'status' => in_array($data['status'] ?? null, self::STATUSES, true) ? $data['status'] : 'none',
            'plan' => $data['plan'] ?? null,
            'currency' => $data['currency'] ?? null,
            'provider' => $data['provider'] ?? null,
            'renews_at' => $data['renews_at'] ?? null,
            'cancel_at_period_end' => (bool) ($data['cancel_at_period_end'] ?? false),
            'started_at' => $data['started_at'] ?? null,
        ];
    }

    public function cancel(Organization $org): void
    {
        $this->call('cancel', $this->ref($org));
    }

    /** status() followed by apply(): pulls the hub state into the local PlanSubscription row. */
    public function sync(Organization $org): ?PlanSubscription
    {
        return $this->apply($org, $this->status($org));
    }

    /**
     * Writes a hub state (webhook body or status() result) to the organization's PlanSubscription row.
     * Idempotent. Returns null for status "none" (nothing paid; the trial row is left untouched).
     *
     * @param  array<string,mixed>  $state
     */
    public function apply(Organization $org, array $state): ?PlanSubscription
    {
        $status = $state['status'] ?? null;

        if (! in_array($status, ['active', 'past_due', 'cancelled'], true)) {
            return null;
        }

        $subscription = PlanSubscription::where('organization_id', $org->id)->latest('id')->first()
            ?? new PlanSubscription(['organization_id' => $org->id]);
        $atPeriodEnd = filter_var($state['cancel_at_period_end'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $plan = $state['plan'] ?? null;
        $currency = strtoupper((string) ($state['currency'] ?? ''));
        $provider = $state['provider'] ?? null;

        $subscription->fill([
            'plan' => in_array($plan, self::PLANS, true) ? $plan : ($subscription->plan ?: 'monthly'),
            'status' => $status,
            'provider' => in_array($provider, self::PROVIDERS, true) ? $provider : $subscription->provider,
            'currency' => in_array($currency, self::CURRENCIES, true) ? $currency : $subscription->currency,
            'cancel_at_period_end' => $atPeriodEnd,
            'started_at' => $this->date($state['started_at'] ?? null) ?? $subscription->started_at,
            'trial_ends_at' => null, // paid (or ended): the trial lock no longer applies
        ]);

        if ($status === 'cancelled') {
            // Access continues until renews_at only when the hub says the cancellation is at period end.
            $subscription->renews_at = $atPeriodEnd ? ($this->date($state['renews_at'] ?? null) ?? $subscription->renews_at) : null;
            $subscription->cancelled_at = $subscription->cancelled_at ?? now();
        } else {
            $subscription->renews_at = $this->date($state['renews_at'] ?? null);
            $subscription->cancelled_at = $atPeriodEnd ? ($subscription->cancelled_at ?? now()) : null;
        }

        $subscription->save();

        return $subscription;
    }

    private function date(mixed $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return is_numeric($value) ? Carbon::createFromTimestamp((int) $value) : Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function ref(Organization $org): array
    {
        return ['product' => (string) config('core-saas.product'), 'org_ref' => (string) $org->id];
    }

    /** @return array<string,mixed> the hub's JSON when ok:true */
    private function call(string $action, array $payload): array
    {
        $secret = config('core-saas.license_server.secret');

        if (! $secret) {
            Log::warning('LicenseBilling: no license_server secret configured.');
            throw new BillingException(__('core-saas::billing.unavailable'));
        }

        $body = json_encode(['ts' => time()] + $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        try {
            $response = Http::withBody($body, 'application/json')
                ->withHeaders(['X-Axcore-Signature' => self::sign($body, $secret), 'Accept' => 'application/json'])
                ->timeout(20)
                ->post(rtrim((string) config('core-saas.license_server.url'), '/').'/api/billing/'.$action);
        } catch (ConnectionException $e) {
            Log::warning("LicenseBilling: {$action} could not reach the hub: ".$e->getMessage());
            throw new BillingException(__('core-saas::billing.unavailable'));
        }

        $data = $response->json();

        if (! is_array($data)) {
            Log::warning("LicenseBilling: {$action} bad response", ['status' => $response->status()]);
            throw new BillingException(__('core-saas::billing.unavailable'));
        }

        if (empty($data['ok'])) {
            Log::warning("LicenseBilling: {$action} refused", ['status' => $response->status(), 'message' => $data['message'] ?? null]);
            throw new BillingException(is_string($data['message'] ?? null) && $data['message'] !== '' ? $data['message'] : __('core-saas::billing.unavailable'));
        }

        return $data;
    }
}
