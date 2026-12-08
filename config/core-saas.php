<?php

return [
    // Which product this install is (set per-app in .env). Reported to license.axcore.org and
    // stamped on every Organization created, so one license server can tell products apart.
    'product' => env('AXCORE_PRODUCT', 'unknown'),

    'license_server' => [
        'url' => env('LICENSE_SERVER_URL', 'https://license.axcore.org'),
        'secret' => env('LICENSE_SERVER_SECRET'),
    ],

    // DEPRECATED: direct PayPal subscriptions. Billing goes through the hub (license_server above).
    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'), // sandbox|live
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'), // SaaS-plan webhook; also the fallback webhook id for online-payments PayPal events
        'plans' => [
            // PayPal billing plan IDs, created once per product in the PayPal dashboard/API
            // and pasted here. Both products currently use the same $29/mo, $299/yr pricing.
            'monthly' => env('PAYPAL_PLAN_MONTHLY'),
            'yearly' => env('PAYPAL_PLAN_YEARLY'),
        ],
    ],

    // Online payments: businesses (organizations) collect money from THEIR clients. Stripe via Connect
    // (the business is merchant of record), PayPal via the business's own REST app credentials.
    'stripe' => [
        'secret' => env('STRIPE_SECRET'), // Axcore platform account secret key (sk_live_... / sk_test_...)
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'), // whsec_... of the endpoint for /webhooks/stripe
        'connect_webhook_secret' => env('STRIPE_CONNECT_WEBHOOK_SECRET'), // optional: separate secret when the endpoint listens to Connect events
        'platform_fee_percent' => (float) env('STRIPE_PLATFORM_FEE_PERCENT', 0), // application fee on each charge, 0 = none
        'connect_type' => env('STRIPE_CONNECT_TYPE', 'standard'), // standard|express
    ],

    'payments' => [
        // Where to send the user after connect/disconnect actions (default: back to the previous page).
        'settings_url' => env('PAYMENTS_SETTINGS_URL'),
        // Middleware for the owner-only settings routes. null = the app's 'owner' alias (fails closed if the app has none).
        'settings_middleware' => null,
    ],

    // New tickets and customer replies are e-mailed here.
    'support' => [
        'email' => env('SUPPORT_EMAIL', 'support@axcore.org'),
    ],

    'branding' => [
        'footer' => 'Powered by Axcore Solutions',
    ],
];
