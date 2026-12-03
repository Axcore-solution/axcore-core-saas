{{-- Settings section: connect the business's own Stripe / PayPal account. @include('core-saas::partials.payment-gateways') --}}
@php
    $axpOrg = \Axcore\CoreSaas\Support\Tenant::current() ?? auth()->user()?->organization;
    $axpRows = $axpOrg
        ? \Axcore\CoreSaas\Models\PaymentGateway::withoutGlobalScopes()->where('organization_id', $axpOrg->id)->get()->keyBy('provider')
        : collect();
    $axpStatus = fn ($p) => $axpRows[$p]->status ?? 'none';
    $axpLabel = fn ($s) => match ($s) {
        'active' => __('core-saas::payments.status_active'),
        'pending' => __('core-saas::payments.status_pending'),
        default => __('core-saas::payments.status_none'),
    };
@endphp
@if($axpOrg)
<section class="axp">
    <style>
        .axp { --axp-line: rgba(128,128,150,.28); --axp-muted: rgba(128,128,150,1); margin: 0 0 24px; }
        .axp h3 { margin: 0 0 4px; }
        .axp .axp-intro { margin: 0 0 16px; color: var(--axp-muted); }
        .axp .axp-box { border: 1px solid var(--axp-line); border-radius: 12px; padding: 16px; margin-bottom: 12px; }
        .axp .axp-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 8px; }
        .axp .axp-badge { font-size: .75rem; padding: 2px 10px; border-radius: 999px; border: 1px solid var(--axp-line); }
        .axp .axp-badge.is-active { background: rgba(34,170,94,.15); border-color: rgba(34,170,94,.5); }
        .axp .axp-badge.is-pending { background: rgba(230,160,20,.15); border-color: rgba(230,160,20,.5); }
        .axp .axp-desc { margin: 0 0 12px; color: var(--axp-muted); font-size: .9rem; }
        .axp label { display: block; font-size: .85rem; margin: 8px 0 4px; }
        .axp input, .axp select { width: 100%; max-width: 420px; padding: 8px 10px; border-radius: 8px; border: 1px solid var(--axp-line); background: transparent; color: inherit; font: inherit; }
        .axp .axp-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
        .axp button { padding: 8px 16px; border-radius: 8px; border: 1px solid var(--axp-line); background: transparent; color: inherit; font: inherit; cursor: pointer; }
        .axp button.primary { background: var(--brand, #382dd7); border-color: transparent; color: #fff; }
        .axp .axp-msg { padding: 8px 12px; border-radius: 8px; margin-bottom: 12px; font-size: .9rem; }
        .axp .axp-msg.ok { background: rgba(34,170,94,.15); }
        .axp .axp-msg.err { background: rgba(220,50,50,.15); }
        .axp .axp-hint { font-size: .8rem; color: var(--axp-muted); margin-top: 6px; word-break: break-all; }
    </style>

    <h3>{{ __('core-saas::payments.title') }}</h3>
    <p class="axp-intro">{{ __('core-saas::payments.intro') }}</p>

    @if(session('payments_status'))<div class="axp-msg ok">{{ session('payments_status') }}</div>@endif
    @if(session('payments_error'))<div class="axp-msg err">{{ session('payments_error') }}</div>@endif
    @if($errors->any() && ($errors->has('client_id') || $errors->has('client_secret') || $errors->has('mode') || $errors->has('webhook_id')))
        <div class="axp-msg err">{{ $errors->first() }}</div>
    @endif

    {{-- Stripe --}}
    <div class="axp-box">
        <div class="axp-head">
            <strong>{{ __('core-saas::payments.provider_stripe') }}</strong>
            <span class="axp-badge is-{{ $axpStatus('stripe') }}">{{ $axpLabel($axpStatus('stripe')) }}</span>
        </div>
        <p class="axp-desc">{{ __('core-saas::payments.stripe_desc') }}</p>
        <div class="axp-actions">
            @if($axpStatus('stripe') !== 'active')
                <form method="POST" action="{{ route('payments.gateways.stripe.connect') }}">@csrf
                    <button class="primary" type="submit">{{ $axpStatus('stripe') === 'pending' ? __('core-saas::payments.stripe_continue') : __('core-saas::payments.stripe_connect') }}</button>
                </form>
            @endif
            @if(in_array($axpStatus('stripe'), ['active', 'pending'], true))
                <form method="POST" action="{{ route('payments.gateways.disconnect', 'stripe') }}" onsubmit="return confirm(@js(__('core-saas::payments.disconnect_confirm')))">@csrf @method('DELETE')
                    <button type="submit">{{ __('core-saas::payments.disconnect') }}</button>
                </form>
            @endif
        </div>
    </div>

    {{-- PayPal --}}
    <div class="axp-box">
        <div class="axp-head">
            <strong>{{ __('core-saas::payments.provider_paypal') }}</strong>
            <span class="axp-badge is-{{ $axpStatus('paypal') }}">{{ $axpLabel($axpStatus('paypal')) }}</span>
        </div>
        <p class="axp-desc">{{ __('core-saas::payments.paypal_desc') }}</p>
        <form method="POST" action="{{ route('payments.gateways.paypal.save') }}" autocomplete="off">@csrf
            <label for="axp-pp-id">{{ __('core-saas::payments.client_id') }}</label>
            <input id="axp-pp-id" name="client_id" type="text" required maxlength="255" autocomplete="off" value="{{ old('client_id') }}">
            <label for="axp-pp-secret">{{ __('core-saas::payments.client_secret') }}</label>
            <input id="axp-pp-secret" name="client_secret" type="password" required maxlength="255" autocomplete="new-password">
            <label for="axp-pp-mode">{{ __('core-saas::payments.mode') }}</label>
            <select id="axp-pp-mode" name="mode">
                <option value="live" @selected(old('mode', $axpRows['paypal']->meta['mode'] ?? 'live') === 'live')>{{ __('core-saas::payments.mode_live') }}</option>
                <option value="sandbox" @selected(old('mode', $axpRows['paypal']->meta['mode'] ?? 'live') === 'sandbox')>{{ __('core-saas::payments.mode_sandbox') }}</option>
            </select>
            <label for="axp-pp-wh">{{ __('core-saas::payments.webhook_id') }}</label>
            <input id="axp-pp-wh" name="webhook_id" type="text" maxlength="255" autocomplete="off" value="{{ old('webhook_id') }}">
            <div class="axp-hint">{{ __('core-saas::payments.webhook_hint') }} {{ route('webhooks.payments.paypal', $axpOrg->id) }}</div>
            <div class="axp-actions">
                <button class="primary" type="submit">{{ __('core-saas::payments.paypal_save') }}</button>
            </div>
        </form>
        @if(in_array($axpStatus('paypal'), ['active', 'pending'], true))
            <form method="POST" action="{{ route('payments.gateways.disconnect', 'paypal') }}" class="axp-actions" onsubmit="return confirm(@js(__('core-saas::payments.disconnect_confirm')))">@csrf @method('DELETE')
                <button type="submit">{{ __('core-saas::payments.disconnect') }}</button>
            </form>
        @endif
    </div>
</section>
@endif
