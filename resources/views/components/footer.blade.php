<footer class="mt-24 border-t border-hairline bg-surface">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-12 lg:px-8">
        <div class="md:col-span-5">
            <x-logo :href="route('home')" />
            <p class="mt-4 max-w-sm text-sm text-ink-secondary">
                Sistem booking lapangan olahraga dengan jadwal yang bisa dicek langsung, tarif siang dan malam yang jelas, dan bukti booking digital.
            </p>
        </div>

        <div class="md:col-span-3">
            <p class="eyebrow">Jam operasional</p>
            <dl class="mt-3 space-y-1.5 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-ink-secondary">Setiap hari</dt><dd class="num font-medium">07:00 – 23:00</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-secondary">Tarif siang</dt><dd class="num font-medium">07:00 – 17:59</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-secondary">Tarif malam</dt><dd class="num font-medium">18:00 – 23:00</dd></div>
            </dl>
        </div>

        <div class="md:col-span-4 md:pl-8">
            <p class="eyebrow">Jelajahi</p>
            <ul class="mt-3 grid grid-cols-2 gap-y-2 text-sm">
                <li><a href="{{ route('lapangan.index') }}" class="text-ink-secondary transition hover:text-ink">Semua lapangan</a></li>
                <li><a href="{{ route('booking.track') }}" class="text-ink-secondary transition hover:text-ink">Lacak booking</a></li>
                <li><a href="{{ route('home') }}#cara-booking" class="text-ink-secondary transition hover:text-ink">Cara booking</a></li>
                @auth
                    @if (auth()->user()->isMember())
                        <li><a href="{{ route('member.booking.index') }}" class="text-ink-secondary transition hover:text-ink">Booking saya</a></li>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.dashboard') }}" class="text-ink-secondary transition hover:text-ink">Panel admin</a></li>
                    @endif
                @else
                    <li><a href="{{ route('login') }}" class="text-ink-secondary transition hover:text-ink">Masuk</a></li>
                    <li><a href="{{ route('register') }}" class="text-ink-secondary transition hover:text-ink">Daftar member</a></li>
                @endauth
            </ul>
        </div>
    </div>

    <div class="border-t border-hairline">
        <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-5 text-xs text-ink-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>&copy; {{ date('Y') }} LapangIn</p>
            <p>Proyek Web Programming II &amp; PSBO — Universitas Nusa Mandiri</p>
        </div>
    </div>
</footer>
