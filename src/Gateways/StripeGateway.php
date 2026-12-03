<?php

namespace Axcore\CoreSaas\Gateways;

use Axcore\CoreSaas\Contracts\PaymentGateway as GatewayContract;
use Axcore\CoreSaas\Exceptions\PaymentException;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\OnlineRefund;
use Axcore\CoreSaas\Models\PaymentGateway as GatewayRecord;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Stripe Checkout Sessions over plain REST (no stripe-php). Money goes to the organization's own
 * connected account: every call carries the Stripe-Account header (direct charge), so the business is
 * merchant of record. The platform secret key comes from config and is never logged.
 */
class StripeGateway implements GatewayContract
{
    public const BASE = 'https://api.stripe.com';

    /** Online payments are offered in USD, EUR and GBP only (not PKR/INR). All supported currencies use 2-decimal minor units (x100). */
    public const CURRENCIES = ['USD', 'EUR', 'GBP'];

    public function __construct(protected GatewayRecord $record)
    {
    }

    public function key(): string
    {
        return 'stripe';
    }

    public function supportsCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), self::CURRENCIES, true);
    }

    public function unsupportedCurrencyMessage(string $currency): ?string
    {
        return $this->supportsCurrency($currency)
            ? null
            : trans('core-saas::payments.unsupported_currency', ['provider' => 'Stripe', 'currency' => strtoupper($currency)]);
    }

    public function createCheckout(OnlinePayment $payment, string $successUrl, string $cancelUrl): string
    {
        if ($message = $this->unsupportedCurrencyMessage($payment->currency)) {
            throw new PaymentException($message);
        }

        $body = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => (string) $payment->id,
            'customer_email' => $payment->customer_email ?: null,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payment->currency),
                    'unit_amount' => $payment->amount_cents,
                    'product_data' => ['name' => Str::limit($payment->description ?: trans('core-saas::payments.default_description'), 240, '')],
                ],
            ]],
            'metadata' => ['online_payment_id' => (string) $payment->id],
            'payment_intent_data' => [
                'metadata' => ['online_payment_id' => (string) $payment->id],
                'description' => Str::limit((string) $payment->description, 240, '') ?: null,
            ],
        ];

        $fee = $this->applicationFee($payment->amount_cents);
        if ($fee > 0 && $this->record->account_ref) {
            $body['payment_intent_data']['application_fee_amount'] = $fee;
        }
        $body['payment_intent_data'] = array_filter($body['payment_intent_data'], fn ($v) => $v !== null);

        $response = $this->http('op-'.$payment->id.'-checkout')->post(self::BASE.'/v1/checkout/sessions', array_filter($body, fn ($v) => $v !== null));
        $this->ensure($response, 'checkout_failed');

        $payment->forceFill(['provider_ref' => $response->json('id')])->save();

        return (string) $response->json('url');
    }

    public function verify(OnlinePayment $payment): array
    {
        if (! $payment->provider_ref) {
            return ['status' => 'pending', 'capture_ref' => null, 'reason' => null];
        }

        $response = $this->http()->get(self::BASE.'/v1/checkout/sessions/'.$payment->provider_ref);
        $this->ensure($response, 'verify_failed');

        $session = $response->json();

        if (($session['payment_status'] ?? null) === 'paid') {
            if ((int) ($session['amount_total'] ?? -1) !== $payment->amount_cents
                || strtoupper((string) ($session['currency'] ?? '')) !== strtoupper($payment->currency)) {
                Log::error('Stripe: paid session does not match our payment, not marking paid', ['online_payment_id' => $payment->id]);

                return ['status' => 'pending', 'capture_ref' => null, 'reason' => 'amount_mismatch'];
            }

            return ['status' => 'succeeded', 'capture_ref' => $this->intentId($session), 'reason' => null];
        }

        if (($session['status'] ?? null) === 'expired') {
            return ['status' => 'cancelled', 'capture_ref' => null, 'reason' => 'expired'];
        }

        return ['status' => 'pending', 'capture_ref' => null, 'reason' => null];
    }

    public function refund(OnlinePayment $payment, int $amountCents, ?string $reason): OnlineRefund
    {
        $intent = $payment->capture_ref;

        if (! $intent && $payment->provider_ref) {
            $session = $this->http()->get(self::BASE.'/v1/checkout/sessions/'.$payment->provider_ref);
            $this->ensure($session, 'refund_failed');
            $intent = $this->intentId($session->json());
        }

        if (! $intent) {
            throw PaymentException::t('refund_failed');
        }

        $refund = OnlineRefund::withoutGlobalScopes()->create([
            'online_payment_id' => $payment->id,
            'organization_id' => $payment->organization_id,
            'amount_cents' => $amountCents,
            'status' => 'pending',
            'reason' => $reason ? Str::limit($reason, 250, '') : null,
        ]);

        try {
            $response = $this->http('refund-'.$refund->id)->post(self::BASE.'/v1/refunds', array_filter([
                'payment_intent' => $intent,
                'amount' => $amountCents,
                'reason' => 'requested_by_customer',
                'metadata' => array_filter(['online_payment_id' => (string) $payment->id, 'note' => $reason ? Str::limit($reason, 400, '') : null]),
            ]));
            $this->ensure($response, 'refund_failed');
        } catch (PaymentException $e) {
            $refund->forceFill(['status' => 'failed'])->save();
            throw $e;
        }

        $refund->forceFill([
            'provider_ref' => $response->json('id'),
            'status' => $response->json('status') === 'failed' ? 'failed' : 'succeeded',
        ])->save();

        if ($refund->status === 'failed') {
            throw PaymentException::t('refund_failed');
        }

        return $refund;
    }

    /** Platform fee in minor units: round(amount * percent / 100); 0 when no fee is configured. */
    public function applicationFee(int $amountCents): int
    {
        $pct = (float) config('core-saas.stripe.platform_fee_percent', 0);

        return $pct > 0 ? (int) round($amountCents * $pct / 100) : 0;
    }

    protected function intentId(array $session): ?string
    {
        $pi = $session['payment_intent'] ?? null;

        return is_array($pi) ? ($pi['id'] ?? null) : ($pi ?: null);
    }

    protected function http(?string $idempotencyKey = null): PendingRequest
    {
        $secret = (string) config('core-saas.stripe.secret');

        if ($secret === '') {
            throw PaymentException::t('not_configured');
        }

        $request = Http::withBasicAuth($secret, '')->asForm()->acceptJson()->timeout(20);

        if ($this->record->account_ref) {
            $request = $request->withHeaders(['Stripe-Account' => $this->record->account_ref]);
        }
        if ($idempotencyKey) {
            $request = $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        return $request;
    }

    protected function ensure(Response $response, string $messageKey): void
    {
        if ($response->successful()) {
            return;
        }

        Log::warning('Stripe API error', [
            'status' => $response->status(),
            'code' => $response->json('error.code'),
            'message' => $response->json('error.message'),
        ]);

        throw PaymentException::t($messageKey);
    }
}
