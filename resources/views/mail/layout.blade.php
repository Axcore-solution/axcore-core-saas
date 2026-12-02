@php
  $primary = $organization->brandColor();
  $logoUrl = $organization->logoUrl();
  $product = ucfirst((string) config('core-saas.product', 'Axcore'));
@endphp
<!DOCTYPE html>
<html lang="{{ \Axcore\CoreSaas\Support\Locales::htmlLang() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $organization->name }}</title>
</head>
<body style="margin:0;padding:0;background:#f2f3f8;font-family:Arial,Helvetica,sans-serif;color:#10142a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f3f8;padding:28px 12px">
  <tr>
    <td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden">
        <tr><td style="height:5px;background:{{ $primary }};font-size:0;line-height:0">&nbsp;</td></tr>
        <tr>
          <td style="padding:26px 30px 8px 30px">
            @if ($logoUrl)
              <img src="{{ $logoUrl }}" alt="{{ $organization->name }}" style="max-height:44px;max-width:200px;display:block;border:0">
            @endif
            <div style="font-size:17px;font-weight:bold;margin-top:{{ $logoUrl ? '12px' : '0' }}">{{ $organization->name }}</div>
          </td>
        </tr>
        <tr>
          <td style="padding:10px 30px 26px 30px;font-size:15px;line-height:1.6;color:#2b3147">
            {!! $content !!}
          </td>
        </tr>
        <tr>
          <td style="padding:16px 30px;background:#f8f9fc;border-top:1px solid #eceef5;font-size:12px;line-height:1.6;color:#8a90a6">
            {{ $organization->name }}@if ($organization->address) &middot; {{ $organization->address }}@endif
            @if ($organization->phone)<br>{{ $organization->phone }}@endif
            <br>{!! __('core-saas::mail.sent_with', ['product' => e($product), 'link' => '<a href="https://axcore.org" style="color:#8a90a6">Axcore Solutions</a>']) !!}
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
