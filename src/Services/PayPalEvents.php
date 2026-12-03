<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Gateways\PayPalGateway;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Verifies and applies PayPal payment webhooks for one organization's connected REST app. */
class PayPalEvents
{
    public function __construct(protected OnlinePayments $payments)
    {
    }

    /** PayPal's verify-webhook-signature API, using that organization's credentials and webhook id. */
    public function verify(PaymentGateway $record, array $headers, array $event): bool
    {
        $webhookId = $record->credential('webhook_id') ?: config('core-saas.paypal.webhook_id');
        $clientId = (string) $record->credential('client_id');
        $secret = (string) $record->credential('client_secret');

        if (! $webhookId || $clientId === '' || $secret === '') {
            return false;
        }

        $base = PayPalGateway::baseUrl($record->credential('mode', 'sandbox'));

        $token = Http::asForm()->withBasicAuth($clientId, $secret)->acceptJson()->timeout(15)
            ->post($base.'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        if (! $token->successful()) {
            return false;
        }

        $h = array_change_key_case($headers, CASE_LOWER);
        $get = fn (string $k) => is_array($h[$k] ?? null) ? ($h[$k][0] ?? null) : ($h[$k] ?? null);

        $response = Http::withToken($token->json('access_token'))->acceptJson()->timeout(15)
            ->post($base.'/v1/notifications/verify-webhook-signature', [
                'auth_algo' => $get('paypal-auth-algo'),
                'cert_url' => $get('paypal-cert-url'),
                'transmission_id' => $get('paypal-transmission-id'),
                'transmission_sig' => $get('paypal-transmission-sig'),
                'transmission_time' => $get('paypal-transmission-time'),
                'webhook_id' => $webhookId,
                'webhook_event' => $event,
            ]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    public function handle(PaymentGateway $record, array $event): void
    {
        $type = (string) ($event['event_type'] ?? '');
        $resource = $event['resource'] ?? [];

        switch ($type) {
            case 'PAYMENT.CAPTURE.COMPLETED':
            case 'PAYMENT.CAPTURE.DENIED':
                $payment = $this->forCapture($record, $resource);
                if (! $payment) {
                    return;
                }
                if ($type === 'PAYMENT.CAPTURE.DENIED') {
                    $this->payments->markFailed($payment, 'denied');

                    return;
                }
                if (($resource['amount']['value'] ?? null) !== PayPalGateway::value($payment->amount_cents)
                    || strtoupper((string) ($resource['amount']['currency_code'] ?? '')) !== strtoupper($payment->currency)) {
                    Log::error('PayPal webhook: amount mismatch, ignoring', ['online_payment_id' => $payment->id]);

                    return;
                }
                $this->payments->markSucceeded($payment, $resource['id'] ?? null);
                break;

            case 'PAYMENT.CAPTURE.REFUNDED':
                $captureId = $this->captureIdFromRefund($resource);
                $payment = $captureId
                    ? OnlinePayment::withoutGlobalScopes()->where('provider', 'paypal')
                        ->where('organization_id', $record->organization_id)->where('capture_ref', $captureId)->first()
                    : null;
                if ($payment && ! empty($resource['id'])) {
                    $cents = (int) round(((float) ($resource['amount']['value'] ?? 0)) * 100);
                    $this->payments->recordExternalRefund($payment, $resource['id'], $cents, $resource['note_to_payer'] ?? null);
                }
                break;

            default:
                Log::info('PayPal payments webhook: unhandled event type', ['type' => $type]);
        }
    }

    protected function forCapture(PaymentGateway $record, array $resource): ?OnlinePayment
    {
        $query = OnlinePayment::withoutGlobalScopes()->where('provider', 'paypal')->where('organization_id', $record->organization_id);

        $payment = ! empty($resource['id']) ? (clone $query)->where('capture_ref', $resource['id'])->first() : null;

        if (! $payment) {
            $orderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
            $payment = $orderId ? (clone $query)->where('provider_ref', $orderId)->first() : null;
        }

        return $payment;
    }

    protected function captureIdFromRefund(array $refund): ?string
    {
        foreach ((array) ($refund['links'] ?? []) as $link) {
            if (($link['rel'] ?? '') === 'up' && ! empty($link['href'])) {
                return basename(parse_url($link['href'], PHP_URL_PATH) ?: '') ?: null;
            }
        }

        return null;
    }
}
