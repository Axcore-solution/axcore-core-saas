<?php

namespace Axcore\CoreSaas\Events;

use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\OnlineRefund;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired once per refund (ours or one made in the provider dashboard). $payment is already updated. */
class OnlinePaymentRefunded
{
    use Dispatchable;

    public function __construct(public OnlinePayment $payment, public OnlineRefund $refund)
    {
    }
}
