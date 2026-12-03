@extends('layouts.portal')

@section('title', 'Check-in')

@section('content')
    <div class="page-heading">
        @if ($prefix === 'platform')
            <a class="back-link" href="{{ route('platform.events.index', ['company' => $company->slug]) }}">← Events</a>
        @endif
        <h1>{{ $selectedEvent ? $selectedEvent->title.' · Check-in' : 'Check-in' }}</h1>
        <p class="muted">Scan a QR pass or enter the code printed below it.</p>
    </div>
    <div class="stack narrow">
        <section class="panel entry-desk">
            <div class="panel-heading">
                <h2>Scan a pass</h2>
                <span class="status-badge">{{ $entryEvents->count() }} {{ \Illuminate\Support\Str::plural('event', $entryEvents->count()) }}</span>
            </div>
            @if ($entryEvents->isEmpty())
                <p class="empty muted">No events are available for check-in.</p>
            @else
                <form method="POST" action="{{ route($prefix.'.check-in.store', $company) }}" class="form-stack spaced" data-entry-scanner>
                    @csrf
                    <div class="field">
                        <label for="entry-event">Event</label>
                        <select id="entry-event" name="event">
                            <option value="">All available events</option>
                            @foreach ($entryEvents as $entryEvent)
                                <option value="{{ $entryEvent->slug }}" @selected($event === $entryEvent->slug)>{{ $entryEvent->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="field"><span>Pass code or scanned URL</span>
                        <input name="reference" maxlength="800" autocomplete="off" spellcheck="false" required @if (auth()->user()->isEntryOnly() && $input === null) autofocus @endif>
                        <small>Using a USB scanner? Click this field before scanning.</small>
                    </label>
                    <div class="actions">
                        <button class="button primary" type="submit">Check in</button>
                        <button class="button secondary" type="button" data-camera-toggle hidden>Start QR camera</button>
                    </div>
                    <video class="scanner-video" playsinline muted hidden></video>
                    <div data-entry-result class="scanner-result" role="status" aria-live="polite" hidden></div>
                </form>
                <script defer src="{{ asset('assets/jsQR.js') }}"></script>
                <script defer src="{{ asset('assets/scanner.js') }}"></script>
            @endif
        </section>
        @if ($input !== null && !$pass)
            <p class="notice error" role="status">No matching pass is available for this check-in.</p>
        @elseif ($pass)
            <section class="panel">
                <div class="panel-heading">
                    <h2>{{ $pass->attendee_name }}</h2>
                    <span class="status-badge {{ $pass->checked_in_at ? 'published' : '' }}">{{ $pass->checked_in_at ? 'Checked in' : 'Valid pass' }}</span>
                </div>
                <p class="muted">{{ $pass->event->title }}</p>
                @if ($pass->checked_in_at)
                    <p class="muted spaced">{{ $pass->checked_in_at->setTimezone($pass->event->timezone)->format('j M Y · g:i A T') }}</p>
                @else
                    <form method="POST" action="{{ route($prefix.'.check-in.store', $company) }}" class="spaced">
                        @csrf
                        <input type="hidden" name="reference" value="{{ $pass->reference }}">
                        <input type="hidden" name="event" value="{{ $event }}">
                        <button class="button primary" type="submit">Record check-in</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
@endsection
