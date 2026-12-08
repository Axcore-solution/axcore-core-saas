<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f2f3f8;font-family:Arial,Helvetica,sans-serif;color:#10142a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f3f8;padding:28px 12px">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden">
      <tr><td style="height:5px;background:#f35923;font-size:0;line-height:0">&nbsp;</td></tr>
      <tr><td style="padding:26px 30px;font-size:15px;line-height:1.6;color:#2b3147">
        <div style="font-size:18px;font-weight:bold;color:#10142a;margin-bottom:10px">{{ $heading }}</div>
        @foreach ($lines as $line)<div>{{ $line }}</div>@endforeach
        @if (! empty($quote))
          <div style="margin:16px 0;padding:12px 16px;background:#f8f9fc;border-left:3px solid #f35923;border-radius:6px">{!! nl2br(e($quote)) !!}</div>
        @endif
        <div style="margin-top:20px"><a href="{{ $url }}" style="display:inline-block;background:#c93f0c;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 20px;border-radius:8px">{{ $button }}</a></div>
      </td></tr>
      <tr><td style="padding:16px 30px;background:#f8f9fc;border-top:1px solid #eceef5;font-size:12px;color:#8a90a6"><a href="https://axcore.org" style="color:#8a90a6">Axcore Solutions · axcore.org</a></td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
