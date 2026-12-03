@extends('layouts.portal')

@php
    use App\Support\EventCatalog;
    use App\Support\RegistrationFields;

    $value = static function ($key, $fallback = '') {
        $input = old($key, $fallback);
        return is_scalar($input) ? (string) $input : $fallback;
    };
    $visibility = $value('visibility', $event?->published_at ? 'published' : 'draft');
    $timezone = $value('timezone', $event?->timezone ?? 'Asia/Kolkata');
    $scheduled = $event?->starts_at?->setTimezone($event->timezone)->format('Y-m-d\TH:i');
    $savedFields = collect($event?->form_fields ?? [])->map(fn ($field) => [...$field, 'options' => implode("\n", $field['options'])])->all();
    $fieldRows = array_values((array) old('fields', session()->hasOldInput() ? [] : $savedFields));
@endphp
@section('title', $event ? $event->title : 'Create event')

@section('content')
    <div class="page-heading heading-actions">
        <div>
            <a class="back-link" href="{{ route('platform.events.index', $company ? ['company' => $company->slug] : []) }}">← Events</a>
            <h1>{{ $event?->title ?? 'Create event' }}</h1>
            <p class="muted">{{ $company?->name ?? 'Choose a company, select the event type and set up employee registration.' }}</p>
        </div>
        @if ($event)
            <div class="actions">
                <a class="button secondary" href="{{ route('platform.events.preview', [$company, $event]) }}" target="_blank" rel="noopener">Preview form ↗</a>
                <a class="button secondary" href="{{ route('platform.events.show', [$company, $event, 'attendees']) }}">View attendees</a>
            </div>
        @endif
    </div>

    @if (!$event && $companies->isEmpty())
        <section class="panel">
            <h2>Create a company first</h2>
            <p class="muted">Every event belongs to one company workspace.</p>
            <a class="button primary spaced" href="{{ route('platform.companies.index') }}">Open companies</a>
        </section>
    @else
        <form method="POST" action="{{ $event ? route('platform.events.update', [$company, $event]) : route('platform.events.store') }}" class="form-stack" data-event-builder>
            @csrf
            @if ($event)
                @method('PATCH')
                <input type="hidden" name="version" value="{{ $event->version }}">
            @endif
            <div class="editor-grid">
                <div class="stack">
                    <section class="panel">
                        <h2>Event details</h2>
                        <div class="form-stack spaced">
                            @unless ($event)
                                <label class="field"><span>Company</span>
                                    <select name="company_id" aria-label="Company" required>
                                        <option value="">Select company</option>
                                        @foreach ($companies as $entry)
                                            <option value="{{ $entry->id }}" @selected(is_numeric($value('company_id', $selectedCompany)) && (int) $value('company_id', $selectedCompany) === $entry->id)>{{ $entry->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endunless
                            <label class="field"><span>Event title</span><input name="title" maxlength="140" value="{{ $value('title', $event?->title) }}" placeholder="e.g. Annual Leadership Summit" required></label>
                            <div class="field-grid">
                                <label class="field"><span>Event type</span>
                                    <select name="type" aria-label="Event type" data-event-type required>
                                        <option value="">Choose a type</option>
                                        @foreach (EventCatalog::GROUPS as $group => $types)
                                            <optgroup label="{{ $group }}">
                                                @foreach ($types as $type => $label)
                                                    <option value="{{ $type }}" @selected($value('type', $event?->type) === $type)>{{ $label }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="field"><span>Format</span>
                                    <select name="format" aria-label="Format" required>
                                        @foreach (EventCatalog::FORMATS as $key => $label)
                                            <option value="{{ $key }}" @selected($value('format', $event?->format ?? 'in_person') === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </div>
                            <label class="field" data-custom-type @if ($value('type', $event?->type) !== 'other') hidden @endif>
                                <span>Custom event type</span><input name="custom_type" maxlength="80" value="{{ $value('custom_type', $event?->custom_type) }}">
                            </label>
                            <div class="field-grid">
                                <label class="field"><span>Event date and time <small>Optional</small></span><input name="starts_at" type="datetime-local" value="{{ $value('starts_at', $scheduled) }}"></label>
                                <label class="field"><span>Time zone</span>
                                    <select name="timezone" aria-label="Time zone" required>
                                        @foreach (\DateTimeZone::listIdentifiers() as $identifier)
                                            <option value="{{ $identifier }}" @selected($timezone === $identifier)>{{ str_replace('_', ' ', $identifier) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </div>
                            <label class="field"><span>Venue or location <small>Optional</small></span><input name="venue" maxlength="180" value="{{ $value('venue', $event?->venue) }}"></label>
                            <label class="field"><span>Description <small>Optional</small></span><textarea name="description" rows="3" maxlength="2400">{{ $value('description', $event?->description) }}</textarea></label>
                        </div>
                    </section>

                    <section class="panel">
                        <div class="panel-heading"><h2>Registration fields</h2></div>
                        <p class="muted">Choose the questions employees will answer. Full name appears on every form and pass.</p>
                        <div class="fixed-field spaced"><strong>Full name</strong><span class="status-badge">Required</span></div>
                        <div class="builder-fields" data-field-list></div>
                        <div class="actions spaced">
                            <button type="button" class="button secondary" data-add-field>+ Add custom field</button>
                            <button type="button" class="button secondary" data-suggest-fields>Add suggested fields</button>
                        </div>
                        <div class="inline-feedback" data-field-message aria-live="polite"></div>
                        <template data-field-template>
                            <div class="builder-field" data-field-row>
                                <div class="field-grid">
                                    <label class="field"><span>Field label</span><input data-field-label maxlength="100" required></label>
                                    <label class="field"><span>Answer type</span>
                                        <select data-field-type aria-label="Answer type">
                                            @foreach (EventCatalog::fieldTypes() as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                </div>
                                <label class="field" data-field-option-wrap hidden><span>Choices, one per line</span><textarea data-field-options rows="3" maxlength="1800"></textarea></label>
                                <div class="field-actions">
                                    <label class="check-label"><input type="checkbox" value="1" data-field-required> Required</label>
                                    <div class="actions">
                                        <button class="inline-button" type="button" data-field-up aria-label="Move field up">↑</button>
                                        <button class="inline-button" type="button" data-field-down aria-label="Move field down">↓</button>
                                        <button class="inline-button danger" type="button" data-field-remove>Remove</button>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <script type="application/json" data-field-data>{!! json_encode(['fields' => $fieldRows, 'suggestions' => EventCatalog::suggestions(), 'choices' => RegistrationFields::CHOICE_TYPES], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
                        <noscript><p class="notice error">Enable JavaScript to edit registration fields.</p></noscript>
                    </section>
                </div>
                <aside class="stack editor-aside">
                    <section class="panel">
                        <h2>Publishing</h2>
                        <div class="form-stack spaced">
                            <label class="field"><span>Registration status</span>
                                <select name="visibility" aria-label="Registration status">
                                    <option value="draft" @selected($visibility === 'draft')>Draft</option>
                                    <option value="published" @selected($visibility === 'published')>Published</option>
                                </select>
                                <small>Published forms are available to employees through their company link.</small>
                            </label>
                            @unless ($event)
                                <input type="hidden" name="assign_sub_admin" value="0">
                                <label class="check-label"><input type="checkbox" name="assign_sub_admin" value="1" @checked(old('assign_sub_admin', true))>
                                    Give this event to the company Admin
                                </label>
                            @endunless
                            <button type="submit" class="button primary full-width" data-builder-save disabled>{{ $event ? 'Save changes' : 'Create event' }}</button>
                        </div>
                    </section>
                    @if ($event?->published_at)
                        <section class="panel">
                            <h2>Share registration</h2>
                            <div class="spaced">@include('shared.share-link', ['label' => 'Event registration URL', 'url' => route('registration.create', [$company, $event])])</div>
                            <a class="back-link spaced" href="{{ route('registration.create', [$company, $event]) }}" target="_blank" rel="noopener">Open live form ↗</a>
                            <p class="muted spaced">Add this code to the company website for an event registration popup.</p>
                            <label class="field spaced"><span>Website button code</span>
                                <textarea rows="3" readonly onclick="this.select()">{{ '<script src="'.asset('assets/embed.js').'" data-url="'.route('registration.create', [$company, $event]).'" data-label="Register for '.htmlspecialchars($event->title, ENT_QUOTES, 'UTF-8').'"></script>' }}</textarea>
                            </label>
                        </section>
                    @endif
                </aside>
            </div>
        </form>
        @if ($event)
            @include('events.cover-editor', ['coverRoute' => 'platform.events.cover'])
        @endif
    @endif
@endsection
