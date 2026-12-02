<div class="axc-card axc-back{{ ! empty($last) ? ' last' : '' }}">
  <img class="bg" src="{{ $backBg }}" alt="">

  <div class="abs band-name">{{ $org->name }}</div>
  <div class="abs band-id">ID · {{ $card['code'] }}</div>

  <div class="abs return">
    <div class="lbl">If found, please return to</div>
    <div class="org">{{ $org->name }}</div>
    @if (count($contact))
      <div class="line">{!! implode('<br>', array_map('e', $contact)) !!}</div>
    @endif
  </div>

  <div class="abs meta">
    <div class="lbl">{{ $card['holder_label'] }}</div>
    <div class="val">{{ $card['holder_name'] }}</div>
    @if ($card['since'] !== '')
      <div class="lbl">{{ $card['since_label'] }}</div>
      <div class="val">{{ $card['since'] }}</div>
    @endif
  </div>

  <div class="abs terms">{{ $card['terms'] }}</div>

  <div class="abs sig"><div class="abs sig-lbl">Member signature</div></div>

  <div class="abs powered">{{ $powered }}</div>
</div>
