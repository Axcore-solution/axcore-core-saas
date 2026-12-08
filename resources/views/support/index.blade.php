@extends('layouts.app')
@section('title', __('core-saas::support.nav'))
@section('content')
@php
  $badge = ['open' => 'badge-warning', 'waiting' => 'badge-info', 'resolved' => 'badge-success', 'closed' => 'badge-neutral'];
  $openForm = $errors->any() || old('subject') || count($tickets) === 0;
@endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('core-saas::support.title') }}</h1><p>{{ __('core-saas::support.intro') }}</p></div>
</div>

@if ($problem)
  <div class="callout danger" style="margin-bottom:18px" data-support-problem><x-icon name="alert" :size="20" /><div>{{ $problem }} <a href="mailto:{{ config('core-saas.support.email') }}">{{ config('core-saas.support.email') }}</a></div></div>
@endif

<div class="grid grid-main">
  <section class="card card-pad" data-animate style="--i:1">
    <h3>{{ __('core-saas::support.my_tickets') }}</h3>
    @forelse ($tickets as $t)
      <a class="sup-row" href="{{ route('support.show', $t['id']) }}" data-ticket="{{ $t['number'] }}">
        <span class="sup-main"><b>{{ $t['subject'] }}</b><small>{{ $t['number'] }} · {{ \Illuminate\Support\Carbon::parse($t['updated_at'])->locale(app()->getLocale())->diffForHumans() }}</small></span>
        <span class="badge {{ $badge[$t['status']] ?? 'badge-neutral' }}">{{ __('core-saas::support.status_'.$t['status']) }}</span>
      </a>
    @empty
      <p class="muted mt-2">{{ __('core-saas::support.none') }}</p>
    @endforelse
  </section>

  <section class="card card-pad" data-animate style="--i:2">
    <details @if ($openForm) open @endif>
      <summary class="btn btn-primary btn-block" data-new-ticket><x-icon name="plus" :size="16" /> {{ __('core-saas::support.new_ticket') }}</summary>
      <form method="POST" action="{{ route('support.store') }}" class="mt-4">
        @csrf
        <div class="field"><label class="label" for="s-subject">{{ __('core-saas::support.subject') }}</label><input class="input" id="s-subject" name="subject" required maxlength="160" value="{{ old('subject') }}">@error('subject')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label class="label" for="s-category">{{ __('core-saas::support.category') }}</label>
          <select class="select" id="s-category" name="category">@foreach (\Axcore\CoreSaas\Services\SupportDesk::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('category', 'question') === $c)>{{ __('core-saas::support.category_'.$c) }}</option>@endforeach</select></div>
        <div class="field"><label class="label" for="s-priority">{{ __('core-saas::support.priority') }}</label>
          <select class="select" id="s-priority" name="priority">@foreach (\Axcore\CoreSaas\Services\SupportDesk::PRIORITIES as $p)<option value="{{ $p }}" @selected(old('priority', 'normal') === $p)>{{ __('core-saas::support.priority_'.$p) }}</option>@endforeach</select></div>
        <div class="field"><label class="label" for="s-message">{{ __('core-saas::support.message') }}</label><textarea class="textarea" id="s-message" name="message" rows="6" required maxlength="5000">{{ old('message') }}</textarea>@error('message')<span class="error">{{ $message }}</span>@enderror</div>
        <button class="btn btn-primary btn-block" type="submit">{{ __('core-saas::support.send') }}</button>
        <p class="muted mt-2" style="font-size:13px">{{ __('core-saas::support.reply_by_email', ['email' => auth()->user()->email]) }}</p>
      </form>
    </details>
  </section>
</div>

@if ($articles)
  <section class="card card-pad" data-animate style="--i:3;margin-top:18px">
    <h3>{{ __('core-saas::support.articles') }}</h3>
    @foreach ($articles as [$question, $answer])
      <details class="sup-faq"><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
    @endforeach
  </section>
@endif
@include('core-saas::support.styles')
@endsection
