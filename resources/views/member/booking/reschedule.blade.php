@extends('layouts.app')

@section('title', 'Ubah Jadwal ' . $booking->kode_booking)

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $details = $booking->detailBookings->sortBy('jam_mulai')->values();
        $firstDetail = $details->first();
        $lastDetail = $details->last();
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8"
             x-data="{
                 days: @js($days),
                 booked: @js($booked),
                 currentDate: @js($currentDate),
                 currentHours: @js($currentHours),
                 hargaSiang: {{ (float) $lapangan->harga_siang }},
                 hargaMalam: {{ (float) $lapangan->harga_malam }},
                 requiredCount: {{ (int) $requiredSlotCount }},
                 requiredTotal: {{ (float) $requiredTotalBiaya }},
                 currentHour: {{ (int) $currentHour }},
                 date: @js(old('tanggal', $currentDate)),
                 selected: @js(old('slots') ? array_map('intval', explode(',', (string) old('slots'))) : []),
                 openHour: 7,
                 closeHour: 23,
                 nightFrom: 18,
                 get activeDay() {
                     return this.days.find((d) => d.date === this.date) || this.days[0];
                 },
                 get hours() {
                     const list = [];
                     for (let h = this.openHour; h < this.closeHour; h++) list.push(h);
                     return list;
                 },
                 label(h) {
                     return String(h).padStart(2, '0') + ':00';
                 },
                 isNight(h) {
                     return h >= this.nightFrom;
                 },
                 priceOf(h) {
                     return this.isNight(h) ? this.hargaMalam : this.hargaSiang;
                 },
                 isOriginalSlot(h) {
                     return this.date === this.currentDate && this.currentHours.includes(h);
                 },
                 stateOf(h) {
                     if (this.activeDay?.isToday && h <= this.currentHour) return 'lewat';
                     if ((this.booked[this.date] || []).includes(h)) return 'terisi';
                     if (this.selected.includes(h)) return 'dipilih';
                     return 'tersedia';
                 },
                 pickDate(d) {
                     if (this.date === d) return;
                     this.date = d;
                     this.selected = [];
                 },
                 toggle(h) {
                     const st = this.stateOf(h);
                     if (st === 'lewat' || st === 'terisi') return;
                     if (st === 'dipilih') {
                         this.selected = this.selected.filter((x) => x !== h);
                         return;
                     }
                     if (this.selected.length >= this.requiredCount) {
                         return;
                     }
                     this.selected = [...this.selected, h].sort((a, b) => a - b);
                 },
                 get subtotal() {
                     return this.selected.reduce((sum, h) => sum + this.priceOf(h), 0);
                 },
                 get sameAsOriginal() {
                     if (this.date !== this.currentDate || this.selected.length !== this.currentHours.length) return false;
                     return this.selected.every((h, idx) => h === this.currentHours[idx]);
                 },
                 get priceMatches() {
                     return this.selected.length === this.requiredCount && Math.abs(this.subtotal - this.requiredTotal) < 0.01;
                 },
                 get canSubmit() {
                     return this.priceMatches && !this.sameAsOriginal;
                 }
             }">

        <nav class="mb-5 flex items-center gap-2 text-xs text-ink-muted">
            <a href="{{ route('member.booking.index') }}" class="transition hover:text-ink">Booking saya</a>
            <span>/</span>
            <a href="{{ route('member.booking.show', $booking->kode_booking) }}" class="num transition hover:text-ink">{{ $booking->kode_booking }}</a>
            <span>/</span>
            <span class="font-medium text-ink">Ubah jadwal</span>
        </nav>

        <div class="panel flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
            <div>
                <p class="eyebrow !text-[10px]">Perubahan jadwal (maks. 1× sebelum H-2)</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-ink">Ubah jadwal · {{ $lapangan->nama_lapangan }}</h1>
                <p class="mt-1 text-xs text-ink-secondary">
                    Pilih tanggal dan tepat <strong class="num text-ink">{{ $requiredSlotCount }} slot jam</strong> kosong dengan total tarif
                    <strong class="num text-ink">{{ $rp($requiredTotalBiaya) }}</strong>.
                </p>
            </div>
            <a href="{{ route('member.booking.show', $booking->kode_booking) }}" class="btn-ghost shrink-0 text-xs">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke detail
            </a>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Kolom Kiri: Kalender 14 Hari + Slot Picker --}}
            <div class="panel p-6 lg:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-ink">Pilih tanggal baru (14 hari ke depan)</h2>
                    <span class="rounded-md bg-court-tint px-2.5 py-1 text-xs font-medium text-court-hover">
                        Terpilih: <strong class="num" x-text="selected.length"></strong> / <strong class="num">{{ $requiredSlotCount }}</strong> jam
                    </span>
                </div>

                <div class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-7">
                    <template x-for="d in days" :key="d.date">
                        <button type="button" @click="pickDate(d.date)"
                                :class="date === d.date
                                    ? 'border-court bg-court-tint text-ink ring-1 ring-court'
                                    : 'border-hairline bg-surface text-ink-secondary hover:border-ink-muted/40 hover:text-ink'"
                                class="rounded-lg border px-2 py-2 text-center transition">
                            <span class="block truncate text-[10px] font-medium" x-text="d.weekday"></span>
                            <span class="num mt-0.5 block text-sm font-bold text-ink" x-text="d.day"></span>
                            <span class="block text-[10px]" x-text="d.month"></span>
                        </button>
                    </template>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-y border-hairline py-3 text-xs text-ink-secondary">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border border-hairline bg-surface"></span> Tersedia</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border border-court bg-court-tint"></span> Dipilih</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border border-hairline bg-subtle"></span> Terisi</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border border-hairline/70 bg-canvas"></span> Lewat</span>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[11px] text-[#B45309]">
                        <x-icon name="moon" class="size-3.5" /> Siang {{ $rp($lapangan->harga_siang) }} · Malam (&ge;18:00) {{ $rp($lapangan->harga_malam) }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    <template x-for="h in hours" :key="h">
                        <button type="button"
                                @click="toggle(h)"
                                :disabled="stateOf(h) === 'terisi' || stateOf(h) === 'lewat' || (stateOf(h) === 'tersedia' && selected.length >= requiredCount)"
                                :class="{
                                    'border-hairline bg-surface hover:border-court hover:bg-court-tint/50 cursor-pointer': stateOf(h) === 'tersedia' && selected.length < requiredCount,
                                    'border-hairline bg-surface opacity-55 cursor-not-allowed': stateOf(h) === 'tersedia' && selected.length >= requiredCount,
                                    'border-court bg-court-tint ring-1 ring-court cursor-pointer': stateOf(h) === 'dipilih',
                                    'border-hairline bg-subtle text-ink-muted cursor-not-allowed opacity-75': stateOf(h) === 'terisi',
                                    'border-hairline/70 bg-canvas text-ink-muted cursor-not-allowed opacity-55': stateOf(h) === 'lewat',
                                }"
                                class="relative rounded-lg border p-3 text-left transition duration-150">
                            <div class="flex items-center justify-between gap-1">
                                <span class="num text-xs font-semibold"
                                      :class="stateOf(h) === 'terisi' ? 'line-through text-ink-muted' : (stateOf(h) === 'dipilih' ? 'text-court' : 'text-ink')"
                                      x-text="label(h) + ' – ' + label(h + 1)"></span>

                                <template x-if="stateOf(h) === 'dipilih'">
                                    <span class="grid size-4 place-items-center rounded-full bg-court text-white">
                                        <x-icon name="check" class="size-2.5" />
                                    </span>
                                </template>
                                <template x-if="stateOf(h) !== 'dipilih' && isOriginalSlot(h)">
                                    <span class="rounded bg-subtle px-1.5 py-0.5 text-[9px] font-semibold text-ink-secondary">Awal</span>
                                </template>
                                <template x-if="stateOf(h) !== 'dipilih' && !isOriginalSlot(h) && isNight(h)">
                                    <span class="rounded bg-[#FEF3C7] px-1.5 py-0.5 text-[10px] font-medium text-[#B45309]">Malam</span>
                                </template>
                            </div>

                            <p class="num mt-1.5 text-[13px] font-semibold"
                               :class="stateOf(h) === 'tersedia' || stateOf(h) === 'dipilih' ? 'text-ink' : 'text-ink-muted'"
                               x-text="stateOf(h) === 'terisi' ? 'Sudah dipesan' : (stateOf(h) === 'lewat' ? 'Jam lewat' : window.formatRupiah(priceOf(h)))"></p>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Perubahan --}}
            <aside class="panel p-5 lg:sticky lg:top-24 lg:col-span-4">
                <p class="eyebrow !text-[10px]">Perbandingan jadwal</p>
                <h2 class="mt-1 text-base font-bold text-ink">{{ $booking->kode_booking }}</h2>

                <div class="mt-4 rounded-xl border border-hairline bg-canvas p-3.5 text-xs">
                    <p class="font-semibold text-ink-secondary">Jadwal saat ini</p>
                    <p class="mt-1 font-bold text-ink">{{ $firstDetail?->tanggal_main?->translatedFormat('l, d M Y') }}</p>
                    <p class="num mt-0.5 text-ink-secondary">
                        {{ $details->map(fn ($d) => substr((string) $d->jam_mulai, 0, 5) . '–' . substr((string) $d->jam_selesai, 0, 5))->implode(', ') }} WIB
                    </p>
                    <p class="num mt-1 font-semibold text-ink">Total tarif: {{ $rp($requiredTotalBiaya) }} ({{ $requiredSlotCount }} jam)</p>
                </div>

                <div class="mt-4 border-t border-hairline pt-4">
                    <p class="text-xs font-semibold text-ink-secondary">Jadwal baru pilihanmu</p>
                    <p class="mt-1 text-sm font-bold text-ink" x-text="activeDay?.long"></p>

                    <template x-if="selected.length === 0">
                        <p class="mt-2 rounded-lg border border-dashed border-hairline bg-canvas px-3 py-4 text-center text-xs text-ink-muted">
                            Klik {{ $requiredSlotCount }} slot jam kosong di sebelah kiri.
                        </p>
                    </template>

                    <template x-if="selected.length > 0">
                        <ul class="mt-2 space-y-1.5">
                            <template x-for="h in selected" :key="h">
                                <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2 text-xs">
                                    <span class="num font-semibold text-ink" x-text="label(h) + ' – ' + label(h + 1) + (isNight(h) ? ' (Malam)' : ' (Siang)')"></span>
                                    <span class="num font-semibold text-ink" x-text="window.formatRupiah(priceOf(h))"></span>
                                </li>
                            </template>
                        </ul>
                    </template>

                    <div class="mt-3 flex items-center justify-between border-t border-hairline pt-3 text-xs">
                        <span class="text-ink-secondary">Total tarif baru</span>
                        <strong class="num text-sm" :class="priceMatches ? 'text-[#15803D]' : 'text-ink'" x-text="window.formatRupiah(subtotal)"></strong>
                    </div>

                    <div x-show="selected.length === requiredCount && !priceMatches" x-cloak
                         class="mt-3 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] p-3 text-xs text-[#92400E]">
                        Total tarif jadwal baru harus sama dengan pesanan awal (<strong class="num">{{ $rp($requiredTotalBiaya) }}</strong>).
                        Untuk ganti ke zona tarif berbeda, silakan ajukan refund sebelum H-2 lalu buat booking baru.
                    </div>

                    <div x-show="sameAsOriginal" x-cloak
                         class="mt-3 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] p-3 text-xs text-[#92400E]">
                        Pilih tanggal atau slot jam yang berbeda dari jadwal saat ini.
                    </div>
                </div>

                <form action="{{ route('member.booking.reschedule', $booking->kode_booking) }}" method="POST" class="mt-5"
                      onsubmit="return confirm('Simpan perubahan jadwal ini? Perubahan jadwal hanya dapat dilakukan 1 kali.')">
                    @csrf
                    <input type="hidden" name="tanggal" :value="date">
                    <input type="hidden" name="slots" :value="selected.join(',')">
                    <button type="submit" :disabled="!canSubmit" class="btn-primary w-full py-2.5 text-xs">
                        <x-icon name="refresh-cw" class="size-4" />
                        Simpan perubahan jadwal
                    </button>
                </form>

                <p class="mt-3 text-center text-[11px] text-ink-muted">
                    Perubahan jadwal berlaku 1× dan tidak mengubah status pembayaran maupun promo.
                </p>
            </aside>
        </div>
    </section>
@endsection
