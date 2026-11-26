@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <p class="eyebrow">Akun member &amp; admin</p>
    <h1 class="mt-1.5 text-2xl font-bold">Masuk ke akun</h1>
    <p class="mt-1.5 text-sm text-ink-secondary">Lanjutkan pemesanan lapangan atau pantau status booking kamu.</p>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs text-[#991B1B]">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('login.attempt') }}" method="POST" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                   placeholder="nama@email.com" class="field-input">
        </div>

        <div x-data="{ show: false }">
            <label for="password" class="field-label">Password</label>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password"
                       placeholder="Masukkan password" class="field-input pr-10">
                <button type="button" @click="show = !show"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-ink-muted transition hover:text-ink"
                        :aria-label="show ? 'Sembunyikan password' : 'Lihat password'">
                    <x-icon name="eye" class="size-4" x-show="!show" />
                    <x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                </button>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-secondary">
            <input type="checkbox" name="remember" class="size-4 rounded border-hairline text-court focus:ring-court">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn-primary w-full py-2.5">Masuk</button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-secondary">
        Belum punya akun?
        <a href="{{ route('register') }}" class="btn-link">Daftar sekarang</a>
    </p>
@endsection
