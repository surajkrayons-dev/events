@extends('layouts.portal')

@section('title', 'Branding')

@section('content')
    @php($routePrefix = $company ? 'company.branding.' : 'platform.branding.')
    @php($routeParameters = $company ? [$company] : [])

    <div class="page-heading">
        <div>
            <h1>Branding</h1>
            <p class="muted">{{ $company ? $company->name : 'Platform' }}</p>
        </div>
    </div>

    <section class="panel favicon-settings" aria-labelledby="favicon-heading" data-favicon-default="{{ asset('favicon.ico') }}">
        <h2 id="favicon-heading">Browser tab icon</h2>
        <p class="muted">{{ $company ? 'Shown on your company sign-in, workspace, and registration pages.' : 'Shown on the Super Admin sign-in and platform pages.' }}</p>
        <div class="favicon-preview">
            <img src="{{ route($routePrefix.'icon', $routeParameters) }}" width="32" height="32" alt="" data-favicon-preview>
            <span data-favicon-label>{{ $hasCustomIcon ? 'Custom icon' : 'Default icon' }}</span>
        </div>

        <form id="favicon-save" class="form-stack spaced" data-favicon-form method="POST" enctype="multipart/form-data" action="{{ route($routePrefix.'update', $routeParameters) }}">
            @csrf
            <label class="field">
                <span>Upload icon</span>
                <input type="file" name="favicon" accept=".ico,image/png,image/jpeg,image/webp" aria-describedby="favicon-guide" required>
                <small id="favicon-guide"><strong>32 × 32 px recommended.</strong> Use a 32 × 32 ICO or a square PNG, JPEG, or WebP up to 1024 px and 512 KB.</small>
            </label>
        </form>
        <form id="favicon-reset" data-favicon-form method="POST" action="{{ route($routePrefix.'destroy', $routeParameters) }}">
            @csrf
            @method('DELETE')
        </form>
        <div class="actions spaced">
            <button class="button primary" type="submit" form="favicon-save">Save icon</button>
            <button class="button secondary" type="submit" form="favicon-reset" @unless ($hasCustomIcon) hidden @endunless>Use default icon</button>
        </div>
        <p class="muted spaced" data-favicon-status role="status" hidden></p>
    </section>
@endsection
