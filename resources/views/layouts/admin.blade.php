<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title') · Admin {{ config('app.name') }}</title>
</head>
<body class="min-h-screen" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
    {{-- Sidebar desktop --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-hairline bg-surface lg:block">
        <x-admin-sidebar />
    </aside>

    {{-- Sidebar mobile (off-canvas) --}}
    <div x-show="sidebar" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true">
        <div x-show="sidebar" x-transition.opacity class="absolute inset-0 bg-ink/40" @click="sidebar = false"></div>
        <aside x-show="sidebar"
               x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
               x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
               class="absolute inset-y-0 left-0 w-72 bg-surface shadow-lift">
            <x-admin-sidebar />
        </aside>
    </div>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-hairline bg-canvas/85 px-4 backdrop-blur-md sm:px-6 lg:px-8">
            <button type="button" class="-ml-1 rounded-lg p-2 text-ink lg:hidden" @click="sidebar = true" aria-label="Buka navigasi">
                <x-icon name="menu" class="size-5" />
            </button>

            <div class="min-w-0 flex-1">
                <p class="eyebrow !text-[10px]">@yield('eyebrow', 'Panel admin')</p>
                <h1 class="truncate text-[17px] font-bold leading-tight">@yield('title')</h1>
            </div>

            <div class="relative hidden md:block">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" placeholder="Cari kode booking…" class="field-input w-64 py-2 pl-9 text-[13px]">
            </div>

            <button type="button" class="relative rounded-lg p-2 text-ink-secondary transition hover:bg-subtle hover:text-ink" aria-label="Notifikasi">
                <x-icon name="bell" class="size-5" />
                <span class="absolute right-2 top-2 size-2 rounded-full bg-[#D97706] ring-2 ring-canvas"></span>
            </button>
        </header>

        <x-flash-alert />

        <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @yield('content')
        </main>
    </div>
</body>
</html>
