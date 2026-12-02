<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
@include('core-saas::pdf.partials.doc-styles')
</style>
</head>
<body>
@include('core-saas::pdf.partials.doc-header', [
  'docTitle' => $title,
  'docLines' => array_filter([$subtitle, __('core-saas::pdf.generated', ['date' => \Axcore\CoreSaas\Support\Pdf::date($generatedAt, true)])]),
])

@if (count($summary))
  <table class="chips" style="margin-top:8mm">
    <tr>
      @foreach ($summary as $chip)
        <td><div class="chip"><div class="lbl">{{ $chip['label'] }}</div><div class="v">{{ $chip['value'] }}</div></div></td>
      @endforeach
    </tr>
  </table>
@endif

@foreach ($sections as $s => $section)
  @if (! empty($section['title']))
    <div class="section-title">{{ $section['title'] }}</div>
  @else
    <div style="height:7mm"></div>
  @endif
  <table class="grid">
    <thead>
      <tr>
        @foreach ($section['columns'] as $col)
          <th class="{{ ($col['align'] ?? 'left') === 'right' ? 'r' : (($col['align'] ?? '') === 'center' ? 'c' : '') }}">{{ $col['label'] }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @forelse ($section['rows'] as $i => $row)
        <tr class="{{ $i % 2 ? 'odd' : '' }}">
          @foreach ($section['columns'] as $key => $col)
            <td class="{{ ($col['align'] ?? 'left') === 'right' ? 'r' : (($col['align'] ?? '') === 'center' ? 'c' : '') }}">{{ $display($row[$key] ?? '') }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td class="empty" colspan="{{ count($section['columns']) }}">{{ $section['empty'] ?? __('core-saas::pdf.empty') }}</td></tr>
      @endforelse
    </tbody>
  </table>
@endforeach
</body>
</html>
