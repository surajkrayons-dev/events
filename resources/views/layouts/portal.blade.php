@extends('layouts.base')

@section('body')
    @php
        $user = auth()->user();
        $tenant = $user->company_id !== null;
        $entryOnly = $user->isEntryOnly();
        $home = $tenant ? route($entryOnly ? 'company.check-in.index' : 'company.dashboard', $company) : route('platform.dashboard');
        $roleLabel = $entryOnly ? 'Entry only' : $user->role->label();
        $section = request()->route('section');
    @endphp
    <div class="workspace-shell">
        <aside class="workspace-sidebar">
            <a class="brand" href="{{ $home }}"><span class="brand-mark" aria-hidden="true"></span> Events Workspace</a>
            <div class="workspace-scope">
                <span class="scope-avatar" aria-hidden="true">{{ $tenant ? mb_substr($company->name, 0, 1) : 'P' }}</span>
                <div><strong>{{ $tenant ? $company->name : 'Platform' }}</strong><small>{{ $roleLabel }}</small></div>
            </div>
            <nav class="workspace-nav" aria-label="Workspace navigation">
                @if ($tenant)
                    @unless ($entryOnly)
                        <a href="{{ $home }}" @if (request()->routeIs('company.dashboard')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">◈</span>Overview</a>
                        <a href="{{ route('company.events.index', [$company, 'events']) }}" @if ($section) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">▦</span>Events</a>
                    @endunless
                    <a href="{{ route('company.check-in.index', $company) }}" @if (request()->routeIs('company.check-in.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">✓</span>Check-in</a>
                    @can('manage-staff')
                        <a href="{{ route('company.staff.index', $company) }}" @if (request()->routeIs('company.staff.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">◎</span>Staff</a>
                        <a href="{{ route('company.branding.edit', $company) }}" @if (request()->routeIs('company.branding.edit')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">◇</span>Branding</a>
                    @endcan
                @else
                    <a href="{{ $home }}" @if (request()->routeIs('platform.dashboard')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">◈</span>Dashboard</a>
                    <a href="{{ route('platform.companies.index') }}" @if (request()->routeIs('platform.companies.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">▤</span>Companies</a>
                    <a href="{{ route('platform.events.index') }}" @if (request()->routeIs('platform.events.*', 'platform.check-in.*') && !request()->routeIs('platform.events.create')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">▦</span>Events</a>
                    <a href="{{ route('platform.events.create') }}" @if (request()->routeIs('platform.events.create')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">+</span>Create event</a>
                    <a href="{{ route('platform.branding.edit') }}" @if (request()->routeIs('platform.branding.edit')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">◇</span>Branding</a>
                @endif
            </nav>
            <div class="sidebar-account">
                <span class="scope-avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                <div><strong>{{ $user->name }}</strong><small>{{ $roleLabel }}</small></div>
            </div>
        </aside>
        <div class="workspace-main">
            <header class="workspace-top">
                <span class="top-scope">{{ $tenant ? $company->name : 'Platform administration' }}</span>
                <div class="account">
                    <div class="account-info"><strong>{{ $user->name }}</strong><span>{{ $roleLabel }}</span></div>
                    <form method="POST" action="{{ $tenant ? route('company.logout', $company) : route('platform.logout') }}">
                        @csrf
                        <button class="button secondary compact" type="submit">Sign out</button>
                    </form>
                </div>
            </header>
            <main class="container" id="workspace-content">
                @include('shared.messages')
                @yield('content')
            </main>
        </div>
    </div>
@endsection
