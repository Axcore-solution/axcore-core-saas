# axcore/core-saas

Shared multi-tenant SaaS core for Axcore's own products (Gymnast, Doclink, Salapp, Fooden).
Installed as a Composer package into each product's Laravel app.

## What's included
- **Tenancy** — `Organization` model, `BelongsToOrganization` trait + global scope, `ResolveTenant` middleware (`tenant`).
- **Billing** — `PlanSubscription` model, `PayPalSubscriptionService` (PayPal Subscriptions API), `PayPalWebhookController`, `EnsureSubscriptionActive` middleware (`subscription.active`).
- **Accounting** — `LedgerAccount`, `Transaction`, `Expense` models for a simple per-organization ledger.
- **Documents** — `InvoiceBuilder` / `CardBuilder` (branded PDF generation via dompdf).
- **Mail** — `BrandedMailable` base class + shared layout.
- **Online payments** — businesses collect deposits/payments from their own clients: Stripe Connect + PayPal (own REST app), refunds, webhooks, public return page, settings partial. See below.
- **License reporting** — `LicenseReporter`, scheduled hourly, reports org/subscription state to `license.axcore.org`.

## Install (in a product app)

```json
{
    "repositories": [
        { "type": "vcs", "url": "git@github.com:Axcore-solution/axcore-core-saas.git" }
    ]
}
```

```bash
composer require axcore/core-saas:dev-main
php artisan vendor:publish --tag=core-saas-config
php artisan migrate
```

Set in `.env`:

```
AXCORE_PRODUCT=gymnast
LICENSE_SERVER_URL=https://license.axcore.org
LICENSE_SERVER_SECRET=...
PAYPAL_MODE=sandbox
PAYPAL_CLIENT_ID=...
PAYPAL_CLIENT_SECRET=...
PAYPAL_WEBHOOK_ID=...
PAYPAL_PLAN_MONTHLY=...
PAYPAL_PLAN_YEARLY=...
```


## Online payments (Stripe Connect + PayPal)

Each organization (the business) collects payments from ITS OWN clients. Money goes straight to the business:
Stripe via **Connect** (direct charges, the business is merchant of record; Axcore only holds the platform key),
PayPal via the business's **own REST app** Client ID + Secret (stored with Laravel's `encrypted` cast), behind the
`Contracts\PaymentGateway` interface so PayPal Commerce Platform onboarding can replace it later. The existing
`PayPalSubscriptionService` (Axcore billing its own customers) is untouched. Supported charge currencies:
Stripe USD/EUR/GBP/INR, PayPal USD/EUR/GBP (PKR is not supported by either; INR is domestic-only on PayPal).
Amounts are stored as integer minor units (x100) and always come from our DB, never from a redirect.

### Setup

`php artisan migrate` (adds `payment_gateways`, `online_payments`, `online_refunds`). `.env` per app:

```
STRIPE_SECRET=sk_live_...                 # Axcore platform account secret key
STRIPE_WEBHOOK_SECRET=whsec_...           # signing secret of the webhook endpoint below
STRIPE_CONNECT_WEBHOOK_SECRET=            # optional: only if the Connect events use a separate endpoint/secret
STRIPE_PLATFORM_FEE_PERCENT=0             # application fee per charge, 0 = none
STRIPE_CONNECT_TYPE=standard              # standard|express
PAYMENTS_SETTINGS_URL=/settings           # optional: where connect/disconnect redirect back to
PAYPAL_WEBHOOK_ID=                        # optional fallback webhook id for PayPal payment events
```

**Stripe dashboard**: Settings > Connect > enable Connect (Platform). Developers > Webhooks > add endpoint
`https://<app-domain>/webhooks/stripe` with "Listen to events on Connected accounts" enabled, events:
`checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`,
`checkout.session.expired`, `payment_intent.payment_failed`, `charge.refunded`, `account.updated`. Copy the signing
secret to `STRIPE_WEBHOOK_SECRET` (if you also keep a non-Connect endpoint, put its secret in the other variable).
Use test keys + test mode first.

**PayPal**: developer.paypal.com > Apps & Credentials > create a REST app (sandbox first). The business pastes its
Client ID + Secret in Settings (they are validated against PayPal before saving). Optional: add a webhook to that app
pointing to `https://<app-domain>/webhooks/payments/paypal/<organization id>` (shown on the settings screen) for events
`PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.REFUNDED` and paste its Webhook ID. Without it
the payment is still finalised when the customer returns (capture on the return page). Note `/webhooks/paypal`
is the SaaS-plan billing webhook; payments use `/webhooks/payments/paypal/{organization}`.

