<?php

use Axcore\CoreSaas\Http\Controllers\PayPalWebhookController;
use Axcore\CoreSaas\Http\Controllers\LicenseBillingWebhookController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

// DEPRECATED (the central billing hub replaced direct PayPal subscriptions): PayPal posts subscription lifecycle events here. CSRF is excluded for this route in the
// consuming app's bootstrap/app.php (withMiddleware->validateCsrfTokens(except: [...])),
// since PayPal cannot send a CSRF token; the controller verifies PayPal's own signature instead.
Route::post('/webhooks/paypal', PayPalWebhookController::class)->name('webhooks.paypal');

// Central billing hub (license.axcore.org) pushes subscription state here. CSRF is dropped for this route
// only (the request is HMAC-signed instead).
Route::middleware(['web', 'throttle:axcore-billing-webhook'])
    ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
    ->post('/webhooks/license-billing', LicenseBillingWebhookController::class)
    ->name('webhooks.license-billing');

// Support desk on license.axcore.org: "our team replied" -> the app e-mails the customer.
Route::middleware(['web', 'throttle:axcore-billing-webhook'])
    ->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class])
    ->post('/webhooks/license-support', \Axcore\CoreSaas\Http\Controllers\LicenseSupportWebhookController::class)
    ->name('webhooks.license-support');
