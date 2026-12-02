<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
@include('core-saas::pdf.partials.doc-styles')
.totals td{padding:1.6mm 2.6mm;font-size:8.4pt}
.totals .grand td{font-size:11pt;font-weight:700;color:{{ $primary }};border-top:.3mm solid #e3e5ee;padding-top:2.6mm}
.thanks{margin-top:10mm;font-size:9pt;font-weight:600;color:#10142a}
</style>
</head>
<body>
@include('core-saas::pdf.partials.doc-header', [
  'docTitle' => 'Invoice',
  'docLines' => ['No. '.$invoiceNumber, 'Issued '.\Illuminate\Support\Carbon::parse($issuedOn)->format('M j, Y')],
  'badge' => ['text' => strtoupper($status), 'tone' => strtolower($status) === 'paid' ? 'ok' : 'warn'],
])

<table style="margin-top:9mm">
  <tr>
    <td style="width:50%;padding-right:3mm">
      <div class="panel">
        <div class="lbl">Billed to</div>
        <div style="font-size:10pt;font-weight:600;margin-top:1.2mm">{{ $billedTo }}</div>
        @foreach ($billedToLines as $line)
          <div class="muted" style="font-size:7.8pt">{{ $line }}</div>
        @endforeach
      </div>
    </td>
    <td style="width:50%;padding-left:3mm">
      <div class="panel">
        <table>
          <tr><td class="lbl">Invoice no.</td><td style="text-align:right;font-weight:600">{{ $invoiceNumber }}</td></tr>
          <tr><td class="lbl" style="padding-top:1.4mm">Date</td><td style="text-align:right;padding-top:1.4mm">{{ \Illuminate\Support\Carbon::parse($issuedOn)->format('M j, Y') }}</td></tr>
          <tr><td class="lbl" style="padding-top:1.4mm">Amount</td><td style="text-align:right;padding-top:1.4mm;font-weight:600">{{ $money($total) }}</td></tr>
        </table>
      </div>
    </td>
  </tr>
</table>

<table class="grid" style="margin-top:8mm">
  <thead><tr><th>Description</th><th class="r" style="width:32mm">Amount</th></tr></thead>
  <tbody>
    @foreach ($lines as $i => $line)
      <tr class="{{ $i % 2 ? 'odd' : '' }}">
        <td>{{ $line['description'] }}</td>
        <td class="r">{{ $money($line['amount']) }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

<table class="totals" style="margin-top:3mm;width:46%;margin-left:54%">
  <tr><td class="muted">Subtotal</td><td style="text-align:right">{{ $money($total) }}</td></tr>
  <tr><td class="muted">Paid</td><td style="text-align:right">{{ strtolower($status) === 'paid' ? $money($total) : $money(0) }}</td></tr>
  <tr class="grand"><td>Balance due</td><td style="text-align:right">{{ strtolower($status) === 'paid' ? $money(0) : $money($total) }}</td></tr>
</table>

<div class="thanks">Thank you for training with {{ $org->name }}.</div>
@if ($notes)
  <div class="muted" style="margin-top:1.4mm;font-size:7.8pt">{{ $notes }}</div>
@endif
</body>
</html>
