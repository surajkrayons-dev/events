@extends('layouts.portal')

@section('title', $event->title)

@section('content')
    <div class="page-heading heading-actions">
        <div>
            <a class="back-link" href="{{ $platform ? route('platform.events.index', ['company' => $company->slug]) : route('company.events.index', [$company, $section]) }}">← Event directory</a>
            <h1>{{ $event->title }}</h1>
            <p class="muted">{{ $company->name }} · {{ $event->typeLabel() }} · {{ $event->formatLabel() }}</p>
        </div>
        <div class="actions">
            @if ($platform)
                <a class="button secondary" href="{{ route('platform.events.edit', [$company, $event]) }}">Edit event</a>
            @endif
            <a class="button primary" href="{{ route(($platform ? 'platform' : 'company').'.check-in.index', [$company, 'event' => $event->slug]) }}">Scan entry</a>
        </div>
    </div>

    <nav aria-label="Event sections" class="event-tabs">
        @foreach ([\App\Enums\Permission::Events, \App\Enums\Permission::Attendees, \App\Enums\Permission::Passes] as $permission)
                <a href="{{ route(($platform ? 'platform' : 'company').'.events.show', [$company, $event, $permission->value]) }}"
                   @if ($section === $permission->value) aria-current="page" @endif>{{ $permission === \App\Enums\Permission::Events ? 'Details' : $permission->label() }}</a>
        @endforeach
    </nav>

    @if ($section === 'events')
        <img class="event-cover-banner" data-current-cover @if ($event->cover_path) src="{{ route('registration.cover', [$company, $event]) }}" @else hidden @endif alt="" loading="lazy">
        <div class="split">
            <section class="panel">
                <div class="panel-heading"><h2>Event information</h2><span class="status-badge {{ $event->published_at ? 'published' : '' }}">{{ $event->published_at ? 'Published' : 'Draft' }}</span></div>
                <dl class="details">
                    <div><dt>Schedule</dt><dd>{{ $event->schedule() ?? 'Date to be announced' }}</dd></div>
                    <div><dt>Location</dt><dd>{{ $event->venue ?? 'To be announced' }}</dd></div>
                </dl>
                @if ($event->description)<p class="preserve-lines">{{ $event->description }}</p>@endif
            </section>
            <section class="panel">
                <h2>Employee registration</h2>
                @if ($event->published_at)
                    <div class="spaced">@include('shared.share-link', ['label' => 'Event registration URL', 'url' => route('registration.create', [$company, $event])])</div>
                    <a class="button secondary compact spaced" href="{{ route('registration.create', [$company, $event]) }}" target="_blank" rel="noopener">Open form ↗</a>
                @else
                    <p class="muted">The registration form is currently a draft.</p>
                @endif
            </section>
        </div>
        @can('manage-staff')
            @include('events.cover-editor', ['coverRoute' => 'company.events.cover'])
        @endcan
    @else
        <section class="panel data-panel">
            <div class="panel-heading"><h2>{{ $section === 'passes' ? 'Issued passes' : 'Registration responses' }}</h2><span class="count">{{ $registrations->total() }}</span></div>
            @if ($registrations->isNotEmpty())
                <div class="table-scroll">
                    <table class="data-table">
                        <thead><tr><th scope="col">Attendee</th><th scope="col">Registered</th>
                            <th scope="col">{{ $section === 'attendees' ? 'Responses' : 'Pass status' }}</th>
                            @if ($section === 'passes')<th scope="col"><span class="sr-only">Actions</span></th>@endif
                        </tr></thead>
                        <tbody>
                        @foreach ($registrations as $record)
                            <tr>
                                <td><strong>{{ $record->attendee_name }}</strong></td>
                                <td>{{ $record->created_at->setTimezone($event->timezone)->format('j M Y · g:i A') }}</td>
                                @if ($section === 'attendees')
                                    <td>
                                        @if ($record->answers)
                                            <details class="response-details">
                                                <summary>View responses</summary>
                                                <dl>@foreach ($record->answers as $answer)
                                                    <dt>{{ $answer['label'] }}</dt>
                                                    <dd class="preserve-lines">{{ is_array($answer['value']) ? implode(', ', $answer['value']) : $answer['value'] }}</dd>
                                                @endforeach</dl>
                                            </details>
                                        @else
                                            <span class="muted">Full name only</span>
                                        @endif
                                    </td>
                                @else
                                    <td><span class="status-badge {{ $record->checked_in_at ? 'published' : '' }}">{{ $record->checked_in_at ? 'Checked in' : 'Issued' }}</span></td>
                                    <td><a class="button secondary compact" href="{{ route('registration.pass', [$company, $event, $record->reference]) }}" target="_blank" rel="noopener">Open pass ↗</a></td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="empty muted">Completed employee registrations will appear here.</p>
            @endif
            @include('shared.page-links', ['items' => $registrations])
        </section>
    @endif
@endsection
