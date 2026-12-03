<?php

namespace Axcore\CoreSaas\Http\Controllers;

use Axcore\CoreSaas\Models\PaymentGateway;
use Axcore\CoreSaas\Services\PayPalEvents;
use Axcore\CoreSaas\Services\StripeEvents;
use Axcore\CoreSaas\Support\StripeSignature;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/** Provider webhooks for online payments. The signature is verified before any data is touched. */
class PaymentWebhookController extends Controller
{
    public function stripe(Request $request, StripeEvents $events)
    {
        $payload = $request->getContent();

        $secrets = [config('core-saas.stripe.webhook_secret'), config('core-saas.stripe.connect_webhook_secret')];
        if (! StripeSignature::verifyAny($payload, $request->header('Stripe-Signature'), $secrets)) {
            Log::warning('Stripe webhook: signature verification failed');

            return response()->json(['ok' => false], 400);
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            return response()->json(['ok' => false], 400);
        }

        try {
            $events->handle($event);
        } catch (\Throwable $e) {
            Log::error('Stripe webhook: processing failed', ['type' => $event['type'] ?? null, 'error' => $e->getMessage()]);

            return response()->json(['ok' => false], 500); // Stripe retries
        }

        return response()->json(['ok' => true]);
    }

    /** Per-organization endpoint: PayPal webhooks belong to the organization's own REST app. */
    public function paypal(Request $request, int $organization, PayPalEvents $events)
    {
        $record = PaymentGateway::withoutGlobalScopes()
            ->where('organization_id', $organization)->where('provider', 'paypal')->first();
        $event = $request->json()->all();

        if (! $record || ! $record->credentials || ! $events->verify($record, $request->headers->all(), $event)) {
            Log::warning('PayPal payments webhook: signature verification failed', ['organization_id' => $organization]);

            return response()->json(['ok' => false], 400);
        }

        try {
            $events->handle($record, $event);
        } catch (\Throwable $e) {
            Log::error('PayPal payments webhook: processing failed', ['type' => $event['event_type'] ?? null, 'error' => $e->getMessage()]);

            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }
}