**Settings page**: `@include('core-saas::partials.payment-gateways')`. Its routes (`payments.gateways.*`) run under
`web, auth, tenant` plus the app's **`owner`** middleware alias (resolved per request: an app without that alias
fails closed). Use another alias via `config('core-saas.payments.settings_middleware')`. Webhook routes are
CSRF-exempt by themselves; no change to `bootstrap/app.php` is needed. Translations: `core-saas::payments.*`
(en_US, en_GB, it, de, pt).

### How a product app uses it

```php
use Axcore\CoreSaas\Services\OnlinePayments;
use Axcore\CoreSaas\Events\{OnlinePaymentSucceeded, OnlinePaymentRefunded};

$pay = app(OnlinePayments::class);

// 1. which methods can this business offer for this currency? [provider => label]
$methods = $pay->availableProviders($org, 'EUR');

// 2. start a deposit; redirect the client to Stripe/PayPal checkout
try {
    ['payment' => $payment, 'redirect_url' => $url] = $pay->start(
        $org, 2500, 'EUR', 'Deposit - haircut 12 Dec', $appointment,
        ['email' => $client->email, 'name' => $client->name], 'stripe',
    );
    return redirect()->away($url);
} catch (\Axcore\CoreSaas\Exceptions\PaymentException $e) {
    return back()->with('error', $e->getMessage()); // already translated, user readable
}

// 3. where the client lands afterwards (optional; default is a minimal branded page)
OnlinePayments::returnUsing(fn ($payment, string $outcome) => redirect()->route('booking.thanks', [
    'appointment' => $payment->payable_id, 'status' => $outcome, // succeeded|pending|failed|cancelled
]));

// 4. react to money in/out (webhook OR return page, fired exactly once)
Event::listen(OnlinePaymentSucceeded::class, fn ($e) => /* mark $e->payment->payable paid, book a Transaction */);
Event::listen(OnlinePaymentRefunded::class, fn ($e) => /* $e->refund->amount_cents, $e->payment->refunded_cents */);

// 5. refund (partial or full); throws PaymentException when above refundable_cents()
$pay->refund($payment, 1000, 'Client cancelled');
```

Apps may also rely on `OnlinePayment::refundable_cents()`, `amount()`, `isPaid()`. The core never knows what a
payment is for: `payable` is just a polymorphic pointer the app sets and reads back in its listeners.

## Subscription billing (central billing hub)

Axcore's own SaaS subscriptions (monthly / yearly) are sold through the hub at `license.axcore.org`
(Stripe card or PayPal, configured once in the hub's admin). The app never talks to Stripe/PayPal for its own
plan; it only calls the hub, signed with the shared secret (`LICENSE_SERVER_SECRET`, URL `LICENSE_SERVER_URL`,
default `https://license.axcore.org`). `PayPalSubscriptionService` and `/webhooks/paypal` are deprecated.

```php
$billing = app(\Axcore\CoreSaas\Services\LicenseBilling::class);
$url = $billing->checkout($org, 'monthly', 'stripe');   // or 'yearly' / 'paypal'; currency = $org->billingCurrency()
$state = $billing->status($org);                        // status none|active|past_due|cancelled, plan, provider, renews_at...
$billing->sync($org);                                   // status() + write it to the PlanSubscription row
$billing->cancel($org);                                 // cancels at period end
```

All calls throw `BillingException` (message safe to flash) when the hub is unreachable or not configured.
Currencies are USD/EUR/GBP only (`Organization::billingCurrency()`; PKR/INR accounts are billed in USD);
display prices with `Currencies::PRICES`. The hub pushes state changes to `POST /webhooks/license-billing`
(route `webhooks.license-billing`; HMAC `X-Axcore-Signature` over the raw body, `ts` within 300 s, no CSRF),
which updates the organization's `PlanSubscription`. Access rules (`PlanSubscription::isActive()`): active,
past_due (grace), trialing before `trial_ends_at`, and cancelled until `renews_at` when cancelled at period end.
Run `php artisan migrate` after updating (adds provider, currency, cancel_at_period_end, started_at).
Flash messages live in the `core-saas::billing` translation group.
