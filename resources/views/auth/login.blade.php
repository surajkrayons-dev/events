@extends('layouts.base')

@section('title', $company?->name ?? 'Super Admin sign in')

@section('body')
    <main class="login-shell">
        <section class="login-brand">
            <div class="brand"><span class="brand-mark" aria-hidden="true"></span> Events Workspace</div>
            <div class="login-hero-content">
                <span class="eyebrow">{{ $company ? 'Company workspace' : 'Platform administration' }}</span>
                <h1>{{ $company?->name ?? 'Platform console' }}</h1>
                <p>{{ $company ? 'Event access, registrations and passes for your team.' : 'Manage company access, publish registration forms and issue event passes.' }}</p>
            </div>
        </section>
        <section class="login-form">
            <div>
                <h2>Sign in</h2>
                <p class="muted">{{ $company ? 'Enter your Admin or Staff credentials.' : 'Enter your Super Admin credentials.' }}</p>
            </div>
            @include('shared.messages')
            <form class="form-stack" method="POST" action="{{ $company ? route('company.login.store', $company) : route('login.store') }}">
                @csrf
                <label class="field">
                    <span>Username</span>
                    <input name="username" type="text" value="{{ is_string(old('username')) ? old('username') : '' }}"
                           autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="40" required autofocus>
                </label>
                @include('shared.password')
                <button class="button primary" type="submit">Sign in</button>
            </form>
        </section>
    </main>
@endsection
