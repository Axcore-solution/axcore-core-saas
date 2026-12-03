<?php

namespace Axcore\CoreSaas\Contracts;

use Axcore\CoreSaas\Exceptions\PaymentException;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\OnlineRefund;

/** A payment provider bound to one organization's connection. Implementations talk REST only. */
interface PaymentGateway
{
    public function key(): string;

    /** Null when the currency is supported, otherwise a translated message explaining why not. */
    public function unsupportedCurrencyMessage(string $currency): ?string;

    public function supportsCurrency(string $currency): bool;

    /**
     * Creates the hosted checkout for the payment, stores provider_ref on it and returns the URL to
     * redirect the customer to.
     *
     * @throws PaymentException
     */
    public function createCheckout(OnlinePayment $payment, string $successUrl, string $cancelUrl): string;

    /**
     * Asks the provider for the real state (PayPal: captures an approved order). Never trusts the
     * redirect. Returns ['status' => succeeded|pending|failed|cancelled, 'capture_ref' => ?string, 'reason' => ?string].
     *
     * @throws PaymentException
     */
    public function verify(OnlinePayment $payment): array;

    /**
     * Refunds the captured payment at the provider and returns the stored OnlineRefund row. Limits are
     * validated by the OnlinePayments service; this only talks to the provider.
     *
     * @throws PaymentException
     */
    public function refund(OnlinePayment $payment, int $amountCents, ?string $reason): OnlineRefund;
}
