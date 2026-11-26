@extends($layout)

@section('eyebrow', 'Pengaturan akun')
@section('title', 'Profil & Keamanan')

@section('content')
    @php
        $isAdmin = $user->isAdmin();
        $avatarUrl = $user->avatarUrl();
    @endphp

    <div @class(['mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8' => ! $isAdmin, 'max-w-4xl' => $isAdmin])>
        @unless ($isAdmin)
            <div class="mb-6">
                <p class="eyebrow">Pengaturan akun</p>
                <h1 class="mt-1.5 text-2xl font-bold sm:text-3xl">Profil &amp; keamanan</h1>
                <p class="mt-1 text-sm text-ink-secondary">Kelola informasi kontak, foto profil, dan kata sandi akun kamu.</p>
            </div>
        @endunless

        <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Kartu 1: Informasi Profil & Foto --}}
            <section class="panel p-6 lg:col-span-7"
                     x-data="{
                         preview: @js($avatarUrl),
                         onFileChange(event) {
                             const file = event.target.files?.[0];
                             if (!file) return;
                             const reader = new FileReader();
                             reader.onload = (e) => { this.preview = e.target?.result || null; };
                             reader.readAsDataURL(file);
                         }
                     }">
                <div class="flex items-start justify-between gap-4 border-b border-hairline pb-5">
                    <div class="flex items-center gap-4">
                        <template x-if="preview">
                            <img :src="preview" alt="Foto profil {{ $user->nama }}"
                                 class="size-16 rounded-full border border-hairline object-cover">
                        </template>
                        <template x-if="!preview">
                            <span class="grid size-16 place-items-center rounded-full bg-ink font-display text-lg font-bold text-white">
                                {{ $user->initials() }}
                            </span>
                        </template>

                        <div>
                            <h2 class="text-base font-bold">{{ $user->nama }}</h2>
                            <p class="text-xs text-ink-secondary">{{ $user->email }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-court-tint px-2 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-label text-court">
                                    {{ $user->role }}
                                </span>
                                @if ($user->tanggal_daftar)
                                    <span class="text-[11px] text-ink-muted">
                                        Bergabung {{ $user->tanggal_daftar->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="foto_profil" class="field-label">Foto profil (opsional)</label>
                        <input id="foto_profil" name="foto_profil" type="file" accept=".jpg,.jpeg,.png"
                               @change="onFileChange($event)"
                               class="block w-full cursor-pointer rounded-lg border border-hairline bg-canvas text-xs text-ink-secondary file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-hairline file:bg-surface file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-ink hover:file:bg-subtle">
                        <p class="mt-1 text-[11px] text-ink-muted">Format JPG atau PNG, maksimal 2 MB.</p>
                        @error('foto_profil')
                            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nama" class="field-label">Nama lengkap</label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama', $user->nama) }}" required class="field-input">
                        @error('nama')
                            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="email_ro" class="field-label">Email akun</label>
                            <input id="email_ro" type="email" value="{{ $user->email }}" disabled
                                   class="field-input cursor-not-allowed bg-subtle text-ink-secondary">
                        </div>

                        <div>
                            <label for="no_telp" class="field-label">No. WhatsApp / Telepon</label>
                            <input id="no_telp" name="no_telp" type="tel" value="{{ old('no_telp', $user->no_telp) }}"
                                   placeholder="08xxxxxxxxxx" class="field-input num">
                            @error('no_telp')
                                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($user->isAdmin() && $user->kode_admin)
                        <div>
                            <label class="field-label">Kode admin</label>
                            <input type="text" value="{{ $user->kode_admin }}" disabled
                                   class="field-input num cursor-not-allowed bg-subtle text-ink-secondary">
                        </div>
                    @endif

                    <div>
                        <label for="alamat" class="field-label">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="2" placeholder="Alamat domisili saat ini"
                                  class="field-input">{{ old('alamat', $user->alamat) }}</textarea>
                        @error('alamat')
                            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Simpan profil</button>
                    </div>
                </form>
            </section>

            {{-- Kartu 2: Ubah Password --}}
            <section class="panel p-6 lg:col-span-5">
                <div class="border-b border-hairline pb-4">
                    <h2 class="text-base font-bold">Ubah password</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">Gunakan kombinasi minimal 8 karakter yang berbeda dari password sebelumnya.</p>
                </div>

                <form action="{{ route('profile.password') }}" method="POST" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div x-data="{ show: false }">
                        <label for="current_password" class="field-label">Password saat ini</label>
                        <div class="relative">
                            <input id="current_password" name="current_password" :type="show ? 'text' : 'password'" required autocomplete="current-password"
                                   placeholder="Masukkan password lama" class="field-input pr-10">
                            <button type="button" @click="show = !show"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-ink-muted transition hover:text-ink"
                                    :aria-label="show ? 'Sembunyikan password' : 'Lihat password'">
                                <x-icon name="eye" class="size-4" x-show="!show" />
                                <x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                            </button>
                        </div>
                        @error('current_password')
                            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ show: false }">
                        <label for="password" class="field-label">Password baru</label>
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
                        @error('password')
                            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="field-label">Konfirmasi password baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                               placeholder="Ulangi password baru" class="field-input">
                    </div>

                    <button type="submit" class="btn-dark w-full">Perbarui password</button>
                </form>
            </section>
        </div>
    </div>
@endsection
