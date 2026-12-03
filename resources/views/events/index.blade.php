@extends('layouts.portal')

@php
    $platform = request()->routeIs('platform.*');
    $heading = \App\Enums\Permission::from($section)->label();
@endphp
@section('title', $heading)

@section('content')
    <div class="page-heading heading-actions">
        <div>
            @if (isset($filterCompany))
                <a class="back-link" href="{{ route('platform.events.index') }}">← All companies</a>
            @endif
            <h1>{{ $heading }}</h1>
            <p class="muted">{{ isset($filterCompany) ? $filterCompany->name : match ($section) {
                'attendees' => 'Open an event to review its registration responses.',
                'passes' => 'Open an event to view issued passes.',
                default => 'Browse events and their registration forms.',
            } }}</p>
        </div>
        @if ($platform)
            <a class="button primary" href="{{ route('platform.events.create', isset($filterCompany) ? ['company' => $filterCompany->id] : []) }}">+ Create event</a>
        @endif
    </div>
    <section class="panel data-panel">
        <div class="panel-heading">
            <h2>Event directory</h2>
            <span class="count">{{ $events->total() }} {{ Str::plural('event', $events->total()) }}</span>
        </div>
        @if ($events->isNotEmpty())
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th scope="col">Event</th><th scope="col">Schedule</th><th scope="col">Registration</th>
                        @if ($platform || $section !== 'events')<th scope="col">{{ $section === 'passes' ? 'Passes' : 'Attendees' }}</th>@endif
                        <th scope="col"><span class="sr-only">Action</span></th></tr></thead>
                    <tbody>
                    @foreach ($events as $entry)
                        <tr>
                            <td><strong>{{ $entry->title }}</strong><small>{{ $entry->typeLabel() }}@if ($platform) · {{ $entry->company->name }}@endif</small></td>
                            <td>{{ $entry->schedule() ?? 'Date to be announced' }}</td>
                            <td><span class="status-badge {{ $entry->published_at ? 'published' : '' }}">{{ $entry->published_at ? 'Published' : 'Draft' }}</span></td>
                            @if ($platform || $section !== 'events')<td>{{ $entry->registrations_count }}</td>@endif
                            <td>
                                <a class="button secondary compact" href="{{ $platform ? route('platform.events.edit', [$entry->company, $entry]) : route('company.events.show', [$company, $entry, $section]) }}">{{ $platform ? 'Manage' : 'Open' }}<span class="sr-only"> {{ $entry->title }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty">
                <h3>No events yet</h3>
                <p class="muted">{{ $platform ? 'Create an event to set up a company’s registration form.' : 'Company events will appear here when your Super Admin creates them.' }}</p>
            </div>
        @endif
        @include('shared.page-links', ['items' => $events])
    </section>
@endsection
