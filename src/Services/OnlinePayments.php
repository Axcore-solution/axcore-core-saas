<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Contracts\PaymentGateway as GatewayContract;
use Axcore\CoreSaas\Events\OnlinePaymentRefunded;
use Axcore\CoreSaas\Events\OnlinePaymentSucceeded;
use Axcore\CoreSaas\Exceptions\PaymentException;
use Axcore\CoreSaas\Gateways\PayPalGateway;
use Axcore\CoreSaas\Gateways\StripeGateway;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\OnlineRefund;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Models\PaymentGateway as GatewayRecord;
use Axcore\CoreSaas\Support\Currencies;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Entry point product apps use to collect online payments for a business (organization). It owns the
 * payment state machine; webhooks and the public return page both go through the same idempotent
 * markSucceeded/markFailed/markCancelled methods. The core never knows what a payment is FOR: apps listen
 * to OnlinePaymentSucceeded / OnlinePaymentRefunded.
 */
class OnlinePayments
{
    /** @var Closure(OnlinePayment, string): mixed|null */
    protected static ?Closure $returnResolver = null;

    /** Apps decide where the customer lands after paying: fn (OnlinePayment $p, string $outcome) => redirect(...). */
    public static function returnUsing(?Closure $resolver): void
    {
        static::$returnResolver = $resolver;
    }

    public static function resolveReturn(OnlinePayment $payment, string $outcome): mixed
    {
        return static::$returnResolver ? (static::$returnResolver)($payment, $outcome) : null;
    }

    // ---------------------------------------------------------------- gateways

    public function gatewayRecord(Organization|int $org, string $provider): ?GatewayRecord
    {
        return GatewayRecord::withoutGlobalScopes()
            ->where('organization_id', $org instanceof Organization ? $org->id : $org)
            ->where('provider', $provider)
            ->first();
    }

    public function gateway(Organization|int $org, string $provider): GatewayContract
    {
        $record = $this->gatewayRecord($org, $provider);

        if (! $record) {
            throw PaymentException::t('no_gateway');
        }

        return match ($record->provider) {
            GatewayRecord::STRIPE => new StripeGateway($record),
            GatewayRecord::PAYPAL => new PayPalGateway($record),
            default => throw PaymentException::t('no_gateway'),
        };
    }

