{{-- the conversation; also returned on its own when the open ticket page checks for new replies --}}
@php
  $badge = ['open' => 'badge-warning', 'waiting' => 'badge-info', 'resolved' => 'badge-success', 'closed' => 'badge-neutral'];
  $when = fn ($d) => \Illuminate\Support\Carbon::parse($d)->locale(app()->getLocale())->diffForHumans();
@endphp
<div class="sup-thread" id="sup-thread" aria-live="polite" data-messages="{{ count($messages) }}" data-status="{{ $ticket['status'] }}"
     data-badge="badge {{ $badge[$ticket['status']] ?? 'badge-neutral' }}" data-label="{{ __('core-saas::support.status_'.$ticket['status']) }}">
  @foreach ($messages as $m)
    @php
      $team = $m['author_type'] === 'agent';
      $who = ! $team ? $m['author_name'] : ($m['author_name'] === 'Administrator' ? 'Axcore Solutions' : __('core-saas::support.team', ['name' => $m['author_name']]));
    @endphp
    <div class="sup-line {{ $team ? 'from-team' : '' }}">
      <span class="sup-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim((string) $who) ?: '?', 0, 1)) }}</span>
      <div class="sup-msg {{ $team ? 'from-team' : '' }}">
        <small>{{ $who }} · {{ $when($m['created_at']) }}</small>
        <p>{{ $m['body'] }}</p>
      </div>
    </div>
  @endforeach
</div>
