<div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="kode_promo" class="field-label">Kode promo</label>
            <input id="kode_promo" name="kode_promo" type="text"
                   value="{{ old('kode_promo', $promo->kode_promo) }}"
                   required maxlength="40" placeholder="HEMAT10"
                   class="field-input font-mono uppercase">
            <p class="mt-1 text-[11px] text-ink-muted">Hanya huruf, angka, tanda hubung (-), atau garis bawah (_).</p>
            @error('kode_promo')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="persen_diskon" class="field-label">Persentase diskon (%)</label>
            <input id="persen_diskon" name="persen_diskon" type="number" min="1" max="100"
                   value="{{ old('persen_diskon', $promo->persen_diskon) }}"
                   required placeholder="10"
                   class="field-input num">
            @error('persen_diskon')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label for="min_transaksi" class="field-label">Minimal transaksi (Rp)</label>
            <input id="min_transaksi" name="min_transaksi" type="number" step="1000" min="0"
                   value="{{ old('min_transaksi', $promo->min_transaksi !== null ? (int) $promo->min_transaksi : 0) }}"
                   required class="field-input num">
            @error('min_transaksi')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="kuota" class="field-label">Kuota pemakaian</label>
            <input id="kuota" name="kuota" type="number" min="0"
                   value="{{ old('kuota', $promo->kuota ?? 50) }}"
                   required class="field-input num">
            @error('kuota')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="berlaku_sampai" class="field-label">Berlaku sampai</label>
            <input id="berlaku_sampai" name="berlaku_sampai" type="date"
                   value="{{ old('berlaku_sampai', $promo->berlaku_sampai?->format('Y-m-d')) }}"
                   required class="field-input num">
            @error('berlaku_sampai')
                <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <label class="flex items-center gap-2.5 pt-1 text-sm text-ink">
        <input type="checkbox" name="status_aktif" value="1"
               @checked(old('status_aktif', $promo->status_aktif))
               class="size-4 rounded border-hairline text-court focus:ring-court">
        Aktifkan promo ini
    </label>
</div>
