@php
    $user = auth()->user();
    $badgeCount = $pendingPaymentsCount ?? 0;
    $refundBadgeCount = $pendingRefundsCount ?? 0;

    $groups = [
        'Utama' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard'],
            ['label' => 'Verifikasi bayar', 'icon' => 'clipboard-check', 'route' => 'admin.pembayaran.index', 'pattern' => 'admin.pembayaran.*', 'badge' => $badgeCount > 0 ? $badgeCount : null],
            ['label' => 'Permintaan refund', 'icon' => 'rotate-ccw', 'route' => 'admin.refund.index', 'pattern' => 'admin.refund.*', 'badge' => $refundBadgeCount > 0 ? $refundBadgeCount : null],
            ['label' => 'Data booking', 'icon' => 'calendar', 'route' => 'admin.booking.index', 'pattern' => 'admin.booking.*'],
            ['label' => 'Ulasan lapangan', 'icon' => 'message-square', 'route' => 'admin.ulasan.index', 'pattern' => 'admin.ulasan.*'],
        ],
        'Data master' => [
            ['label' => 'Kategori', 'icon' => 'tag', 'route' => 'admin.kategori.index', 'pattern' => 'admin.kategori.*'],
            ['label' => 'Lapangan', 'icon' => 'court', 'route' => 'admin.lapangan.index', 'pattern' => 'admin.lapangan.*'],
            ['label' => 'Metode bayar', 'icon' => 'wallet', 'route' => 'admin.metode-pembayaran.index', 'pattern' => 'admin.metode-pembayaran.*'],
            ['label' => 'Promo', 'icon' => 'percent', 'route' => 'admin.promo.index', 'pattern' => 'admin.promo.*'],
            ['label' => 'Pengguna', 'icon' => 'users', 'route' => 'admin.users.index', 'pattern' => 'admin.users.*'],
        ],
        'Laporan & Akun' => [
            ['label' => 'Rekap transaksi', 'icon' => 'file-text', 'route' => 'admin.laporan.index', 'pattern' => 'admin.laporan.*'],
            ['label' => 'Profil saya', 'icon' => 'shield', 'route' => 'profile.edit', 'pattern' => 'profile.*'],
        ],
    ];
@endphp

<div class="flex h-full flex-col">
    <div class="flex h-16 shrink-0 items-center gap-2 border-b border-hairline px-5">
        <x-logo :href="route('admin.dashboard')" />
        <span class="rounded bg-subtle px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-label text-ink-secondary">Admin</span>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Navigasi admin">
        @foreach ($groups as $title => $items)
            <div>
                <p class="eyebrow px-3 !text-[10px] !text-ink-muted">{{ $title }}</p>
                <ul class="mt-2 space-y-0.5">
                    @foreach ($items as $item)
                        @php $active = $item['pattern'] && request()->routeIs($item['pattern']); @endphp
                        <li>
                            <a href="{{ $item['route'] ? route($item['route']) : '#' }}"
                               @if (! $item['route']) title="Dibangun pada Fase 3" @endif
                               @class([
                                   'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150',
                                   'bg-court-tint text-court' => $active,
                                   'text-ink-secondary hover:bg-subtle hover:text-ink' => ! $active,
                               ])
                               @if ($active) aria-current="page" @endif>
                                <x-icon :name="$item['icon']" @class(['size-[18px]', 'text-court' => $active, 'text-ink-muted group-hover:text-ink-secondary' => ! $active]) />
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <span class="num rounded-md bg-[#FEF3C7] px-1.5 py-0.5 text-[11px] font-semibold text-[#B45309]">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-hairline p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
            @if ($user?->avatarUrl())
                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->nama }}" class="size-9 rounded-full border border-hairline object-cover">
            @else
                <span class="grid size-9 place-items-center rounded-full bg-ink font-display text-xs font-bold text-white">
                    {{ $user?->initials() ?? 'AD' }}
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <a href="{{ route('profile.edit') }}" class="block truncate text-sm font-semibold text-ink hover:text-court">
                    {{ $user?->nama ?? 'Admin Arena' }}
                </a>
                <p class="truncate text-xs text-ink-muted">{{ $user?->email ?? 'admin@lapangin.test' }}</p>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-md p-1.5 text-ink-muted transition hover:bg-subtle hover:text-[#B91C1C]" title="Keluar" aria-label="Keluar">
                    <x-icon name="log-out" class="size-4" />
                </button>
            </form>
        </div>
    </div>
</div>
