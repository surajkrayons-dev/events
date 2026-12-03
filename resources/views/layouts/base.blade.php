<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Events Workspace</title>
    @php($iconCompany = request()->routeIs('company.*', 'registration.*') ? request()->route('company') : null)
    <link rel="icon" href="{{ $iconCompany ? route('company.branding.icon', $iconCompany) : route('platform.branding.icon') }}">
    <link rel="stylesheet" href="{{ asset('assets/events.css') }}">
    <script src="{{ asset('assets/events.js') }}" defer></script>
</head>
<body>
    @yield('body')
</body>
</html>
