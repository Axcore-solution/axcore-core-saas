<?php

namespace Axcore\CoreSaas\Http\Controllers;

use Axcore\CoreSaas\Exceptions\PaymentException;
use Axcore\CoreSaas\Gateways\PayPalGateway;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Models\PaymentGateway;
use Axcore\CoreSaas\Services\StripeConnect;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** Settings-page actions for connecting a business's own Stripe / PayPal account. Owner-only (see routes). */
class PaymentGatewaysController extends Controller
{
    public function status(Request $request)
    {
        $org = $this->organization($request);

        $rows = PaymentGateway::withoutGlobalScopes()->where('organization_id', $org->id)->get()->keyBy('provider');

        return response()->json(collect(PaymentGateway::PROVIDERS)->mapWithKeys(fn ($p) => [$p => [
            'status' => $rows[$p]->status ?? 'none',
            'mode' => $p === 'paypal' ? ($rows[$p]->meta['mode'] ?? null) : null,
        ]]));
    }

    public function connectStripe(Request $request, StripeConnect $connect)
    {
        try {
            return redirect()->away($connect->createAccountLink(
                $this->organization($request),
                route('payments.gateways.stripe.return'),
                route('payments.gateways.stripe.refresh'),
            ));
        } catch (PaymentException $e) {
            return $this->back()->with('payments_error', $e->getMessage());
        }
    }

    /** Stripe sends the user back here when the onboarding link expired: start a fresh one. */
    public function refreshStripe(Request $request, StripeConnect $connect)
    {
        return $this->connectStripe($request, $connect);
    }

    public function returnStripe(Request $request, StripeConnect $connect)
    {
        try {
            $record = $connect->syncStatus($this->organization($request));
        } catch (PaymentException $e) {
            return $this->back()->with('payments_error', $e->getMessage());
        }

        return $this->back()->with(
            $record?->isActive() ? 'payments_status' : 'payments_error',
            trans($record?->isActive() ? 'core-saas::payments.stripe_synced' : 'core-saas::payments.stripe_incomplete'),
        );
    }

    public function savePaypal(Request $request)
    {
        $data = $request->validate([
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['required', 'string', 'max:255'],
            'mode' => ['required', Rule::in(['sandbox', 'live'])],
            'webhook_id' => ['nullable', 'string', 'max:255'],
        ]);

        $clientId = trim($data['client_id']);
        $secret = trim($data['client_secret']);

        if (! PayPalGateway::credentialsValid($clientId, $secret, $data['mode'])) {
            return $this->back()->with('payments_error', trans('core-saas::payments.paypal_invalid'));
        }

        $org = $this->organization($request);
        $record = PaymentGateway::withoutGlobalScopes()->firstOrNew(['organization_id' => $org->id, 'provider' => 'paypal']);
        $record->credentials = [
            'client_id' => $clientId,
            'client_secret' => $secret,
            'mode' => $data['mode'],
            'webhook_id' => trim((string) ($data['webhook_id'] ?? '')) ?: null,
        ];
        $record->status = 'active';
        $record->meta = array_merge($record->meta ?? [], ['mode' => $data['mode']]);
        $record->save();

        return $this->back()->with('payments_status', trans('core-saas::payments.paypal_saved'));
    }

    public function disconnect(Request $request, string $provider)
    {
        abort_unless(in_array($provider, PaymentGateway::PROVIDERS, true), 404);

        $record = PaymentGateway::withoutGlobalScopes()
            ->where('organization_id', $this->organization($request)->id)->where('provider', $provider)->first();

        if ($record) {
            // PayPal secrets are wiped; the Stripe account id is kept so reconnecting reuses the same account.
            $record->forceFill(['status' => 'disabled', 'credentials' => $provider === 'paypal' ? null : $record->credentials])->save();
        }

        return $this->back()->with('payments_status', trans('core-saas::payments.disconnected'));
    }

    protected function organization(Request $request): Organization
    {
        $org = Tenant::current() ?? $request->user()?->organization;
        abort_unless($org, 403);

        return $org;
    }

    protected function back()
    {
        $url = config('core-saas.payments.settings_url');

        return $url ? redirect($url) : redirect()->back(fallback: '/');
    }
}
