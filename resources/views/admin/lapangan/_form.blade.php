@php
    $fasilitasValue = old('fasilitas_text', is_array($lapangan->fasilitas) ? implode(', ', $lapangan->fasilitas) : '');
    $gambarUrl = $lapangan->gambarUrl();
@endphp

<div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="nama_lapangan" class="field-label">Nama lapangan</label>
            <input id="nama_lapangan" name="nama_lapangan" type="text"
                   value="{{ old('nama_lapangan', $lapangan->nama_lapangan) }}"
                   required maxlength="120" placeholder="Misal: Futsal Arena A"
                   class="field-input">
            @error('nama_lapangan')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="kategori_id" class="field-label">Kategori olahraga</label>
            <select id="kategori_id" name="kategori_id" required class="field-input">
                <option value="">Pilih kategori</option>
                @foreach ($kategoris as $kat)
                    <option value="{{ $kat->id }}" @selected((string) old('kategori_id', $lapangan->kategori_id) === (string) $kat->id)>
                        {{ $kat->nama_kategori }}
                    </option>
                @endforeach
            </select>
            @error('kategori_id')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="lokasi" class="field-label">Lokasi arena</label>
        <input id="lokasi" name="lokasi" type="text"
               value="{{ old('lokasi', $lapangan->lokasi) }}"
               required maxlength="120" placeholder="Misal: Gedung Utama, Lt. 1"
               class="field-input">
        @error('lokasi')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="harga_siang" class="field-label">Tarif siang (&lt;18:00) per jam (Rp)</label>
            <input id="harga_siang" name="harga_siang" type="number" step="1000" min="0"
                   value="{{ old('harga_siang', $lapangan->harga_siang !== null ? (int) $lapangan->harga_siang : '') }}"
                   required placeholder="120000"
                   class="field-input num">
            @error('harga_siang')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="harga_malam" class="field-label">Tarif malam (&ge;18:00) per jam (Rp)</label>
            <input id="harga_malam" name="harga_malam" type="number" step="1000" min="0"
                   value="{{ old('harga_malam', $lapangan->harga_malam !== null ? (int) $lapangan->harga_malam : '') }}"
                   required placeholder="150000"
                   class="field-input num">
            @error('harga_malam')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label for="permukaan" class="field-label">Permukaan</label>
            <input id="permukaan" name="permukaan" type="text"
                   value="{{ old('permukaan', $lapangan->permukaan) }}"
                   maxlength="80" placeholder="Vinyl interlock"
                   class="field-input">
            @error('permukaan')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="ukuran" class="field-label">Ukuran</label>
            <input id="ukuran" name="ukuran" type="text"
                   value="{{ old('ukuran', $lapangan->ukuran) }}"
                   maxlength="40" placeholder="25 × 15 m"
                   class="field-input num">
            @error('ukuran')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="kapasitas" class="field-label">Kapasitas</label>
            <input id="kapasitas" name="kapasitas" type="text"
                   value="{{ old('kapasitas', $lapangan->kapasitas) }}"
                   maxlength="40" placeholder="10 pemain"
                   class="field-input">
            @error('kapasitas')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="fasilitas_text" class="field-label">Fasilitas (pisahkan dengan koma)</label>
        <input id="fasilitas_text" name="fasilitas_text" type="text"
               value="{{ $fasilitasValue }}"
               maxlength="500" placeholder="Ruang ganti, Shower, Rompi tim, Bola"
               class="field-input">
        @error('fasilitas_text')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="deskripsi" class="field-label">Deskripsi lapangan</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="2000"
                  placeholder="Informasi pencahayaan, kondisi lantai, dan keunggulan lapangan"
                  class="field-input">{{ old('deskripsi', $lapangan->deskripsi) }}</textarea>
        @error('deskripsi')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="gambar" class="field-label">Foto lapangan (opsional)</label>
        @if ($gambarUrl)
            <div class="mb-2.5 flex items-center gap-4">
                <img src="{{ $gambarUrl }}" alt="{{ $lapangan->nama_lapangan }}" class="h-16 w-28 rounded-lg border border-hairline object-cover">
                <label class="flex items-center gap-2 text-xs text-[#B91C1C]">
                    <input type="checkbox" name="hapus_gambar" value="1" class="size-4 rounded border-hairline text-[#DC2626]">
                    Hapus foto dan pakai ilustrasi vektor bawaan
                </label>
            </div>
        @endif
        <input id="gambar" name="gambar" type="file" accept=".jpg,.jpeg,.png"
               class="block w-full cursor-pointer rounded-lg border border-hairline bg-canvas text-xs text-ink-secondary file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-hairline file:bg-surface file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-ink hover:file:bg-subtle">
        <p class="mt-1 text-[11px] text-ink-muted">Format JPG atau PNG, maksimal 2 MB. Jika kosong, sistem menampilkan ilustrasi garis lapangan.</p>
        @error('gambar')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <label class="flex items-center gap-2.5 pt-1 text-sm text-ink">
        <input type="checkbox" name="status_aktif" value="1"
               @checked(old('status_aktif', $lapangan->status_aktif))
               class="size-4 rounded border-hairline text-court focus:ring-court">
        Lapangan aktif dan tersedia untuk dipesan online
    </label>
</div>