    /** Active providers of the organization that can charge the currency: [provider => label]. */
    public function availableProviders(Organization $org, ?string $currency = null): array
    {
        $currency = Currencies::normalize($currency ?? $org->currency);
        $out = [];

        $records = GatewayRecord::withoutGlobalScopes()
            ->where('organization_id', $org->id)->where('status', 'active')->get();

        foreach ($records as $record) {
            try {
                $gateway = $this->gateway($org, $record->provider);
            } catch (PaymentException) {
                continue;
            }
            if ($gateway->supportsCurrency($currency)) {
                $out[$record->provider] = trans('core-saas::payments.provider_'.$record->provider);
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------- start

    /**
     * Creates the payment row and the provider checkout.
     *
     * @param  array{email?: ?string, name?: ?string}  $customer
     * @return array{payment: OnlinePayment, redirect_url: string}
     *
     * @throws PaymentException when the amount/currency/provider is not usable (message is user-readable)
     */
    public function start(Organization $org, int $amountCents, string $currency, string $description, ?Model $payable, array $customer, string $provider): array
    {
        $currency = strtoupper($currency);

        if ($amountCents <= 0) {
            throw PaymentException::t('invalid_amount');
        }
        if (! Currencies::valid($currency)) {
            throw PaymentException::t('unsupported_currency', ['provider' => ucfirst($provider), 'currency' => $currency]);
        }

        $record = $this->gatewayRecord($org, $provider);
        if (! $record || ! $record->isActive()) {
            throw PaymentException::t('no_gateway');
        }

        $gateway = $this->gateway($org, $provider);
        if ($message = $gateway->unsupportedCurrencyMessage($currency)) {
            throw new PaymentException($message);
        }

        $payment = OnlinePayment::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'provider' => $provider,
            'payable_type' => $payable ? $payable->getMorphClass() : null,
            'payable_id' => $payable?->getKey(),
            'amount_cents' => $amountCents,
            'currency' => $currency,
            'status' => 'created',
            'description' => $description !== '' ? Str::limit($description, 250, '') : null,
            'customer_email' => $customer['email'] ?? null,
            'customer_name' => $customer['name'] ?? null,
            'return_token' => Str::random(40),
        ]);

        try {
            $url = $gateway->createCheckout($payment, route('payments.return', $payment->return_token), route('payments.cancel', $payment->return_token));
        } catch (\Throwable $e) {
            $this->markFailed($payment, 'checkout_failed');

            throw $e instanceof PaymentException ? $e : PaymentException::t('checkout_failed');
        }

        $payment->forceFill(['status' => 'pending'])->save();

        return ['payment' => $payment, 'redirect_url' => $url];
    }

    // ---------------------------------------------------------------- finalise (return page)

    /**
     * Resolves the real outcome for the return page: succeeded|pending|failed|cancelled. Asks the provider
     * (never trusts the redirect), and for PayPal captures the approved order.
     */
    public function finalize(OnlinePayment $payment): string
    {
        if ($payment->isPaid()) {
            return 'succeeded';
        }

        try {
            $result = $this->gateway($payment->organization_id, $payment->provider)->verify($payment);
        } catch (\Throwable $e) {
            Log::warning('Online payment verify failed', ['online_payment_id' => $payment->id, 'error' => $e->getMessage()]);

            return in_array($payment->status, ['failed', 'cancelled'], true) ? $payment->status : 'pending';
        }

        return $this->apply($payment, $result);
    }

    /** Applies a gateway verify() result to the payment and returns the resulting outcome. */
    public function apply(OnlinePayment $payment, array $result): string
    {
        switch ($result['status'] ?? 'pending') {
            case 'succeeded':
                $this->markSucceeded($payment, $result['capture_ref'] ?? null);

                return 'succeeded';
            case 'failed':
                $this->markFailed($payment, $result['reason'] ?? null);

                return 'failed';
            case 'cancelled':
                $this->markCancelled($payment, $result['reason'] ?? null);

                return 'cancelled';
        }

        if (! empty($result['capture_ref']) && ! $payment->capture_ref) {
            $payment->forceFill(['capture_ref' => $result['capture_ref']])->save();
        }

        return $payment->status === 'failed' || $payment->status === 'cancelled' ? $payment->status : 'pending';
    }

    // ---------------------------------------------------------------- state transitions (idempotent)

    /** @return bool true only for the call that actually moved the payment to succeeded (event fired once). */
    public function markSucceeded(OnlinePayment $payment, ?string $captureRef = null, array $meta = []): bool
    {
        $changed = DB::transaction(function () use ($payment, $captureRef, $meta) {
            $row = $this->lock($payment);

            if (! $row || $row->isPaid()) {
                $row && $this->refreshInstance($payment, $row);

                return false;
            }

            $row->forceFill([
                'status' => 'succeeded',
                'capture_ref' => $captureRef ?: $row->capture_ref,
                'paid_at' => now(),
                'failure_reason' => null,
                'meta' => $meta ? array_merge($row->meta ?? [], $meta) : $row->meta,
            ])->save();
            $this->refreshInstance($payment, $row);

            return true;
        });

        if ($changed) {
            event(new OnlinePaymentSucceeded($payment));
        }

        return $changed;
    }

    /** Only moves an unpaid payment (created/pending/cancelled) to failed; a later success can still recover it. */
    public function markFailed(OnlinePayment $payment, ?string $reason = null): bool
    {
        return $this->moveUnpaid($payment, 'failed', $reason, ['created', 'pending', 'cancelled']);
    }

    public function markCancelled(OnlinePayment $payment, ?string $reason = null): bool
    {
        return $this->moveUnpaid($payment, 'cancelled', $reason, ['created', 'pending']);
    }

    protected function moveUnpaid(OnlinePayment $payment, string $to, ?string $reason, array $from): bool
    {
        return DB::transaction(function () use ($payment, $to, $reason, $from) {
            $row = $this->lock($payment);

            if (! $row) {
                return false;
            }
            if (! in_array($row->status, $from, true)) {
                $this->refreshInstance($payment, $row);

                return false;
            }

            $row->forceFill(['status' => $to, 'failure_reason' => $reason ? Str::limit($reason, 250, '') : $row->failure_reason])->save();
            $this->refreshInstance($payment, $row);

            return true;
        });
    }

    // ---------------------------------------------------------------- refunds

    /**
     * Refunds part or all of a paid payment at the provider. Validated against refundable_cents() under a row lock.
     *
     * @throws PaymentException
     */
    public function refund(OnlinePayment $payment, int $amountCents, ?string $reason = null): OnlineRefund
    {
        if ($amountCents <= 0) {
            throw PaymentException::t('invalid_amount');
        }

        $refund = DB::transaction(function () use ($payment, $amountCents, $reason) {
            $row = $this->lock($payment);

            if (! $row || ! $row->isPaid()) {
                throw PaymentException::t('refund_not_paid');
            }
            if ($amountCents > $row->refundable_cents()) {
                throw PaymentException::t('refund_exceeds', [
                    'max' => Currencies::format($row->refundable_cents() / 100, $row->currency),
                ]);
            }

            $refund = $this->gateway($row->organization_id, $row->provider)->refund($row, $amountCents, $reason);
            $this->applyRefund($row, $amountCents);
            $this->refreshInstance($payment, $row);

            return $refund;
        });

        event(new OnlinePaymentRefunded($payment, $refund));

        return $refund;
    }

    /**
     * Records a refund that happened outside our own refund() (provider dashboard). Idempotent on the
     * provider's refund id. Returns the new row, or null when it was already known / nothing to record.
     */
    public function recordExternalRefund(OnlinePayment $payment, string $providerRef, int $amountCents, ?string $reason = null): ?OnlineRefund
    {
        $refund = DB::transaction(function () use ($payment, $providerRef, $amountCents, $reason) {
            $row = $this->lock($payment);

            if (! $row || ! $row->isPaid() || $amountCents <= 0) {
                return null;
            }
            if (OnlineRefund::withoutGlobalScopes()->where('provider_ref', $providerRef)->exists()) {
                return null;
            }

            $amountCents = min($amountCents, $row->refundable_cents());
            if ($amountCents <= 0) {
                return null;
            }

            $refund = OnlineRefund::withoutGlobalScopes()->create([
                'online_payment_id' => $row->id,
                'organization_id' => $row->organization_id,
                'amount_cents' => $amountCents,
                'provider_ref' => $providerRef,
                'status' => 'succeeded',
                'reason' => $reason,
            ]);
            $this->applyRefund($row, $amountCents);
            $this->refreshInstance($payment, $row);

            return $refund;
        });

        if ($refund) {
            event(new OnlinePaymentRefunded($payment, $refund));
        }

        return $refund;
    }

    protected function applyRefund(OnlinePayment $row, int $cents): void
    {
        $total = min($row->amount_cents, $row->refunded_cents + $cents);

        $row->forceFill([
            'refunded_cents' => $total,
            'status' => $total >= $row->amount_cents ? 'refunded' : 'partially_refunded',
        ])->save();
    }

    // ---------------------------------------------------------------- helpers

    protected function lock(OnlinePayment $payment): ?OnlinePayment
    {
        return OnlinePayment::withoutGlobalScopes()->lockForUpdate()->find($payment->id);
    }

    protected function refreshInstance(OnlinePayment $payment, OnlinePayment $row): void
    {
        $payment->setRawAttributes($row->getAttributes(), true);
    }

    /** Looks a payment up by its public return token (unscoped: the public page has no tenant). */
    public function findByToken(string $token): ?OnlinePayment
    {
        return strlen($token) === 40
            ? OnlinePayment::withoutGlobalScopes()->where('return_token', $token)->first()
            : null;
    }
}
