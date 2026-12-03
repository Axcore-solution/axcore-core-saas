@php
    use Axcore\CoreSaas\Support\Currencies;
    $brand = $organization?->brandColor() ?? '#382dd7';
    $logo = $organization?->logoUrl();
    $amount = Currencies::format($payment->amount(), $payment->currency, app()->getLocale());
    $icon = ['succeeded' => '✓', 'pending' => '…', 'failed' => '!', 'cancelled' => '×'][$outcome] ?? '…';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('core-saas::payments.return_'.$outcome.'_title') }}</title>
    <style>
        :root { --brand: {{ $brand }}; --bg: #f6f7fb; --card: #fff; --text: #1c1d2b; --muted: #6b6e85; }
        @media (prefers-color-scheme: dark) { :root { --bg: #14151f; --card: #1d1f2d; --text: #f2f3fa; --muted: #a2a5bd; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 16px; background: var(--bg); color: var(--text); font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .card { width: 100%; max-width: 420px; background: var(--card); border-radius: 16px; padding: 32px 24px; text-align: center; box-shadow: 0 8px 30px rgba(0,0,0,.08); }
        .logo { max-height: 48px; max-width: 160px; margin-bottom: 16px; }
        .org { font-weight: 600; margin-bottom: 20px; color: var(--muted); }
        .icon { width: 64px; height: 64px; border-radius: 50%; margin: 0 auto 16px; display: grid; place-items: center; font-size: 32px; color: #fff; background: var(--brand); }
        h1 { font-size: 1.25rem; margin: 0 0 8px; }
        p { margin: 0 0 8px; color: var(--muted); line-height: 1.5; }
    </style>
</head>
<body>
    <main class="card">
        @if($logo)<img class="logo" src="{{ $logo }}" alt="">@endif
        @if($organization)<div class="org">{{ $organization->name }}</div>@endif
        <div class="icon" aria-hidden="true">{{ $icon }}</div>
        <h1>{{ __('core-saas::payments.return_'.$outcome.'_title') }}</h1>
        <p>{{ __('core-saas::payments.return_'.$outcome.'_text', ['amount' => $amount, 'org' => $organization?->name]) }}</p>
        @if($outcome === 'succeeded')<p>{{ __('core-saas::payments.close_hint') }}</p>@endif
    </main>
</body>
</html>
