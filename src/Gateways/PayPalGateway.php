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
 * PayPal Orders v2 using the organization's OWN REST app credentials (Client ID + Secret), so funds land
 * in the business's PayPal account. Sits behind the Contracts\PaymentGateway interface so PayPal Commerce
 * Platform partner onboarding can replace the credential entry later without touching callers.
 */
class PayPalGateway implements GatewayContract
{
    /** PayPal does not support PKR; INR is domestic-only, so it is not offered. */
    public const CURRENCIES = ['USD', 'EUR', 'GBP'];

    protected ?string $token = null;

    public function __construct(protected GatewayRecord $record)
    {
    }

    public static function baseUrl(?string $mode): string
    {
        return $mode === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    /** True when PayPal accepts the REST app credentials (used before saving them). */
    public static function credentialsValid(string $clientId, string $secret, string $mode): bool
    {
        try {
            $response = Http::asForm()->withBasicAuth($clientId, $secret)->acceptJson()->timeout(15)
                ->post(self::baseUrl($mode).'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        } catch (\Throwable) {
            return false;
        }

        return $response->successful() && (bool) $response->json('access_token');
    }

    public function key(): string
    {
        return 'paypal';
    }

    public function supportsCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), self::CURRENCIES, true);
    }

    public function unsupportedCurrencyMessage(string $currency): ?string
    {
        $currency = strtoupper($currency);

        if ($this->supportsCurrency($currency)) {
            return null;
        }

        return $currency === 'INR'
            ? trans('core-saas::payments.paypal_inr')
            : trans('core-saas::payments.unsupported_currency', ['provider' => 'PayPal', 'currency' => $currency]);
    }

    /** Decimal string PayPal expects: 1250 -> "12.50". */
    public static function value(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public function createCheckout(OnlinePayment $payment, string $successUrl, string $cancelUrl): string
    {
        if ($message = $this->unsupportedCurrencyMessage($payment->currency)) {
            throw new PaymentException($message);
        }

        $org = $payment->organization;
        $response = $this->http('op-'.$payment->id.'-order')->post($this->base().'/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => 'op-'.$payment->id,
                'custom_id' => (string) $payment->id,
                'description' => Str::limit($payment->description ?: trans('core-saas::payments.default_description'), 120, ''),
                'amount' => ['currency_code' => strtoupper($payment->currency), 'value' => self::value($payment->amount_cents)],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => array_filter([
                'brand_name' => $org ? Str::limit($org->name, 120, '') : null,
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'return_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ])]],
        ]);
        $this->ensure($response, 'checkout_failed');

        $url = null;
        foreach ((array) $response->json('links') as $link) {
            if (in_array($link['rel'] ?? '', ['payer-action', 'approve'], true)) {
                $url = $link['href'] ?? null;
                break;
            }
        }

        if (! $url) {
            Log::warning('PayPal: order created without an approval link', ['online_payment_id' => $payment->id]);
            throw PaymentException::t('checkout_failed');
        }

        $payment->forceFill(['provider_ref' => $response->json('id')])->save();

        return $url;
    }

    public function verify(OnlinePayment $payment): array
    {
        if (! $payment->provider_ref) {
            return ['status' => 'pending', 'capture_ref' => null, 'reason' => null];
        }

        $order = $this->http()->get($this->base().'/v2/checkout/orders/'.$payment->provider_ref);
        $this->ensure($order, 'verify_failed');
        $status = $order->json('status');

        if ($status === 'APPROVED') {
            $capture = $this->http('op-'.$payment->id.'-capture')
                ->withBody('', 'application/json')
                ->post($this->base().'/v2/checkout/orders/'.$payment->provider_ref.'/capture');

            if ($capture->status() === 422 && $capture->json('details.0.issue') === 'ORDER_ALREADY_CAPTURED') {
                $capture = $this->http()->get($this->base().'/v2/checkout/orders/'.$payment->provider_ref);
            }
            $this->ensure($capture, 'verify_failed');

            return $this->fromOrder($payment, $capture->json());
        }

        if ($status === 'COMPLETED') {
            return $this->fromOrder($payment, $order->json());
        }

        if ($status === 'VOIDED') {
            return ['status' => 'cancelled', 'capture_ref' => null, 'reason' => 'voided'];
        }

        return ['status' => 'pending', 'capture_ref' => null, 'reason' => null];
    }

    /** Reads the capture out of an order body and checks amount/currency against OUR record. */
    protected function fromOrder(OnlinePayment $payment, array $order): array
    {
        $capture = $order['purchase_units'][0]['payments']['captures'][0] ?? null;

        if (! $capture) {
            return ['status' => 'pending', 'capture_ref' => null, 'reason' => null];
        }

        $ref = $capture['id'] ?? null;

        if (($capture['amount']['value'] ?? null) !== self::value($payment->amount_cents)
            || strtoupper((string) ($capture['amount']['currency_code'] ?? '')) !== strtoupper($payment->currency)) {
            Log::error('PayPal: capture does not match our payment, not marking paid', ['online_payment_id' => $payment->id]);

            return ['status' => 'pending', 'capture_ref' => $ref, 'reason' => 'amount_mismatch'];
        }

        return match ($capture['status'] ?? null) {
            'COMPLETED' => ['status' => 'succeeded', 'capture_ref' => $ref, 'reason' => null],
            'DECLINED', 'FAILED' => ['status' => 'failed', 'capture_ref' => $ref, 'reason' => 'declined'],
            default => ['status' => 'pending', 'capture_ref' => $ref, 'reason' => null],
        };
    }

    public function refund(OnlinePayment $payment, int $amountCents, ?string $reason): OnlineRefund
    {
        if (! $payment->capture_ref) {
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
            $response = $this->http('refund-'.$refund->id)->post($this->base().'/v2/payments/captures/'.$payment->capture_ref.'/refund', array_filter([
                'amount' => ['currency_code' => strtoupper($payment->currency), 'value' => self::value($amountCents)],
                'note_to_payer' => $reason ? Str::limit($reason, 250, '') : null,
            ]));
            $this->ensure($response, 'refund_failed');
        } catch (PaymentException $e) {
            $refund->forceFill(['status' => 'failed'])->save();
            throw $e;
        }

        $status = $response->json('status');
        $refund->forceFill([
            'provider_ref' => $response->json('id'),
            'status' => in_array($status, ['FAILED', 'CANCELLED'], true) ? 'failed' : 'succeeded',
        ])->save();

        if ($refund->status === 'failed') {
            throw PaymentException::t('refund_failed');
        }

        return $refund;
    }

    protected function base(): string
    {
        return self::baseUrl($this->record->credential('mode', 'sandbox'));
    }

    protected function accessToken(): string
    {
        if ($this->token) {
            return $this->token;
        }

        $id = (string) $this->record->credential('client_id');
        $secret = (string) $this->record->credential('client_secret');

        if ($id === '' || $secret === '') {
            throw PaymentException::t('not_configured');
        }

        $response = Http::asForm()->withBasicAuth($id, $secret)->acceptJson()->timeout(15)
            ->post($this->base().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (! $response->successful() || ! $response->json('access_token')) {
            Log::warning('PayPal: could not obtain an access token for a connected account', ['status' => $response->status()]);
            throw PaymentException::t('paypal_invalid');
        }

        return $this->token = $response->json('access_token');
    }

    protected function http(?string $requestId = null): PendingRequest
    {
        $request = Http::withToken($this->accessToken())->acceptJson()->asJson()->timeout(20);

        return $requestId ? $request->withHeaders(['PayPal-Request-Id' => $requestId]) : $request;
    }

    protected function ensure(Response $response, string $messageKey): void
    {
        if ($response->successful()) {
            return;
        }

        Log::warning('PayPal API error', [
            'status' => $response->status(),
            'name' => $response->json('name'),
            'issue' => $response->json('details.0.issue'),
        ]);

        throw PaymentException::t($messageKey);
    }
}
