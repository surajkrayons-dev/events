@extends('layouts.base')

@section('body')
    <header class="public-header">
        <div class="public-header-inner">
            <a class="brand" href="{{ route('registration.index', $company) }}"><span class="brand-mark" aria-hidden="true"></span>{{ $company->name }}</a>
            <a class="public-nav" href="{{ route('registration.index', $company) }}">All events</a>
        </div>
    </header>
    <main class="public-container">
        @include('shared.messages')
        @yield('content')
    </main>
@endsection
