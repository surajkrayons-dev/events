@php($selectedEvents = (array) old('events', session()->hasOldInput() ? [] : ($selectedEvents ?? [])))
<fieldset class="permissions">
    <legend>{{ $legend }}</legend>
    @forelse ($assignableEvents as $event)
        <label class="permission-option">
            <input type="checkbox" name="events[]" value="{{ $event->id }}" @checked(in_array($event->id, array_map('intval', $selectedEvents), true))>
            <span><strong>{{ $event->title }}</strong><small>{{ $event->typeLabel() }} · {{ $event->published_at ? 'Published' : 'Draft' }}</small></span>
        </label>
    @empty
        <p class="muted">No events available to assign.</p>
    @endforelse
</fieldset>
