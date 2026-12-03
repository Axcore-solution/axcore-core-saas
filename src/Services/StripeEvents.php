<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\PaymentGateway;
use Illuminate\Support\Facades\Log;

/** Applies an already signature-verified Stripe event. Amounts are checked against our DB, never taken from the event. */
class StripeEvents
{
    public function __construct(protected OnlinePayments $payments)
    {
    }

    public function handle(array $event): void
    {
        $type = (string) ($event['type'] ?? '');
        $object = $event['data']['object'] ?? [];
        $account = $event['account'] ?? null;

        switch ($type) {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                $payment = $this->forSession($object, $account);
                if ($payment && ($object['payment_status'] ?? null) === 'paid') {
                    if ((int) ($object['amount_total'] ?? -1) !== $payment->amount_cents
                        || strtoupper((string) ($object['currency'] ?? '')) !== strtoupper($payment->currency)) {
                        Log::error('Stripe webhook: amount mismatch, ignoring', ['online_payment_id' => $payment->id]);

                        return;
                    }
                    $this->payments->markSucceeded($payment, $this->intentId($object));
                }
                break;

            case 'checkout.session.async_payment_failed':
                if ($payment = $this->forSession($object, $account)) {
                    $this->payments->markFailed($payment, 'async_payment_failed');
                }
                break;

            case 'checkout.session.expired':
                if ($payment = $this->forSession($object, $account)) {
                    $this->payments->markCancelled($payment, 'expired');
                }
                break;

            case 'payment_intent.payment_failed':
                $payment = $this->byId($object['metadata']['online_payment_id'] ?? null, $account);
                if ($payment) {
                    $this->payments->markFailed($payment, $object['last_payment_error']['message'] ?? 'payment_failed');
                }
                break;

            case 'charge.refunded':
                $this->chargeRefunded($object, $account);
                break;

            case 'account.updated':
                $this->accountUpdated($object);
                break;

            default:
                Log::info('Stripe webhook: unhandled event type', ['type' => $type]);
        }
    }

    protected function chargeRefunded(array $charge, ?string $account): void
    {
        $intent = $charge['payment_intent'] ?? null;
        $payment = $intent
            ? OnlinePayment::withoutGlobalScopes()->where('provider', 'stripe')->where('capture_ref', $intent)->first()
            : null;
        $payment ??= $this->byId($charge['metadata']['online_payment_id'] ?? null, $account);

        if (! $payment || ! $this->accountMatches($payment, $account)) {
            return;
        }

        $refunds = $charge['refunds']['data'] ?? [];

        if ($refunds) {
            foreach ($refunds as $refund) {
                if (isset($refund['id'])) {
                    $this->payments->recordExternalRefund($payment, $refund['id'], (int) ($refund['amount'] ?? 0), $refund['reason'] ?? null);
                }
            }

            return;
        }

        // refunds list not expanded: reconcile against the charge's running total
        $missing = (int) ($charge['amount_refunded'] ?? 0) - (int) $payment->refunded_cents;
        if ($missing > 0) {
            $this->payments->recordExternalRefund($payment, 'ext-'.($charge['id'] ?? $intent).'-'.($charge['amount_refunded'] ?? 0), $missing);
        }
    }

    protected function accountUpdated(array $acct): void
    {
        $record = ! empty($acct['id'])
            ? PaymentGateway::withoutGlobalScopes()->where('provider', 'stripe')->where('account_ref', $acct['id'])->first()
            : null;

        if (! $record || $record->status === 'disabled') {
            return;
        }

        $record->forceFill([
            'status' => ! empty($acct['charges_enabled']) ? 'active' : 'pending',
            'meta' => array_merge($record->meta ?? [], [
                'charges_enabled' => (bool) ($acct['charges_enabled'] ?? false),
                'payouts_enabled' => (bool) ($acct['payouts_enabled'] ?? false),
                'details_submitted' => (bool) ($acct['details_submitted'] ?? false),
            ]),
        ])->save();
    }

    protected function forSession(array $session, ?string $account): ?OnlinePayment
    {
        $payment = ! empty($session['id'])
            ? OnlinePayment::withoutGlobalScopes()->where('provider', 'stripe')->where('provider_ref', $session['id'])->first()
            : null;
        $payment ??= $this->byId($session['metadata']['online_payment_id'] ?? null, $account);

        return $payment && $this->accountMatches($payment, $account) ? $payment : null;
    }

    protected function byId(mixed $id, ?string $account): ?OnlinePayment
    {
        if (! is_scalar($id) || ! ctype_digit((string) $id)) {
            return null;
        }

        $payment = OnlinePayment::withoutGlobalScopes()->where('provider', 'stripe')->find((int) $id);

        return $payment && $this->accountMatches($payment, $account) ? $payment : null;
    }

    /** A Connect event must come from the account that this payment's organization connected. */
    protected function accountMatches(OnlinePayment $payment, ?string $account): bool
    {
        if ($account === null) {
            return true;
        }

        $record = $this->payments->gatewayRecord($payment->organization_id, 'stripe');

        return $record && $record->account_ref === $account;
    }

    protected function intentId(array $session): ?string
    {
        $pi = $session['payment_intent'] ?? null;

        return is_array($pi) ? ($pi['id'] ?? null) : ($pi ?: null);
    }
}
