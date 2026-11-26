<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title') · {{ config('app.name') }}</title>
</head>
<body class="min-h-screen bg-surface">
    <div class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
        {{-- Panel kiri: identitas & fakta singkat (disembunyikan di mobile) --}}
        <aside class="relative hidden overflow-hidden bg-ink text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="pointer-events-none absolute inset-0 opacity-90">
                <x-court-art kategori="futsal" tone="ghost" class="scale-[1.35]" />
            </div>

            <x-logo :href="route('home')" light class="relative" />

            <div class="relative max-w-md">
                <p class="font-display text-[34px] font-bold leading-[1.15] tracking-tight">
                    Satu akun untuk semua lapangan di arena.
                </p>
                <dl class="mt-10 space-y-5 border-t border-white/10 pt-8 text-sm">
                    <div class="grid grid-cols-[96px_1fr] gap-4">
                        <dt class="font-mono text-xs uppercase tracking-label text-court-ring">60 menit</dt>
                        <dd class="text-white/70">Slot yang kamu pilih ditahan selama satu jam sambil menunggu pembayaran.</dd>
                    </div>
                    <div class="grid grid-cols-[96px_1fr] gap-4">
                        <dt class="font-mono text-xs uppercase tracking-label text-court-ring">DP 50%</dt>
                        <dd class="text-white/70">Bayar setengah dulu, lunasi di kasir saat datang ke lapangan.</dd>
                    </div>
                    <div class="grid grid-cols-[96px_1fr] gap-4">
                        <dt class="font-mono text-xs uppercase tracking-label text-court-ring">PDF</dt>
                        <dd class="text-white/70">Bukti booking resmi bisa diunduh setelah admin memverifikasi pembayaran.</dd>
                    </div>
                </dl>
            </div>

            <p class="relative text-xs text-white/40">&copy; {{ date('Y') }} LapangIn</p>
        </aside>

        {{-- Panel kanan: formulir --}}
        <main class="flex flex-col">
            <div class="flex h-16 items-center justify-between px-6 sm:px-10">
                <x-logo :href="route('home')" class="lg:invisible" />
                <a href="{{ route('home') }}" class="btn-link !text-ink-secondary hover:!text-ink">
                    <x-icon name="arrow-left" class="size-4" /> Kembali ke beranda
                </a>
            </div>

            <x-flash-alert />

            <div class="flex flex-1 items-center justify-center px-6 py-10 sm:px-10">
                <div class="w-full max-w-[380px]">
                    @yield('content')
                </div>
            </div>
        </main>
    </div>
</body>
</html>
