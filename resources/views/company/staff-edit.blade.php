@extends('layouts.portal')

@section('title', 'Edit staff permissions')

@section('content')
    <div class="page-heading">
        <a class="back-link" href="{{ route('company.staff.index', $company) }}">← Manage staff</a>
        <h1>{{ $member->name }}</h1>
        <p class="muted">{{ $member->username }}</p>
    </div>
    <section class="panel narrow">
        <h2>Edit permissions</h2>
        <form class="form-stack spaced" method="POST" action="{{ route('company.staff.update', [$company, $member->id]) }}">
            @csrf
            @method('PATCH')

            @include('company.staff-entry-access')
            @include('shared.event-access-fields', [
                'assignableEvents' => $assignableEvents,
                'selectedEvents' => $member->events()->pluck('events.id')->all(),
                'legend' => 'Events this Staff member can access',
            ])
            <button class="button primary" type="submit">Save event access</button>
        </form>
    </section>
@endsection
