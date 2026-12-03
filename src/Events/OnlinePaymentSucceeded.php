<?php

namespace Axcore\CoreSaas\Events;

use Axcore\CoreSaas\Models\OnlinePayment;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired once when a payment is confirmed paid. Product apps listen to book a ledger entry / mark the payable paid. */
class OnlinePaymentSucceeded
{
    use Dispatchable;

    public function __construct(public OnlinePayment $payment)
    {
    }
}
