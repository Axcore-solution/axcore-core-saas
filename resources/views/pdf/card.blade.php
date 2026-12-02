<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { font-family: sans-serif; margin: 0; width: 242.6pt; height: 153pt; box-sizing: border-box;
           padding: 10pt; color: #1b1b18; }
    .org { display: flex; align-items: center; gap: 6pt; margin-bottom: 10pt; }
    .org img { height: 24pt; }
    .org-name { font-weight: bold; font-size: 11pt; }
    .holder { font-size: 14pt; font-weight: bold; margin-bottom: 4pt; }
    .since { font-size: 9pt; color: #706f6c; margin-bottom: 8pt; }
    .extra { font-size: 9pt; margin-bottom: 2pt; }
    .lost { position: absolute; bottom: 24pt; font-size: 7pt; color: #706f6c; width: 220pt; }
    .footer { position: absolute; bottom: 8pt; font-size: 6pt; color: #a1a09a; }
</style>
</head>
<body>
    <div class="org">
        @if($organization->logo_path)<img src="{{ public_path($organization->logo_path) }}">@endif
        <div class="org-name">{{ $organization->name }}</div>
    </div>

    <div class="holder">{{ $holderName }}</div>
    <div class="since">Member since {{ \Illuminate\Support\Carbon::parse($memberSince)->format('M Y') }}</div>

    @foreach($extraLines as $line)
        <div class="extra">{{ $line }}</div>
    @endforeach

    <div class="lost">{{ $lostCardInstructions }}</div>
    <div class="footer">{{ $footer }}</div>
</body>
</html>
