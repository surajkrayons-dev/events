@extends('layouts.registration')

@section('title', 'Register for '.$event->title)

@section('content')
    @php
        $draft = !$preview && old('registration_event') === $event->id && is_numeric(old('version')) && (int) old('version') === $event->version
            ? session()->getOldInput() : [];
        $draftAnswers = is_array($draft['answers'] ?? null) ? $draft['answers'] : [];
    @endphp
    @if ($preview)
        <div class="notice preview" role="status">Form preview. Employees can submit after you publish the event.</div>
    @endif
    <div class="public-grid">
        <aside class="event-intro">
            <div class="public-hero">
                @if ($event->cover_path)
                    <img class="event-hero-image" src="{{ route('registration.cover', [$company, $event]) }}" alt="">
                @endif
                <span class="eyebrow">{{ $event->typeLabel() }} · {{ $event->formatLabel() }}</span>
                <h1>{{ $event->title }}</h1>
            </div>
            <div class="panel event-meta">
                <dl class="details">
                    <div><dt>Organizer</dt><dd>{{ $company->name }}</dd></div>
                    <div><dt>Schedule</dt><dd>{{ $event->schedule() ?? 'Date to be announced' }}</dd></div>
                    @if ($event->venue)<div><dt>Location</dt><dd>{{ $event->venue }}</dd></div>@endif
                </dl>
                @if ($event->description)<p class="preserve-lines muted">{{ $event->description }}</p>@endif
            </div>
        </aside>
        <section class="panel registration-panel">
            <h2>Register for this event</h2>
            <p class="muted">Complete your details to receive your QR entry pass.</p>
            <form class="spaced" method="POST" action="{{ route('registration.store', [$company, $event]) }}">
                @csrf
                <input type="hidden" name="version" value="{{ $event->version }}">
                @unless ($preview)<input type="hidden" name="submission_key" value="{{ is_string($draft['submission_key'] ?? null) ? $draft['submission_key'] : $submissionKey }}">@endunless
                <fieldset class="registration-fields form-stack" @disabled($preview)>
                    <legend class="sr-only">Attendee information</legend>
                    <label class="field"><span>Full name <span class="required-text">*</span></span>
                        <input name="attendee_name" value="{{ is_string($draft['attendee_name'] ?? null) ? $draft['attendee_name'] : '' }}" maxlength="100" autocomplete="name" required>
                    </label>
                    @foreach ($event->form_fields as $index => $field)
                        @include('registration.field', compact('index', 'field'))
                    @endforeach
                    <button class="button primary full-width" type="submit">Complete registration <span aria-hidden="true">→</span></button>
                </fieldset>
            </form>
        </section>
    </div>
@endsection
