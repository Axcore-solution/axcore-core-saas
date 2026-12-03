<?php

namespace Axcore\CoreSaas\Http\Controllers;

use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Services\OnlinePayments;
use Axcore\CoreSaas\Support\Locales;
use Illuminate\Routing\Controller;

/**
 * Public pages the customer lands on after the provider. The unguessable token only identifies the payment;
 * the outcome always comes from the provider (finalize), never from query parameters.
 */
class PaymentReturnController extends Controller
{
    public function complete(string $token, OnlinePayments $payments)
    {
        $payment = $payments->findByToken($token);
        abort_unless($payment, 404);

        return $this->respond($payment, $payments->finalize($payment));
    }

    public function cancel(string $token, OnlinePayments $payments)
    {
        $payment = $payments->findByToken($token);
        abort_unless($payment, 404);

        if (! $payment->isPaid()) {
            $payments->markCancelled($payment, 'customer_cancelled');
        }

        return $this->respond($payment, $payment->isPaid() ? 'succeeded' : ($payment->status === 'failed' ? 'failed' : 'cancelled'));
    }

    protected function respond(OnlinePayment $payment, string $outcome)
    {
        $org = $payment->organization;
        $locale = $org?->locale;
        if (Locales::valid($locale)) {
            app()->setLocale($locale);
        }

        $custom = OnlinePayments::resolveReturn($payment, $outcome);
        if ($custom !== null) {
            return $custom;
        }

        return response()
            ->view('core-saas::payments.return', ['payment' => $payment, 'organization' => $org, 'outcome' => $outcome])
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
