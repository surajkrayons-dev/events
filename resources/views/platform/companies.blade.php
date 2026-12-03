@extends('layouts.portal')

@section('title', 'Companies')

@section('content')
    <div class="workspace-hero page-heading heading-actions">
        <div><span class="eyebrow">Platform administration</span><h1>Companies</h1><p>Manage workspaces, access and employee registration.</p></div>
        <a class="button light" href="{{ route('platform.events.create') }}">Create event <span aria-hidden="true">↗</span></a>
    </div>
    <div class="split">
        <section class="panel">
            <div class="panel-heading">
                <h2>Company directory</h2>
                <span class="count">{{ $companies->total() }}</span>
            </div>
            @forelse ($companies as $entry)
                <div class="list-row">
                    <div>
                        <h3>{{ $entry->name }}</h3>
                        <p class="muted">{{ $entry->admin?->username ?? 'No Admin' }} · {{ $entry->staff_count }} staff</p>
                    </div>
                    <a class="button secondary compact" href="{{ route('platform.companies.show', $entry) }}">Manage<span class="sr-only"> {{ $entry->name }}</span></a>
                </div>
            @empty
                <div class="empty">
                    <h3>No companies yet</h3>
                    <p class="muted">Create a company to generate its sign-in link.</p>
                </div>
            @endforelse
            @include('shared.page-links', ['items' => $companies])
        </section>
        <section class="panel" id="add-company">
            <h2>Add company</h2>
            <form class="form-stack spaced" method="POST" action="{{ route('platform.companies.store') }}">
                @csrf
                <label class="field">
                    <span>Company name</span>
                    <input name="company_name" type="text" maxlength="120"
                           value="{{ is_string(old('company_name')) ? old('company_name') : '' }}" required>
                </label>
                @include('shared.account-fields', ['nameLabel' => 'Admin name'])
                <button class="button primary" type="submit">Create company</button>
            </form>
        </section>
    </div>
@endsection
