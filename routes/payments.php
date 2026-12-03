<?php

use Axcore\CoreSaas\Http\Controllers\PaymentGatewaysController;
use Axcore\CoreSaas\Http\Controllers\PaymentReturnController;
use Axcore\CoreSaas\Http\Controllers\PaymentWebhookController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

// Webhooks: providers cannot send a CSRF token, so only these two routes drop CSRF validation (the
// signature is verified instead). Note /webhooks/paypal belongs to the SaaS-plan billing, so the PayPal
// payments webhook lives under /webhooks/payments/paypal/{organization}.
Route::middleware(['web', 'throttle:axcore-payments-webhook'])
    ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
    ->group(function () {
        Route::post('/webhooks/stripe', [PaymentWebhookController::class, 'stripe'])->name('webhooks.stripe');
        Route::post('/webhooks/payments/paypal/{organization}', [PaymentWebhookController::class, 'paypal'])
            ->whereNumber('organization')->name('webhooks.payments.paypal');
    });

// Public pages the customer is sent back to (token = unguessable 40 chars; outcome verified with the provider).
Route::middleware(['web', 'throttle:axcore-payments-return'])->group(function () {
    Route::get('/pay/return/{token}', [PaymentReturnController::class, 'complete'])
        ->where('token', '[A-Za-z0-9]{40}')->name('payments.return');
    Route::get('/pay/cancel/{token}', [PaymentReturnController::class, 'cancel'])
        ->where('token', '[A-Za-z0-9]{40}')->name('payments.cancel');
});

// Settings actions (connect / disconnect). Owner-only: defaults to the app's 'owner' middleware alias, resolved
// when a request is dispatched (an app without that alias fails closed instead of exposing the page). Override
// with config('core-saas.payments.settings_middleware') = ['your-alias'].
$extra = config('core-saas.payments.settings_middleware') ?? ['owner'];

Route::middleware(array_merge(['web', 'auth', 'tenant'], (array) $extra, ['throttle:axcore-payments-settings']))
    ->prefix('payments/gateways')->name('payments.gateways.')->group(function () {
        Route::get('/', [PaymentGatewaysController::class, 'status'])->name('status');
        Route::post('/stripe/connect', [PaymentGatewaysController::class, 'connectStripe'])->name('stripe.connect');
        Route::get('/stripe/refresh', [PaymentGatewaysController::class, 'refreshStripe'])->name('stripe.refresh');
        Route::get('/stripe/return', [PaymentGatewaysController::class, 'returnStripe'])->name('stripe.return');
        Route::post('/paypal', [PaymentGatewaysController::class, 'savePaypal'])->name('paypal.save');
        Route::delete('/{provider}', [PaymentGatewaysController::class, 'disconnect'])->name('disconnect');
    });
