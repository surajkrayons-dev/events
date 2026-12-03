@extends('layouts.portal')

@section('title', $company->name)

@section('content')
    <section class="dashboard-hero page-heading">
        <div class="dashboard-hero-content">
            <span class="eyebrow">{{ auth()->user()->role->label() }} workspace</span>
            <h1>{{ $company->name }}</h1>
            <p>Open an event to manage registrations, passes and entry.</p>
            <div class="actions">
                <a class="button primary" href="{{ route('company.check-in.index', $company) }}">Open scanner <span aria-hidden="true">↗</span></a>
                @can('manage-staff')
                    <a class="button secondary" href="{{ route('company.staff.index', $company) }}">Manage staff</a>
                @endcan
            </div>
        </div>
    </section>

    <div class="overview-stats dashboard-metrics">
        @include('shared.dashboard-stat', ['label' => 'Your events', 'value' => $eventCount, 'description' => 'Assigned to your account', 'icon' => '▦'])
        @include('shared.dashboard-stat', ['label' => 'Registrations', 'value' => $registrationCount, 'description' => 'Across assigned events', 'icon' => '◎'])
        @include('shared.dashboard-stat', ['label' => 'Checked in', 'value' => $checkInCount, 'description' => 'Passes used at entry', 'icon' => '✓'])
    </div>

    <section class="panel dashboard-events">
        <div class="panel-heading">
            <h2>{{ $eventCount }} {{ \Illuminate\Support\Str::plural('event', $eventCount) }} available</h2>
            <a class="text-link" href="{{ route('company.events.index', [$company, 'events']) }}">View all events →</a>
        </div>
        @if ($eventCount > 0)
            <form class="event-search spaced" action="{{ route('company.dashboard', $company) }}" method="GET" data-event-search>
                <label for="event-search" class="sr-only">Find an event</label>
                <input id="event-search" name="q" value="{{ $search }}" placeholder="Find an event by name" autocomplete="off" maxlength="100">
                <button class="button secondary compact" type="submit">Search</button>
            </form>
        @endif
        <div class="event-list spaced" data-event-results aria-live="polite">@include('company.event-results')</div>
    </section>
@endsection
