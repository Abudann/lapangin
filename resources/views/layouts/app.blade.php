<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-white">Lewati ke konten</a>

    <x-navbar />
    <x-flash-alert />

    <main id="konten" class="flex-1">
        @yield('content')
    </main>

    <x-footer />
    @stack('scripts')
</body>
</html>
