@extends('layouts.admin')

@section('eyebrow', 'Transaksi')
@section('title', 'Data Booking')

@section('content')
    @php
        $tabs = [
            'semua' => 'Semua',
            'menunggu_bayar' => 'Menunggu bayar',
            'menunggu_verifikasi' => 'Menunggu verifikasi',
            'terkonfirmasi' => 'Terkonfirmasi',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            'kedaluwarsa' => 'Kedaluwarsa',
        ];
        $statusLabels = [
            'menunggu_bayar' => 'Menunggu bayar',
            'menunggu_verifikasi' => 'Menunggu verifikasi',
            'terkonfirmasi' => 'Terkonfirmasi',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            'kedaluwarsa' => 'Kedaluwarsa',
        ];
        $statusClasses = [
            'menunggu_bayar' => 'bg-[#FEF3C7] text-[#B45309]',
            'menunggu_verifikasi' => 'bg-[#E0F2FE] text-[#0369A1]',
            'terkonfirmasi' => 'bg-[#DCFCE7] text-[#15803D]',
            'selesai' => 'bg-subtle text-ink',
            'ditolak' => 'bg-[#FEE2E2] text-[#B91C1C]',
            'dibatalkan' => 'bg-subtle text-ink-secondary',
            'kedaluwarsa' => 'bg-subtle text-ink-muted',
        ];
        $totalAll = array_sum($counts);
    @endphp

    <div x-data="{
        endpoint: @js(route('admin.booking.data')),
        csrf: @js(csrf_token()),
        status: @js($initialStatus),
        q: '',
        start: 0,
        length: 10,
        draw: 1,
        loading: true,
        rows: [],
        recordsTotal: 0,
        recordsFiltered: 0,
        labels: @js($statusLabels),
        classes: @js($statusClasses),
        init() {
            this.load();
        },
        setStatus(nextStatus) {
            this.status = nextStatus;
            this.start = 0;
            this.load();
        },
        searchNow() {
            this.start = 0;
            this.load();
        },
        prevPage() {
            if (this.start === 0) return;
            this.start = Math.max(0, this.start - this.length);
            this.load();
        },
        nextPage() {
            if (this.start + this.length >= this.recordsFiltered) return;
            this.start += this.length;
            this.load();
        },
        async load() {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    draw: String(this.draw++),
                    start: String(this.start),
                    length: String(this.length),
                    status: this.status,
                    'search[value]': this.q
                });
                const res = await fetch(this.endpoint + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();
                this.rows = json.data || [];
                this.recordsTotal = json.recordsTotal || 0;
                this.recordsFiltered = json.recordsFiltered || 0;
            } finally {
                this.loading = false;
            }
        }
    }">
        {{-- Filter Tabs & Search --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($tabs as $key => $label)
                    @php
                        $count = $key === 'semua' ? $totalAll : ($counts[$key] ?? 0);
                    @endphp
                    <button type="button" @click="setStatus('{{ $key }}')"
                            :class="status === '{{ $key }}' ? 'border-ink bg-ink text-white' : 'border-hairline bg-surface text-ink-secondary hover:border-ink/30 hover:text-ink'"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition">
                        <span>{{ $label }}</span>
                        <span :class="status === '{{ $key }}' ? 'bg-white/20 text-white' : 'bg-canvas text-ink-muted'"
                              class="num rounded-full px-1.5 py-0.5 text-[10px]">{{ $count }}</span>
                    </button>
                @endforeach
            </div>

            <form @submit.prevent="searchNow()" class="flex gap-2 sm:w-80">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                    <input type="search" x-model="q" placeholder="Cari kode, member, lapangan…" class="field-input py-2 pl-9 text-[13px]">
                </div>
                <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Cari</button>
            </form>
        </div>

        {{-- Tabel DataTables JSON --}}
        <section class="panel mt-5 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Kode booking</th>
                            <th class="px-5 py-3 font-medium">Member</th>
                            <th class="px-5 py-3 font-medium">Lapangan &amp; jadwal</th>
                            <th class="px-5 py-3 font-medium">Pembayaran</th>
                            <th class="px-5 py-3 text-right font-medium">Total</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        <template x-if="loading && rows.length === 0">
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-xs text-ink-muted">Memuat data booking…</td>
                            </tr>
                        </template>

                        <template x-if="!loading && rows.length === 0">
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-xs text-ink-muted">
                                    Tidak ditemukan data booking untuk filter atau pencarian ini.
                                </td>
                            </tr>
                        </template>

                        <template x-for="row in rows" :key="row.id">
                            <tr class="transition hover:bg-subtle/50">
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <span class="num font-semibold text-ink" x-text="row.kode_booking"></span>
                                    <p class="num text-[11px] text-ink-muted" x-text="row.tanggal_booking_fmt"></p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink" x-text="row.member_nama"></p>
                                    <p class="num text-xs text-ink-muted" x-text="row.member_telp"></p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink" x-text="row.lapangan_nama"></p>
                                    <p class="num text-xs text-ink-secondary" x-text="row.jadwal_ringkas"></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-ink-secondary" x-text="row.pembayaran_ringkas"></td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-right font-semibold text-ink" x-text="window.formatRupiah(row.total_bayar_num)"></td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                          :class="classes[row.status_booking] || 'bg-subtle text-ink-secondary'"
                                          x-text="labels[row.status_booking] || row.status_booking"></span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <template x-if="row.status_booking === 'menunggu_verifikasi'">
                                            <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}" class="btn-ghost px-3 py-1.5 text-xs">
                                                Verifikasi
                                            </a>
                                        </template>
                                        <template x-if="row.can_complete">
                                            <form :action="row.complete_url" method="POST" class="inline"
                                                  onsubmit="return confirm('Tandai booking ini sudah selesai dimainkan?')">
                                                <input type="hidden" name="_token" :value="csrf">
                                                <input type="hidden" name="_method" value="PATCH">
                                                <button type="submit" class="btn-dark px-3 py-1.5 text-xs">
                                                    <x-icon name="check" class="size-3.5" />
                                                    Selesai
                                                </button>
                                            </form>
                                        </template>
                                        <template x-if="row.can_cancel">
                                            <form :action="row.cancel_url" method="POST" class="inline"
                                                  onsubmit="return confirm('Batalkan booking ini dan lepaskan kembali slot jadwalnya?')">
                                                <input type="hidden" name="_token" :value="csrf">
                                                <input type="hidden" name="_method" value="PATCH">
                                                <button type="submit" class="btn border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]">
                                                    Batalkan
                                                </button>
                                            </form>
                                        </template>
                                        <template x-if="!row.can_complete && !row.can_cancel && row.status_booking !== 'menunggu_verifikasi'">
                                            <span class="text-xs text-ink-muted">—</span>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline bg-canvas px-5 py-3 text-xs text-ink-secondary">
                <p class="num">
                    Menampilkan <span class="font-semibold text-ink" x-text="recordsFiltered === 0 ? 0 : start + 1"></span>–<span class="font-semibold text-ink" x-text="Math.min(start + length, recordsFiltered)"></span>
                    dari <span class="font-semibold text-ink" x-text="recordsFiltered"></span> data
                </p>
                <div class="flex items-center gap-2">
                    <button type="button" @click="prevPage()" :disabled="start === 0 || loading" class="btn-ghost px-3 py-1 text-xs">Sebelumnya</button>
                    <button type="button" @click="nextPage()" :disabled="start + length >= recordsFiltered || loading" class="btn-ghost px-3 py-1 text-xs">Berikutnya</button>
                </div>
            </div>
        </section>
    </div>
@endsection
