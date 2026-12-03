@extends('layouts.registration')

@section('title', 'Entry pass · '.$event->title)

@section('content')
    <div class="pass-page">
        <div class="pass-intro">
            <span class="status-badge published">Registration confirmed</span>
            <h1>Your event pass</h1>
            <p class="muted">Show this QR code at the entrance. Print the pass or save it as a PDF to keep a copy.</p>
            <div class="actions spaced">
                <button class="button primary" type="button" data-print hidden>Print / Save PDF</button>
                <a class="button secondary" href="{{ route('registration.index', $company) }}">Back to events</a>
            </div>
            <div class="field spaced">
                <span>Entry code</span>
                <div class="link-control" data-copy>
                    <input aria-label="Entry code" value="{{ $pass->reference }}" readonly data-copy-value>
                    <button class="button secondary compact" type="button" data-copy-button hidden>Copy code</button>
                    <span class="sr-only" aria-live="polite" data-copy-status></span>
                </div>
            </div>
        </div>
        <article class="event-pass" aria-label="Event entry pass">
            <header class="pass-company">{{ $company->name }}</header>
            <div class="pass-identity">
                <span class="eyebrow">Entry pass</span>
                <h2>{{ $pass->attendee_name }}</h2>
                <p>{{ $event->title }}</p>
            </div>
            <img class="pass-qr" src="{{ route('registration.qr', [$company, $event, $pass->reference]) }}" alt="QR code for event check-in" width="420" height="420">
            <p class="pass-reference">{{ $pass->reference }}</p>
        </article>
    </div>
@endsection
