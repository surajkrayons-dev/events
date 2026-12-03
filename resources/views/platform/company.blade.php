@extends('layouts.portal')

@section('title', $company->name)

@section('content')
    <div class="page-heading heading-actions">
        <div><a class="back-link" href="{{ route('platform.companies.index') }}">← Companies</a><h1>{{ $company->name }}</h1></div>
        <div class="actions">
            <a class="button secondary" href="{{ route('platform.events.index', ['company' => $company->slug]) }}">View events</a>
            <a class="button primary" href="{{ route('platform.events.create', ['company' => $company->id]) }}">Create event</a>
        </div>
    </div>
    <div class="overview-stats">
        <article class="stat-card"><span>Company events</span><strong>{{ $company->events->count() }}</strong><small>{{ $company->admin?->accessibleEvents()->count() ?? 0 }} assigned to Admin</small></article>
        <article class="stat-card"><span>Staff accounts</span><strong>{{ $staff->total() }}</strong><small>Managed by the Admin</small></article>
    </div>
    <div class="split">
        <div class="stack">
            <section class="panel">
                <h2>Company sign-in</h2>
                <dl class="details">
                    <div><dt>Admin</dt><dd>{{ $company->admin?->name ?? 'Unassigned' }}</dd></div>
                    <div><dt>Username</dt><dd>{{ $company->admin?->username ?? 'Unassigned' }}</dd></div>
                </dl>
                @include('shared.share-link', ['label' => 'Admin and Staff login URL', 'url' => route('company.login', $company)])
                <a class="button secondary compact spaced" href="{{ route('company.login', $company) }}" target="_blank" rel="noopener">Open sign-in page</a>
            </section>
            <section class="panel">
                <h2>Employee registration</h2>
                <p class="muted">Share this link on the company website to list its published forms.</p>
                <div class="spaced">
                    @include('shared.share-link', ['label' => 'Company registration URL', 'url' => route('registration.index', $company)])
                </div>
                <p class="muted spaced">Add this code to the company website. It creates a Register button that opens the company forms in a popup.</p>
                <label class="field spaced"><span>Website button code</span>
                    <textarea rows="3" readonly onclick="this.select()">{{ '<script src="'.asset('assets/embed.js').'" data-url="'.route('registration.index', $company).'" data-label="Register for events"></script>' }}</textarea>
                </label>
            </section>
            <section class="panel">
                <div class="panel-heading"><h2>Company events</h2><span class="count">{{ $company->events->count() }}</span></div>
                @forelse ($company->events->take(6) as $event)
                    <div class="list-row">
                        <div><h3>{{ $event->title }}</h3><p class="muted">{{ $event->typeLabel() }} · {{ $event->published_at ? 'Published' : 'Draft' }}</p></div>
                        <a class="button secondary compact" href="{{ route('platform.events.edit', [$company, $event]) }}">Manage</a>
                    </div>
                @empty
                    <p class="empty muted">Create an event to give this company a registration form.</p>
                @endforelse
            </section>
            <section class="panel">
                <div class="panel-heading">
                    <h2>Staff accounts</h2>
                    <span class="count">{{ $staff->total() }}</span>
                </div>
                @forelse ($staff as $member)
                    <div class="list-row">
                        <div>
                            <h3>{{ $member->name }}</h3>
                            <p class="muted">{{ $member->username }}</p>
                        </div>
                        <span class="muted">{{ $member->accessibleEvents()->count() }} events</span>
                    </div>
                @empty
                    <p class="empty muted">The Admin can add staff from the company workspace.</p>
                @endforelse
                @include('shared.page-links', ['items' => $staff])
            </section>
        </div>
        @if ($company->admin)
            <div class="stack">
                <section class="panel">
                    <h2>Admin event access</h2>
                    <p class="muted">Select the specific events this Admin can see and assign to Staff.</p>
                    <form class="form-stack spaced" method="POST" action="{{ route('platform.companies.events.update', $company) }}">
                        @csrf
                        @method('PATCH')
                        @include('shared.event-access-fields', [
                            'assignableEvents' => $company->events,
                            'selectedEvents' => $company->admin->events()->pluck('events.id')->all(),
                            'legend' => 'Assigned events',
                        ])
                        <button class="button primary" type="submit">Save event access</button>
                    </form>
                </section>

            </div>
        @endif
    </div>
@endsection
