<div class="space-y-4">
    <div>
        <label for="nama_kategori" class="field-label">Nama kategori</label>
        <input id="nama_kategori" name="nama_kategori" type="text"
               value="{{ old('nama_kategori', $kategori->nama_kategori) }}"
               required maxlength="80" placeholder="Misal: Futsal, Badminton, Padel"
               class="field-input">
        @error('nama_kategori')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="deskripsi" class="field-label">Deskripsi (opsional)</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="500"
                  placeholder="Keterangan singkat jenis lapangan pada kategori ini"
                  class="field-input">{{ old('deskripsi', $kategori->deskripsi) }}</textarea>
        @error('deskripsi')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>
</div>
