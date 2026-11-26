@extends('layouts.auth')

@section('title', 'Daftar Member')

@section('content')
    <p class="eyebrow">Pendaftaran member</p>
    <h1 class="mt-1.5 text-2xl font-bold">Buat akun member</h1>
    <p class="mt-1.5 text-sm text-ink-secondary">Daftar sekali untuk booking jadwal dan mengunduh bukti PDF.</p>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs text-[#991B1B]">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('register.store') }}" method="POST" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="nama" class="field-label">Nama lengkap</label>
            <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required autocomplete="name"
                   placeholder="Nama sesuai kartu identitas" class="field-input">
        </div>

        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                   placeholder="nama@email.com" class="field-input">
        </div>

        <div>
            <label for="no_telp" class="field-label">No. WhatsApp / Telepon</label>
            <input id="no_telp" name="no_telp" type="tel" value="{{ old('no_telp') }}" required autocomplete="tel"
                   placeholder="08xxxxxxxxxx" class="field-input num">
        </div>

        <div>
            <label for="alamat" class="field-label">Alamat (opsional)</label>
            <textarea id="alamat" name="alamat" rows="2" autocomplete="street-address"
                      placeholder="Alamat domisili" class="field-input">{{ old('alamat') }}</textarea>
        </div>

        <div x-data="{ show: false }">
            <label for="password" class="field-label">Password</label>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" required minlength="8" autocomplete="new-password"
                       placeholder="Minimal 8 karakter" class="field-input pr-10">
                <button type="button" @click="show = !show"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-ink-muted transition hover:text-ink"
                        :aria-label="show ? 'Sembunyikan password' : 'Lihat password'">
                    <x-icon name="eye" class="size-4" x-show="!show" />
                    <x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                </button>
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="field-label">Konfirmasi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                   placeholder="Ulangi password" class="field-input">
        </div>

        <button type="submit" class="btn-primary w-full py-2.5">Daftar akun</button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-secondary">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="btn-link">Masuk</a>
    </p>
@endsection
