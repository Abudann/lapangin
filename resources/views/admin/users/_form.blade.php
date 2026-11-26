@php
    $isEdit = $user->exists;
@endphp

<div class="space-y-4" x-data="{ role: @js(old('role', $user->role ?? 'member')) }">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="nama" class="field-label">Nama lengkap</label>
            <input id="nama" name="nama" type="text"
                   value="{{ old('nama', $user->nama) }}"
                   required maxlength="100" placeholder="Nama lengkap pengguna"
                   class="field-input">
            @error('nama')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}"
                   required maxlength="120" placeholder="nama@email.com"
                   class="field-input">
            @error('email')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="no_telp" class="field-label">No. WhatsApp / Telepon</label>
            <input id="no_telp" name="no_telp" type="tel"
                   value="{{ old('no_telp', $user->no_telp) }}"
                   maxlength="20" placeholder="08xxxxxxxxxx"
                   class="field-input num">
            @error('no_telp')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="role" class="field-label">Peran akun</label>
            <select id="role" name="role" x-model="role" required class="field-input">
                <option value="member">Member</option>
                <option value="admin">Admin</option>
            </select>
            @error('role')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div x-show="role === 'admin'" x-cloak>
        <label for="kode_admin" class="field-label">Kode admin</label>
        <input id="kode_admin" name="kode_admin" type="text"
               value="{{ old('kode_admin', $user->kode_admin) }}"
               maxlength="30" placeholder="Misal: ADM-002"
               class="field-input num">
        @error('kode_admin')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="alamat" class="field-label">Alamat (opsional)</label>
        <textarea id="alamat" name="alamat" rows="2" maxlength="500"
                  placeholder="Alamat domisili pengguna"
                  class="field-input">{{ old('alamat', $user->alamat) }}</textarea>
        @error('alamat')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 border-t border-hairline pt-4 sm:grid-cols-2">
        <div>
            <label for="password" class="field-label">
                Password {{ $isEdit ? '(opsional)' : '' }}
            </label>
            <input id="password" name="password" type="password"
                   @if (! $isEdit) required @endif
                   minlength="8" autocomplete="new-password"
                   placeholder="{{ $isEdit ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter' }}"
                   class="field-input">
            @error('password')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="field-label">Konfirmasi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   @if (! $isEdit) required @endif
                   minlength="8" autocomplete="new-password"
                   placeholder="Ulangi password"
                   class="field-input">
        </div>
    </div>
</div>
