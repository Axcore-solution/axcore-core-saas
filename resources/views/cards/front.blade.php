<div class="axc-card axc-front">
  <img class="bg" src="{{ $frontBg }}" alt="">

  @if ($logo)
    <div class="abs plate"><img src="{{ $logo }}" style="width:{{ $logoBox['w'] }}mm;height:{{ $logoBox['h'] }}mm" alt="{{ $org->name }}"></div>
    <div class="abs head">
      <div class="title">{{ $card['card_title'] }}</div>
      <div class="gym">{{ $org->name }}</div>
    </div>
  @else
    <div class="abs mono" style="background:{{ $accent }}">{{ $org->initials() }}</div>
    <div class="abs mono-name">{{ $org->name }}</div>
    <div class="abs head"><div class="title">{{ $card['card_title'] }}</div></div>
  @endif

  <div class="abs identity">
    <div class="name" style="font-size:{{ $nameSize }}pt;line-height:{{ round($nameSize * 1.18, 1) }}pt">{{ $card['holder_name'] }}</div>
    @if ($card['subtitle'] !== '')
      <div class="sub" style="color:{{ $accent }}">{{ $card['subtitle'] }}</div>
    @endif
  </div>

  <table class="abs info">
    <tr>
      <td style="width:26mm">
        <div class="lbl">{{ $card['id_label'] }}</div>
        <div class="val">{{ $card['code'] }}</div>
      </td>
      <td>
        <div class="lbl">{{ $card['valid_label'] }}</div>
        <div class="val">{{ $card['valid_value'] }}</div>
      </td>
    </tr>
  </table>

  @if ($qr)
    <div class="abs qr"><img src="{{ $qr }}" alt="{{ __('core-saas::card.qr_alt') }}"></div>
    <div class="abs scan">{{ __('core-saas::card.scan_to_verify') }}</div>
  @endif

  <div class="abs powered">{{ $powered }}</div>
</div>
