@forelse ($events as $event)
    <article class="event-list-item">
        @if ($event->cover_path)
            <img class="event-thumb" src="{{ route('registration.cover', [$company, $event]) }}" alt="" loading="lazy">
        @else
            <span class="event-monogram" aria-hidden="true">{{ mb_strtoupper(mb_substr($event->typeLabel(), 0, 1)) }}</span>
        @endif
        <div class="event-list-main">
            <h3>{{ $event->title }}</h3>
            <p>{{ $event->typeLabel() }} · {{ $event->schedule() ?? 'Date to be announced' }}</p>
        </div>
        <span class="status-badge {{ $event->published_at ? 'published' : '' }}">{{ $event->published_at ? 'Published' : 'Draft' }}</span>
        <a class="button secondary compact" href="{{ route('company.events.show', [$company, $event, 'events']) }}">Open<span class="sr-only"> {{ $event->title }}</span></a>
    </article>
@empty
    <div class="empty">
        <h3>{{ $eventCount ? 'No matching events' : 'No events assigned yet' }}</h3>
        <p class="muted">{{ $eventCount ? 'Try another event name.' : 'Assigned events will appear here.' }}</p>
    </div>
@endforelse
