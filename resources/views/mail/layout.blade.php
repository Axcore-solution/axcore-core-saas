<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: sans-serif; color: #1b1b18; max-width: 560px; margin: 0 auto; padding: 24px;">
    <div style="margin-bottom: 20px;">
        @if($organization->logo_path)
            <img src="{{ asset($organization->logo_path) }}" style="height: 40px;">
        @endif
        <div style="font-weight: bold; font-size: 16px;">{{ $organization->name }}</div>
    </div>

    <div style="font-size: 14px; line-height: 1.5;">
        {!! $content !!}
    </div>

    <div style="margin-top: 32px; font-size: 11px; color: #706f6c;">
        {{ config('core-saas.branding.footer') }}
    </div>
</body>
</html>
