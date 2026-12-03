<?php

namespace Axcore\CoreSaas\Http\Controllers;

use Axcore\CoreSaas\Models\PlanSubscription;
use Axcore\CoreSaas\Services\PayPalSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/**
 * @deprecated Replaced by LicenseBillingWebhookController (/webhooks/license-billing); kept only so the
 * old route does not 404.
 *
 * Handles PayPal's subscription-lifecycle webhook events. Verifies the signature via
 * PayPalSubscriptionService before touching anything, then updates the matching
 * PlanSubscription row by its paypal_subscription_id.
 */
class PayPalWebhookController extends Controller
{
    public function __invoke(Request $request, PayPalSubscriptionService $paypal)
    {
        $body = $request->json()->all();

        if (! $paypal->verifyWebhook($request->headers->all(), $body)) {
            Log::warning('PayPal webhook: signature verification failed', ['event_type' => $body['event_type'] ?? null]);
            return response()->json(['ok' => false], 400);
        }

        $eventType = $body['event_type'] ?? null;
        $resource = $body['resource'] ?? [];
        $paypalSubscriptionId = $resource['id'] ?? null;

        $subscription = $paypalSubscriptionId
            ? PlanSubscription::where('paypal_subscription_id', $paypalSubscriptionId)->first()
            : null;

        if (! $subscription) {
            Log::info('PayPal webhook: no matching subscription found, ignoring', ['event_type' => $eventType]);
            return response()->json(['ok' => true]);
        }

        match ($eventType) {
            'BILLING.SUBSCRIPTION.ACTIVATED' => $subscription->update([
                'status' => 'active',
                'renews_at' => $resource['billing_info']['next_billing_time'] ?? null,
            ]),
            'BILLING.SUBSCRIPTION.CANCELLED' => $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]),
            'BILLING.SUBSCRIPTION.SUSPENDED', 'BILLING.SUBSCRIPTION.PAYMENT.FAILED' => $subscription->update([
                'status' => 'past_due',
            ]),
            'BILLING.SUBSCRIPTION.EXPIRED' => $subscription->update([
                'status' => 'expired',
            ]),
            'PAYMENT.SALE.COMPLETED' => $subscription->update([
                'status' => 'active',
                'renews_at' => $resource['billing_info']['next_billing_time'] ?? $subscription->renews_at,
            ]),
            default => Log::info('PayPal webhook: unhandled event type', ['event_type' => $eventType]),
        };

        return response()->json(['ok' => true]);
    }
}
