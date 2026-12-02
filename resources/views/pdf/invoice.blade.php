<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: sans-serif; font-size: 12px; color: #1b1b18; }
    .header { display: flex; justify-content: space-between; margin-bottom: 24px; }
    .org-name { font-size: 18px; font-weight: bold; }
    .meta { text-align: right; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { text-align: left; padding: 6px 8px; border-bottom: 1px solid #e3e3e0; }
    th { background: #f5f5f4; }
    .total-row td { font-weight: bold; border-top: 2px solid #1b1b18; }
    .footer { margin-top: 40px; font-size: 10px; color: #706f6c; text-align: center; }
</style>
</head>
<body>
    <div class="header">
        <div>
            @if($organization->logo_path)
                <img src="{{ public_path($organization->logo_path) }}" style="height: 48px;">
            @endif
            <div class="org-name">{{ $organization->name }}</div>
            @if($organization->address)<div>{{ $organization->address }}</div>@endif
            @if($organization->phone)<div>{{ $organization->phone }}</div>@endif
        </div>
        <div class="meta">
            <div><strong>Invoice #{{ $invoiceNumber }}</strong></div>
            <div>{{ \Illuminate\Support\Carbon::parse($issuedOn)->format('M j, Y') }}</div>
        </div>
    </div>

    <div><strong>Billed to:</strong> {{ $billedTo }}</div>

    <table>
        <thead>
            <tr><th>Description</th><th style="text-align:right;">Amount</th></tr>
        </thead>
        <tbody>
            @foreach($lines as $line)
                <tr>
                    <td>{{ $line['description'] }}</td>
                    <td style="text-align:right;">{{ $organization->currency }} {{ number_format($line['amount'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>Total</td>
                <td style="text-align:right;">{{ $organization->currency }} {{ number_format($total, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">{{ $footer }}</div>
</body>
</html>
