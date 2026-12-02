<div class="accent-bar"><div class="tip"></div></div>
<div class="doc-footer">
  <table><tr>
    <td><b>{{ $org->name }}</b>@if ($org->address) &nbsp;·&nbsp; {{ $org->address }}@endif</td>
  </tr><tr>
    <td class="faint">{{ __('core-saas::pdf.generated_with', ['product' => $productName]) }} &nbsp;·&nbsp; {{ __('core-saas::pdf.powered_by', ['brand' => 'Axcore Solutions']) }} &nbsp;·&nbsp; axcore.org</td>
  </tr></table>
</div>

<table>
  <tr>
    <td style="width:55%">
      @if ($logo)
        <img src="{{ $logo }}" style="width:{{ $logoBox['w'] }}mm;height:{{ $logoBox['h'] }}mm" alt="">
      @endif
      <div class="head-org">{{ $org->name }}</div>
      <div class="head-meta">
        @if ($org->address){{ $org->address }}<br>@endif
        {{ implode('  ·  ', array_filter([$org->phone, $org->billing_email])) }}
      </div>
    </td>
    <td style="text-align:right">
      <div class="doc-title">{{ $docTitle }}</div>
      @foreach (($docLines ?? []) as $line)
        <div class="doc-sub">{{ $line }}</div>
      @endforeach
      @if (! empty($badge))
        <div style="margin-top:2.4mm"><span class="pill pill-{{ $badge['tone'] ?? 'ok' }}">{{ $badge['text'] }}</span></div>
      @endif
    </td>
  </tr>
</table>
