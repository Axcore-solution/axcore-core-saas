<!DOCTYPE html>
<html lang="{{ \Axcore\CoreSaas\Support\Locales::htmlLang() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $title }} · {{ $org->name }}</title>
<style>
@font-face{font-family:'Poppins';font-weight:500;font-display:swap;src:url('/assets/fonts/poppins-latin-500.woff2') format('woff2')}
@font-face{font-family:'Poppins';font-weight:600;font-display:swap;src:url('/assets/fonts/poppins-latin-600.woff2') format('woff2')}
@font-face{font-family:'Poppins';font-weight:700;font-display:swap;src:url('/assets/fonts/poppins-latin-700.woff2') format('woff2')}
@font-face{font-family:'Inter';font-weight:100 900;font-display:swap;src:url('/assets/fonts/inter-latin-wght.woff2') format('woff2')}
*{box-sizing:border-box}
body{margin:0;background:#eef0f6;color:#10142a;font:13px/1.5 'Inter',system-ui,sans-serif}
.bar{position:sticky;top:0;display:flex;gap:10px;align-items:center;justify-content:space-between;padding:12px 20px;background:#0d1124;color:#fff;z-index:2}
.bar b{font:600 14px 'Poppins',sans-serif}
.bar button{font:600 13px 'Inter',sans-serif;border:0;border-radius:10px;padding:9px 16px;cursor:pointer}
.bar .p{background:{{ $primary }};color:#fff}
.bar .c{background:rgba(255,255,255,.12);color:#fff}
.sheet{max-width:1050px;margin:24px auto;background:#fff;border-radius:14px;box-shadow:0 20px 50px -24px rgba(13,17,36,.35);padding:38px 42px;position:relative;overflow:hidden}
.sheet:before{content:"";position:absolute;left:0;right:0;top:0;height:6px;background:linear-gradient(90deg,{{ $primary }},{{ $accent }})}
.head{display:flex;justify-content:space-between;gap:24px;align-items:flex-start}
.logo{max-height:52px;max-width:200px;display:block}
.mono{width:48px;height:48px;border-radius:12px;background:{{ $primary }};color:#fff;display:grid;place-items:center;font:700 18px 'Poppins',sans-serif}
.org{font:600 16px 'Poppins',sans-serif;margin-top:10px}
.meta{color:#5b637a;font-size:12px}
.title{font:700 26px/1.1 'Poppins',sans-serif;color:{{ $primary }};text-align:right}
.sub{color:#5b637a;font-size:12px;text-align:right;margin-top:6px}
.chips{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-top:26px}
.chip{background:#f6f7fb;border:1px solid #eceef5;border-radius:12px;padding:12px 14px}
.lbl{font-size:10.5px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#8a90a6}
.chip .v{font:600 19px 'Poppins',sans-serif;margin-top:2px}
h2{font:600 15px 'Poppins',sans-serif;margin:28px 0 10px}
table{width:100%;border-collapse:collapse}
th{background:{{ $tint }};text-align:left;font-size:10.5px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:#2b3147;padding:9px 10px;border-bottom:2px solid {{ $primary }}}
td{padding:8px 10px;border-bottom:1px solid #eceef5}
tr:nth-child(even) td{background:#fafbfd}
.r{text-align:right}.c{text-align:center}
.empty{text-align:center;color:#8a90a6;padding:24px}
.foot{margin-top:34px;padding-top:12px;border-top:1px solid #e3e5ee;display:flex;justify-content:space-between;gap:12px;color:#8a90a6;font-size:11px}
.foot a{color:inherit}
@page{size:A4 {{ $orientation ?? 'portrait' }};margin:14mm}
@media print{
  body{background:#fff}
  .bar{display:none}
  .sheet{box-shadow:none;margin:0;padding:0;border-radius:0;max-width:none}
  .sheet:before{display:none}
  th{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  tr{break-inside:avoid}
}
</style>
</head>
<body>
<div class="bar">
  <b>{{ $title }}</b>
  <div>
    <button class="c" type="button" onclick="history.length > 1 ? history.back() : window.close()">{{ __('core-saas::export.close') }}</button>
    <button class="p" type="button" onclick="window.print()">{{ __('core-saas::export.print') }}</button>
  </div>
</div>
<div class="sheet">
  <div class="head">
    <div>
      @if ($logo)
        <img class="logo" src="{{ $logo }}" alt="{{ $org->name }}">
      @else
        <div class="mono">{{ $org->initials() }}</div>
      @endif
      <div class="org">{{ $org->name }}</div>
      <div class="meta">{{ implode(' · ', array_filter([$org->address, $org->phone, $org->billing_email])) }}</div>
    </div>
    <div>
      <div class="title">{{ $title }}</div>
      @if ($subtitle)<div class="sub">{{ $subtitle }}</div>@endif
      <div class="sub">{{ __('core-saas::pdf.generated', ['date' => \Axcore\CoreSaas\Support\Pdf::date($generatedAt, true)]) }}</div>
    </div>
  </div>

  @if (count($summary))
    <div class="chips">
      @foreach ($summary as $chip)
        <div class="chip"><div class="lbl">{{ $chip['label'] }}</div><div class="v">{{ $chip['value'] }}</div></div>
      @endforeach
    </div>
  @endif

  @foreach ($sections as $section)
    @if (! empty($section['title']))<h2>{{ $section['title'] }}</h2>@else<div style="height:24px"></div>@endif
    <table>
      <thead><tr>
        @foreach ($section['columns'] as $col)
          <th class="{{ ($col['align'] ?? '') === 'right' ? 'r' : (($col['align'] ?? '') === 'center' ? 'c' : '') }}">{{ $col['label'] }}</th>
        @endforeach
      </tr></thead>
      <tbody>
        @forelse ($section['rows'] as $row)
          <tr>
            @foreach ($section['columns'] as $key => $col)
              <td class="{{ ($col['align'] ?? '') === 'right' ? 'r' : (($col['align'] ?? '') === 'center' ? 'c' : '') }}">{{ $display($row[$key] ?? '') }}</td>
            @endforeach
          </tr>
        @empty
          <tr><td class="empty" colspan="{{ count($section['columns']) }}">{{ $section['empty'] ?? __('core-saas::pdf.empty') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  @endforeach

  <div class="foot">
    <span>{{ $org->name }}</span>
    <span>{!! __('core-saas::export.generated_with_powered', ['product' => e($productName), 'link' => '<a href="https://axcore.org" target="_blank" rel="noopener">Axcore Solutions · axcore.org</a>']) !!}</span>
  </div>
</div>
<script>
  (document.fonts ? document.fonts.ready : Promise.resolve()).then(function () { setTimeout(function () { window.print(); }, 350); });
</script>
</body>
</html>
