@extends('layouts.registration')

@section('title', $company->name.' registrations')

@section('content')
    <div class="public-hero page-heading">
        <span class="eyebrow">Employee registration</span>
        <h1>{{ $company->name }} events</h1>
        <p>Choose an event to open its registration form.</p>
    </div>
    <div class="public-events">
        @forelse ($events as $event)
            <article class="panel public-event">
                @if ($event->cover_path)
                    <img class="event-card-cover" src="{{ route('registration.cover', [$company, $event]) }}" alt="" loading="lazy">
                @endif
                <span class="eyebrow">{{ $event->typeLabel() }}</span>
                <h2>{{ $event->title }}</h2>
                <p class="muted">{{ $event->schedule() ?? 'Date to be announced' }} · {{ $event->formatLabel() }}</p>
                @if ($event->venue)<p class="muted">{{ $event->venue }}</p>@endif
                <a class="button primary spaced" data-registration-popup href="{{ route('registration.create', [$company, $event]) }}">Register <span aria-hidden="true">→</span></a>
            </article>
        @empty
            <section class="panel"><h2>No open registrations</h2><p class="muted">Published events from {{ $company->name }} will appear here.</p></section>
        @endforelse
    </div>
    @include('shared.page-links', ['items' => $events])
@endsection
