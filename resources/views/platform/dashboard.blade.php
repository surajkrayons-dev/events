@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-hero page-heading">
        <div class="dashboard-hero-content">
            <span class="eyebrow">Platform workspace</span>
            <h1>Dashboard</h1>
            <p>Manage company access, publish events and track guest entry.</p>
            <div class="actions">
                <a class="button primary" href="{{ route('platform.events.create') }}">Create event <span aria-hidden="true">↗</span></a>
                <a class="button secondary" href="{{ route('platform.companies.index') }}">Manage companies</a>
            </div>
        </div>
    </section>

    <div class="overview-stats dashboard-metrics">
        @include('shared.dashboard-stat', ['label' => 'Companies', 'value' => $companyCount, 'description' => 'On this platform', 'icon' => '▤'])
        @include('shared.dashboard-stat', ['label' => 'Events', 'value' => $eventCount, 'description' => 'Published and draft', 'icon' => '▦'])
        @include('shared.dashboard-stat', ['label' => 'Registrations', 'value' => $registrationCount, 'description' => 'Across all events', 'icon' => '◎'])
        @include('shared.dashboard-stat', ['label' => 'Checked in', 'value' => $checkInCount, 'description' => 'Passes used at entry', 'icon' => '✓'])
    </div>

    <div class="dashboard-grid">
        <section class="panel dashboard-events">
            <div class="panel-heading">
                <h2>Recent events</h2>
                <a class="text-link" href="{{ route('platform.events.index') }}">View all events <span aria-hidden="true">→</span></a>
            </div>
            <div class="event-list spaced">
                @forelse ($events as $event)
                    <article class="event-list-item">
                        <span class="event-monogram" aria-hidden="true">{{ mb_strtoupper(mb_substr($event->title, 0, 1)) }}</span>
                        <div class="event-list-main"><h3>{{ $event->title }}</h3><p>{{ $event->company->name }} · {{ $event->typeLabel() }}</p></div>
                        <span class="status-badge {{ $event->published_at ? 'published' : '' }}">{{ $event->published_at ? 'Published' : 'Draft' }}</span>
                        <a class="button secondary compact" href="{{ route('platform.events.edit', [$event->company, $event]) }}">Manage <span class="sr-only">{{ $event->title }}</span></a>
                    </article>
                @empty
                    <p class="empty muted">New events will appear here. Create a company to start organizing events.</p>
                @endforelse
            </div>
        </section>
        <section class="panel dashboard-shortcuts">
            <h2>Quick actions</h2>
            <a href="{{ route('platform.companies.index') }}#add-company"><span>Add company<small>Create a workspace and Admin</small></span><span aria-hidden="true">↗</span></a>
            <a href="{{ route('platform.events.create') }}"><span>Create an event<small>Set up registration and QR passes</small></span><span aria-hidden="true">↗</span></a>
        </section>
    </div>
@endsection
