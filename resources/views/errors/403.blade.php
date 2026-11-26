@extends('layouts.app')

@section('title', '403 · Akses Ditolak')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="panel p-8 text-center sm:p-10">
            <p class="eyebrow text-court">Kode HTTP 403</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Akses ke halaman ini ditolak
            </h1>
            <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-ink-secondary">
                {{ ($exception ?? null)?->getMessage() ?: 'Akun kamu tidak memiliki hak akses untuk membuka halaman atau tindakan ini.' }}
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn-primary">Kembali ke Panel Admin</a>
                    @else
                        <a href="{{ route('member.booking.index') }}" class="btn-primary">Lihat Booking Saya</a>
                    @endif
                @endauth
                <a href="{{ route('home') }}" class="btn-ghost">Ke Beranda</a>
            </div>
        </div>
    </section>
@endsection
