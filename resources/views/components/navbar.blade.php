@php
    $links = [
        ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Lapangan', 'href' => route('lapangan.index'), 'active' => request()->routeIs('lapangan.*')],
        ['label' => 'Lacak booking', 'href' => route('booking.track'), 'active' => request()->routeIs('booking.track')],
        ['label' => 'Cara booking', 'href' => route('home') . '#cara-booking', 'active' => false],
    ];
    $user = auth()->user();
@endphp

<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-hairline bg-canvas/85 backdrop-blur-md supports-[backdrop-filter]:bg-canvas/75">
    <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
        <x-logo :href="route('home')" />

        <div class="hidden items-center gap-8 md:flex">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" class="nav-link" @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
            @endforeach
        </div>

        <div class="hidden items-center gap-2 md:flex">
            @auth
                <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">
                    <button type="button" @click="menu = !menu" :aria-expanded="menu"
                            class="flex items-center gap-2.5 rounded-lg border border-hairline bg-surface px-2.5 py-1.5 text-sm font-medium text-ink transition hover:border-ink-muted/40">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->nama }}" class="size-7 rounded-full object-cover">
                        @else
                            <span class="grid size-7 place-items-center rounded-full bg-ink font-display text-[11px] font-bold text-white">
                                {{ $user->initials() }}
                            </span>
                        @endif
                        <span class="max-w-[140px] truncate">{{ $user->nama }}</span>
                        <x-icon name="chevron-down" class="size-4 text-ink-muted" />
                    </button>

                    <div x-show="menu" x-cloak x-transition.opacity.duration.150ms
                         class="panel absolute right-0 mt-2 w-56 overflow-hidden p-1.5 shadow-lift">
                        <div class="border-b border-hairline px-3 py-2">
                            <p class="truncate text-xs font-semibold text-ink">{{ $user->nama }}</p>
                            <p class="truncate text-[11px] text-ink-muted">{{ $user->email }}</p>
                        </div>

                        <div class="py-1">
                            @if ($user->isMember())
                                <a href="{{ route('member.booking.index') }}"
                                   class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-court transition hover:bg-court-tint">
                                    <x-icon name="calendar" class="size-4" />
                                    Booking saya
                                </a>
                            @endif

                            <a href="{{ route('profile.edit') }}"
                               class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-ink-secondary transition hover:bg-subtle hover:text-ink">
                                <x-icon name="users" class="size-4 text-ink-muted" />
                                Profil &amp; Password
                            </a>

                            @if ($user->isAdmin())
                                <a href="{{ route('admin.dashboard') }}"
                                   class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-court transition hover:bg-court-tint">
                                    <x-icon name="dashboard" class="size-4" />
                                    Panel Admin
                                </a>
                            @endif
                        </div>

                        <div class="border-t border-hairline pt-1">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-[#B91C1C] transition hover:bg-[#FEF2F2]">
                                    <x-icon name="log-out" class="size-4" />
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn px-3 text-ink-secondary hover:text-ink">Masuk</a>
                <a href="{{ route('register') }}" class="btn-dark px-4 py-2">Daftar</a>
            @endauth
        </div>

        <button type="button" class="-mr-2 rounded-lg p-2 text-ink md:hidden" @click="open = !open" :aria-expanded="open" aria-label="Buka menu">
            <x-icon name="menu" class="size-5" x-show="!open" />
            <x-icon name="x" class="size-5" x-show="open" x-cloak />
        </button>
    </nav>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="border-t border-hairline bg-canvas md:hidden">
        <div class="mx-auto max-w-7xl space-y-1 px-4 py-3 sm:px-6">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" @click="open = false"
                   @class(['block rounded-lg px-3 py-2.5 text-sm font-medium', 'bg-subtle text-ink' => $link['active'], 'text-ink-secondary' => ! $link['active']])>
                    {{ $link['label'] }}
                </a>
            @endforeach

            @auth
                <div class="mt-2 space-y-1 border-t border-hairline pt-2">
                    <div class="flex items-center gap-3 px-3 py-2">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->nama }}" class="size-8 rounded-full object-cover">
                        @else
                            <span class="grid size-8 place-items-center rounded-full bg-ink font-display text-xs font-bold text-white">
                                {{ $user->initials() }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ $user->nama }}</p>
                            <p class="truncate text-xs text-ink-muted">{{ $user->email }}</p>
                        </div>
                    </div>

                    @if ($user->isMember())
                        <a href="{{ route('member.booking.index') }}" @click="open = false"
                           class="block rounded-lg px-3 py-2 text-sm font-medium text-court hover:bg-court-tint">
                            Booking saya
                        </a>
                    @endif

                    <a href="{{ route('profile.edit') }}" @click="open = false"
                       class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-secondary hover:bg-subtle hover:text-ink">
                        Profil &amp; Password
                    </a>

                    @if ($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" @click="open = false"
                           class="block rounded-lg px-3 py-2 text-sm font-medium text-court hover:bg-court-tint">
                            Panel Admin
                        </a>
                    @endif

                    <form action="{{ route('logout') }}" method="POST" class="pt-1">
                        @csrf
                        <button type="submit" class="btn-ghost w-full justify-center text-[#B91C1C]">Keluar</button>
                    </form>
                </div>
            @else
                <div class="grid grid-cols-2 gap-2 pt-2">
                    <a href="{{ route('login') }}" class="btn-ghost">Masuk</a>
                    <a href="{{ route('register') }}" class="btn-dark">Daftar</a>
                </div>
            @endauth
        </div>
    </div>
</header>
