<div class="space-y-4">
    <div>
        <label for="nama_metode" class="field-label">Nama metode pembayaran</label>
        <input id="nama_metode" name="nama_metode" type="text"
               value="{{ old('nama_metode', $metode->nama_metode) }}"
               required maxlength="80" placeholder="Misal: Transfer BCA, QRIS LapangIn"
               class="field-input">
        @error('nama_metode')
            <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="nomor_rekening" class="field-label">Nomor rekening / ID QRIS</label>
            <input id="nomor_rekening" name="nomor_rekening" type="text"
                   value="{{ old('nomor_rekening', $metode->nomor_rekening) }}"
                   required maxlength="60" placeholder="1234567890"
                   class="field-input num">
            @error('nomor_rekening')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="atas_nama" class="field-label">Atas nama</label>
            <input id="atas_nama" name="atas_nama" type="text"
                   value="{{ old('atas_nama', $metode->atas_nama) }}"
                   required maxlength="100" placeholder="LapangIn Sport Arena"
                   class="field-input">
            @error('atas_nama')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <label class="flex items-center gap-2.5 pt-1 text-sm text-ink">
        <input type="checkbox" name="status_aktif" value="1"
               @checked(old('status_aktif', $metode->status_aktif))
               class="size-4 rounded border-hairline text-court focus:ring-court">
        Aktifkan metode pembayaran ini untuk transaksi baru
    </label>
</div>
