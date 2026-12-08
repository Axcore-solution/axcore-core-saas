@extends('layouts.app')
@section('title', $ticket['number'])
@section('content')
@php
  $badge = ['open' => 'badge-warning', 'waiting' => 'badge-info', 'resolved' => 'badge-success', 'closed' => 'badge-neutral'];
@endphp
<p style="margin-bottom:12px"><a class="btn btn-ghost btn-sm" href="{{ route('support.index') }}"><x-icon name="arrow-left" :size="16" /> {{ __('core-saas::support.back') }}</a></p>
<div class="page-head" data-animate>
  <div><h1 style="overflow-wrap:anywhere">{{ $ticket['subject'] }}</h1><p>{{ $ticket['number'] }} · {{ __('core-saas::support.category_'.$ticket['category']) }} <span id="sup-status" class="badge {{ $badge[$ticket['status']] ?? 'badge-neutral' }}">{{ __('core-saas::support.status_'.$ticket['status']) }}</span></p></div>
</div>

<section class="card sup-convo" data-animate style="--i:1">
  @include('core-saas::support.thread')

  <div class="sup-compose">
    @if ($ticket['status'] === 'closed')
      <p class="muted">{{ __('core-saas::support.is_closed') }}</p>
    @else
      <form method="POST" action="{{ route('support.reply', $ticket['id']) }}">
        @csrf
        <div class="field"><label class="label" for="s-reply">{{ __('core-saas::support.your_reply') }}</label><textarea class="textarea" id="s-reply" name="message" rows="3" required maxlength="5000">{{ old('message') }}</textarea>@error('message')<span class="error">{{ $message }}</span>@enderror</div>
        <button class="btn btn-primary" type="submit">{{ __('core-saas::support.send_reply') }}</button>
      </form>
      <form method="POST" action="{{ route('support.close', $ticket['id']) }}" class="mt-4" data-confirm="{{ __('core-saas::support.close_confirm') }}" data-confirm-title="{{ __('core-saas::support.close') }}" data-confirm-label="{{ __('core-saas::support.close') }}">
        @csrf
        <button class="btn btn-secondary" type="submit">{{ __('core-saas::support.close') }}</button>
      </form>
    @endif
  </div>
</section>
@include('core-saas::support.styles')
<script>
(function () {
  // New replies appear by themselves. Only the conversation and the status are swapped, never the reply box.
  var url = @json(route('support.show', $ticket['id'])), busy = false, delay = 5000, timer;
  function plan() { clearTimeout(timer); timer = setTimeout(check, delay); }
  function check() {
    if (busy || document.hidden) return plan();
    busy = true;
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { if (!r.ok || r.redirected) throw new Error('unavailable'); return r.text(); })
      .then(function (html) {
        var next = new DOMParser().parseFromString(html, 'text/html').getElementById('sup-thread');
        var now = document.getElementById('sup-thread');
        if (!next || !now) return;
        delay = 5000;
        if ((next.dataset.status === 'closed') !== (now.dataset.status === 'closed')) return location.reload();
        var more = +next.dataset.messages > +now.dataset.messages;
        if (!more && next.dataset.status === now.dataset.status) return;
        var badge = document.getElementById('sup-status');
        badge.className = next.dataset.badge; badge.textContent = next.dataset.label;
        now.replaceWith(next);
        if (more && next.lastElementChild) { next.lastElementChild.classList.add('is-new'); next.lastElementChild.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
      })
      .catch(function () { delay = Math.min(delay * 2, 60000); })
      .then(function () { busy = false; plan(); });
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
  plan();
})();
</script>
@endsection
