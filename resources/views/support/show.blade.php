@extends('layouts.app')
@section('title', $ticket['number'])
@section('content')
@php
  $badge = ['open' => 'badge-warning', 'waiting' => 'badge-info', 'resolved' => 'badge-success', 'closed' => 'badge-neutral'];
  $when = fn ($d) => \Illuminate\Support\Carbon::parse($d)->locale(app()->getLocale())->diffForHumans();
@endphp
<p style="margin-bottom:12px"><a class="btn btn-ghost btn-sm" href="{{ route('support.index') }}"><x-icon name="arrow-left" :size="16" /> {{ __('core-saas::support.back') }}</a></p>
<div class="page-head" data-animate>
  <div><h1 style="overflow-wrap:anywhere">{{ $ticket['subject'] }}</h1><p>{{ $ticket['number'] }} · {{ __('core-saas::support.category_'.$ticket['category']) }} <span class="badge {{ $badge[$ticket['status']] ?? 'badge-neutral' }}">{{ __('core-saas::support.status_'.$ticket['status']) }}</span></p></div>
</div>

<section class="card card-pad" data-animate style="--i:1">
  @foreach ($messages as $m)
    <div class="sup-msg {{ $m['author_type'] === 'agent' ? 'from-team' : '' }}">
      <small>{{ $m['author_type'] !== 'agent' ? $m['author_name'] : ($m['author_name'] === 'Administrator' ? 'Axcore Solutions' : __('core-saas::support.team', ['name' => $m['author_name']])) }} · {{ $when($m['created_at']) }}</small>
      <p>{{ $m['body'] }}</p>
    </div>
  @endforeach

  @if ($ticket['status'] === 'closed')
    <p class="muted mt-4">{{ __('core-saas::support.is_closed') }}</p>
  @else
    <form method="POST" action="{{ route('support.reply', $ticket['id']) }}" class="mt-4">
      @csrf
      <div class="field"><label class="label" for="s-reply">{{ __('core-saas::support.your_reply') }}</label><textarea class="textarea" id="s-reply" name="message" rows="4" required maxlength="5000">{{ old('message') }}</textarea>@error('message')<span class="error">{{ $message }}</span>@enderror</div>
      <button class="btn btn-primary" type="submit">{{ __('core-saas::support.send_reply') }}</button>
    </form>
    <form method="POST" action="{{ route('support.close', $ticket['id']) }}" class="mt-4" data-confirm="{{ __('core-saas::support.close_confirm') }}" data-confirm-title="{{ __('core-saas::support.close') }}" data-confirm-label="{{ __('core-saas::support.close') }}">
      @csrf
      <button class="btn btn-secondary" type="submit">{{ __('core-saas::support.close') }}</button>
    </form>
  @endif
</section>
@include('core-saas::support.styles')
@endsection
