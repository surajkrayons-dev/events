@extends('layouts.portal')

@section('title', 'Manage staff')

@section('content')
    <div class="page-heading">
        <a class="back-link" href="{{ route('company.dashboard', $company) }}">← {{ $company->name }}</a>
        <h1>Manage staff</h1>
        <p class="muted">Staff sign in with their own credentials on the company login page.</p>
    </div>
    <div class="split">
        <section class="panel">
            <div class="panel-heading">
                <h2>Your team</h2>
                <span class="count">{{ $staff->total() }}</span>
            </div>
            @forelse ($staff as $member)
                <div class="list-row">
                    <div>
                        <h3>{{ $member->name }}</h3>
                        <p class="muted">{{ $member->username }}</p>
                        <p class="muted">Events · {{ $member->accessibleEvents()->count() }}</p>
                        @if ($member->isEntryOnly())<span class="status-badge">Entry only</span>@endif
                    </div>
                    <a class="button secondary compact" href="{{ route('company.staff.edit', [$company, $member->id]) }}">Edit permissions<span class="sr-only"> for {{ $member->name }}</span></a>
                </div>
            @empty
                <div class="empty">
                    <h3>No staff yet</h3>
                    <p class="muted">Add a staff account to assign workspace permissions.</p>
                </div>
            @endforelse
            @include('shared.page-links', ['items' => $staff])
        </section>
        <section class="panel">
            <h2>Add staff</h2>
            <form class="form-stack spaced" method="POST" action="{{ route('company.staff.store', $company) }}">
                @csrf
                @include('shared.account-fields', ['nameLabel' => 'Staff name'])
                @include('company.staff-entry-access', ['member' => null])
                @include('shared.event-access-fields', ['assignableEvents' => $assignableEvents, 'legend' => 'Events this Staff member can access'])
                <button class="button primary" type="submit">Create staff account</button>
            </form>
        </section>
    </div>
@endsection
