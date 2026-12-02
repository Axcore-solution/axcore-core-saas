<?php

use Axcore\CoreSaas\Http\Controllers\PayPalWebhookController;
use Illuminate\Support\Facades\Route;

// PayPal posts subscription lifecycle events here. CSRF is excluded for this route in the
// consuming app's bootstrap/app.php (withMiddleware->validateCsrfTokens(except: [...])),
// since PayPal cannot send a CSRF token; the controller verifies PayPal's own signature instead.
Route::post('/webhooks/paypal', PayPalWebhookController::class)->name('webhooks.paypal');
