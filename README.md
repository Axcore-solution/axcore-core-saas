# axcore/core-saas

Shared multi-tenant SaaS core for Axcore's own products (Gymnast, Doclink, Salapp, Fooden).
Installed as a Composer package into each product's Laravel app.

## What's included
- **Tenancy** — `Organization` model, `BelongsToOrganization` trait + global scope, `ResolveTenant` middleware (`tenant`).
- **Billing** — `PlanSubscription` model, `PayPalSubscriptionService` (PayPal Subscriptions API), `PayPalWebhookController`, `EnsureSubscriptionActive` middleware (`subscription.active`).
- **Accounting** — `LedgerAccount`, `Transaction`, `Expense` models for a simple per-organization ledger.
- **Documents** — `InvoiceBuilder` / `CardBuilder` (branded PDF generation via dompdf).
- **Mail** — `BrandedMailable` base class + shared layout.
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
