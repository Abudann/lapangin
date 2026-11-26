@extends('layouts.app')

@section('title', '404 · Halaman Tidak Ditemukan')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="panel p-8 text-center sm:p-10">
            <p class="eyebrow text-court">Kode HTTP 404</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Halaman tidak ditemukan
            </h1>
            <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-ink-secondary">
                Tautan yang kamu buka mungkin sudah dipindahkan, salah ketik, atau data lapangan tersebut tidak tersedia.
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('home') }}" class="btn-primary">Kembali ke Beranda</a>
                <a href="{{ route('lapangan.index') }}" class="btn-ghost">Lihat Katalog Lapangan</a>
            </div>
        </div>
    </section>
@endsection
