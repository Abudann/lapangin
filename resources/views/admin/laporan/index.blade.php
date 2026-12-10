@extends('layouts.admin')

@section('eyebrow', 'Laporan & Rekap')
@section('title', 'Rekap Transaksi Booking')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $exportParams = array_filter([
            'dari' => $filters['dari'],
            'sampai' => $filters['sampai'],
            'status' => $filters['status'],
            'kategori_id' => $filters['kategori_id'],
        ], fn ($v) => $v !== null && $v !== '');
    @endphp

    {{-- Filter & Tombol Export --}}
    <form action="{{ route('admin.laporan.index') }}" method="GET" class="panel p-5">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="dari" class="field-label text-xs">Dari tanggal</label>
                <input id="dari" type="date" name="dari" value="{{ $filters['dari'] }}" class="field-input num mt-1 text-xs">
            </div>

            <div>
                <label for="sampai" class="field-label text-xs">Sampai tanggal</label>
                <input id="sampai" type="date" name="sampai" value="{{ $filters['sampai'] }}" class="field-input num mt-1 text-xs">
            </div>

            <div>
                <label for="status" class="field-label text-xs">Filter status</label>
                <select id="status" name="status" class="field-input mt-1 text-xs">
                    <option value="valid" @selected($filters['status'] === 'valid')>Valid (Terkonfirmasi &amp; Selesai)</option>
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua status</option>
                    <option value="terkonfirmasi" @selected($filters['status'] === 'terkonfirmasi')>Terkonfirmasi</option>
                    <option value="selesai" @selected($filters['status'] === 'selesai')>Selesai</option>
                    <option value="menunggu_verifikasi" @selected($filters['status'] === 'menunggu_verifikasi')>Menunggu verifikasi</option>
                    <option value="menunggu_bayar" @selected($filters['status'] === 'menunggu_bayar')>Menunggu bayar</option>
                    <option value="ditolak" @selected($filters['status'] === 'ditolak')>Ditolak</option>
                    <option value="dibatalkan" @selected($filters['status'] === 'dibatalkan')>Dibatalkan</option>
                    <option value="kedaluwarsa" @selected($filters['status'] === 'kedaluwarsa')>Kedaluwarsa</option>
                </select>
            </div>

            <div>
                <label for="kategori_id" class="field-label text-xs">Kategori olahraga</label>
                <select id="kategori_id" name="kategori_id" class="field-input mt-1 text-xs">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected($filters['kategori_id'] === $kat->id)>{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn-dark w-full py-2 text-xs">Terapkan filter</button>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-hairline pt-4">
            <p class="text-xs text-ink-secondary">
                Menampilkan periode <strong class="num text-ink">{{ $filters['dari'] }}</strong> s.d. <strong class="num text-ink">{{ $filters['sampai'] }}</strong>
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.laporan.pdf', $exportParams) }}" class="btn-ghost px-4 py-2 text-xs">
                    <x-icon name="file-text" class="size-4" />
                    Export PDF
                </a>
                <a href="{{ route('admin.laporan.excel', $exportParams) }}" class="btn-primary px-4 py-2 text-xs">
                    Export Excel (.xlsx)
                </a>
            </div>
        </div>
    </form>

    {{-- 4 KPI Ringkas --}}
    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="panel p-5">
            <p class="text-xs font-medium text-ink-secondary">Total data booking</p>
            <p class="num mt-2 text-2xl font-bold text-ink">{{ $summary['total_transaksi'] }}</p>
            <p class="mt-1 text-xs text-ink-muted">Sesuai filter periode</p>
        </div>
        <div class="panel p-5">
            <p class="text-xs font-medium text-ink-secondary">Transaksi valid</p>
            <p class="num mt-2 text-2xl font-bold text-ink">{{ $summary['total_valid'] }}</p>
            <p class="mt-1 text-xs text-ink-muted">Terkonfirmasi atau selesai</p>
        </div>
        <div class="panel p-5">
            <p class="text-xs font-medium text-ink-secondary">Total omzet valid</p>
            <p class="num mt-2 text-2xl font-bold text-court">{{ $rp($summary['total_omzet']) }}</p>
            <p class="mt-1 text-xs text-ink-muted">Diskon promo: <span class="num">{{ $rp($summary['total_diskon']) }}</span></p>
        </div>
        <div class="panel p-5">
            <p class="text-xs font-medium text-ink-secondary">Dana masuk terverifikasi</p>
            <p class="num mt-2 text-2xl font-bold text-ink">{{ $rp($summary['total_terbayar']) }}</p>
            <p class="mt-1 text-xs text-ink-muted">
                @if (($summary['jumlah_refund'] ?? 0) > 0)
                    Refund disetujui: <span class="num text-[#B91C1C]">{{ $rp($summary['total_refund']) }} ({{ $summary['jumlah_refund'] }})</span>
                @else
                    Termasuk DP 50% &amp; Lunas
                @endif
            </p>
        </div>
    </div>

    {{-- Tabel Preview Laporan --}}
    <section class="panel mt-5 overflow-hidden">
        @if ($bookings->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Kode</th>
                            <th class="px-5 py-3 font-medium">Tgl pesan</th>
                            <th class="px-5 py-3 font-medium">Member</th>
                            <th class="px-5 py-3 font-medium">Lapangan &amp; jadwal</th>
                            <th class="px-5 py-3 text-right font-medium">Total bayar</th>
                            <th class="px-5 py-3 text-right font-medium">Transfer</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($bookings as $booking)
                            @php
                                $first = $booking->detailBookings->sortBy('jam_mulai')->first();
                                $last = $booking->detailBookings->sortBy('jam_mulai')->last();
                            @endphp
                            <tr class="transition hover:bg-subtle/50">
                                <td class="num whitespace-nowrap px-5 py-3.5 font-semibold text-ink">{{ $booking->kode_booking }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-xs text-ink-secondary">{{ $booking->tanggal_booking?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink">{{ $booking->member?->nama ?? '—' }}</p>
                                    <p class="text-xs text-ink-muted">{{ $booking->member?->email ?? '—' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink">{{ $first?->lapangan?->nama_lapangan ?? '—' }}</p>
                                    @if ($first)
                                        <p class="num text-xs text-ink-secondary">
                                            {{ $first->tanggal_main->translatedFormat('d M') }} · {{ substr((string) $first->jam_mulai, 0, 5) }}–{{ substr((string) ($last?->jam_selesai ?? $first->jam_selesai), 0, 5) }}
                                        </p>
                                    @endif
                                </td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-right font-semibold text-ink">{{ $rp($booking->total_bayar) }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-right text-xs text-ink-secondary">
                                    @if ($booking->pembayaran)
                                        {{ $rp($booking->pembayaran->jumlah_bayar) }}
                                        <span class="block text-[10px] uppercase text-ink-muted">{{ $booking->pembayaran->jenis_bayar }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <x-status-badge :status="$booking->status_booking" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8">
                <x-empty-state title="Tidak ada data laporan"
                               description="Ubah rentang tanggal, filter status, atau kategori untuk melihat transaksi pada periode lain." />
            </div>
        @endif
    </section>
@endsection
