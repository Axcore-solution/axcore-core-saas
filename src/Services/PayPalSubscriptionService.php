<?php

namespace Axcore\CoreSaas\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * @deprecated Subscriptions are billed through the central billing hub now; use LicenseBilling. Kept for
 * reference only, nothing in the apps calls it anymore.
 *
 * Thin wrapper around PayPal's Subscriptions REST API (v1/billing/subscriptions) and
 * webhook-signature verification. One PayPal "product" + two billing plans (monthly/yearly,
 * $29 / $299) are created once in the PayPal dashboard per Axcore product; their plan IDs go
 * in config('core-saas.paypal.plans'). This class only talks to PayPal — it does not touch
 * PlanSubscription rows; the calling app's webhook controller does that.
 */
class PayPalSubscriptionService
{
    protected function baseUrl(): string
    {
        return config('core-saas.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    protected function accessToken(): string
    {
        $response = Http::asForm()
            ->withBasicAuth(config('core-saas.paypal.client_id'), config('core-saas.paypal.client_secret'))
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (! $response->successful()) {
            Log::error('PayPal: failed to obtain access token', ['body' => $response->body()]);
            throw new RuntimeException('Unable to authenticate with PayPal.');
        }

        return $response->json('access_token');
    }

    /**
     * Creates a subscription for the given plan ('monthly'|'yearly') and returns PayPal's
     * subscription object, including the `links` array with the approval URL to redirect the
     * organization owner to.
     */
    public function createSubscription(string $plan, array $subscriber = []): array
    {
        $planId = config("core-saas.paypal.plans.{$plan}");

        if (! $planId) {
            throw new RuntimeException("No PayPal plan configured for \"{$plan}\".");
        }

        $response = Http::withToken($this->accessToken())
            ->post($this->baseUrl().'/v1/billing/subscriptions', array_filter([
                'plan_id' => $planId,
                'subscriber' => $subscriber ?: null,
                'application_context' => [
                    'brand_name' => 'Axcore Solutions',
                    'user_action' => 'SUBSCRIBE_NOW',
                    'return_url' => route('billing.paypal.return'),
                    'cancel_url' => route('billing.paypal.cancel'),
                ],
            ]));

        if (! $response->successful()) {
            Log::error('PayPal: failed to create subscription', ['body' => $response->body()]);
            throw new RuntimeException('Unable to create PayPal subscription.');
        }

        return $response->json();
    }

    public function getSubscription(string $paypalSubscriptionId): array
    {
        $response = Http::withToken($this->accessToken())
            ->get($this->baseUrl()."/v1/billing/subscriptions/{$paypalSubscriptionId}");

        if (! $response->successful()) {
            Log::error('PayPal: failed to fetch subscription', ['id' => $paypalSubscriptionId, 'body' => $response->body()]);
            throw new RuntimeException('Unable to fetch PayPal subscription.');
        }

        return $response->json();
    }

    public function cancelSubscription(string $paypalSubscriptionId, string $reason = 'Cancelled by customer'): bool
    {
        $response = Http::withToken($this->accessToken())
            ->post($this->baseUrl()."/v1/billing/subscriptions/{$paypalSubscriptionId}/cancel", [
                'reason' => $reason,
            ]);

        return $response->successful();
    }

    /**
     * Verifies an incoming PayPal webhook using PayPal's own verification endpoint (simpler and
     * more robust on shared hosting than reimplementing their certificate-based signature check).
     */
    public function verifyWebhook(array $headers, array $body): bool
    {
        $webhookId = config('core-saas.paypal.webhook_id');

        if (! $webhookId) {
            Log::warning('PayPal: webhook_id not configured, refusing to verify webhook.');
            return false;
        }

        $response = Http::withToken($this->accessToken())
            ->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
                'auth_algo' => $headers['paypal-auth-algo'] ?? null,
                'cert_url' => $headers['paypal-cert-url'] ?? null,
                'transmission_id' => $headers['paypal-transmission-id'] ?? null,
                'transmission_sig' => $headers['paypal-transmission-sig'] ?? null,
                'transmission_time' => $headers['paypal-transmission-time'] ?? null,
                'webhook_id' => $webhookId,
                'webhook_event' => $body,
            ]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }
}
