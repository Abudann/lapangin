@extends('layouts.app')

@section('title', 'Booking Saya')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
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
        $totalAll = array_sum($counts);
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Riwayat pemesanan</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight sm:text-3xl">Booking saya</h1>
                <p class="mt-1 text-sm text-ink-secondary">Pantau status pembayaran, unggah ulang bukti transfer, atau unduh bukti booking resmi.</p>
            </div>
            <a href="{{ route('lapangan.index') }}" class="btn-primary self-start sm:self-auto">
                <x-icon name="plus" class="size-4" />
                Pesan lapangan
            </a>
        </div>

        {{-- Filter Status --}}
        <div class="mt-5 flex flex-wrap items-center gap-2">
            @foreach ($tabs as $key => $label)
                @php
                    $count = $key === 'semua' ? $totalAll : ($counts[$key] ?? 0);
                    $active = $status === $key;
                @endphp
                <a href="{{ route('member.booking.index', $key === 'semua' ? [] : ['status' => $key]) }}"
                   @class([
                       'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition',
                       'border-ink bg-ink text-white' => $active,
                       'border-hairline bg-surface text-ink-secondary hover:border-ink/30 hover:text-ink' => ! $active,
                   ])>
                    <span>{{ $label }}</span>
                    <span @class([
                        'num rounded-full px-1.5 py-0.5 text-[10px]',
                        'bg-white/20 text-white' => $active,
                        'bg-canvas text-ink-muted' => ! $active,
                    ])>{{ $count }}</span>
                </a>
            @endforeach
        </div>

        {{-- Daftar Booking --}}
        @if ($bookings->isNotEmpty())
            <div class="mt-6 space-y-3">
                @foreach ($bookings as $booking)
                    @php
                        $details = $booking->detailBookings->sortBy('jam_mulai');
                        $first = $details->first();
                        $last = $details->last();
                        $lapangan = $first?->lapangan;
                    @endphp

                    <article class="panel flex flex-col justify-between gap-4 p-5 transition hover:border-ink/25 sm:flex-row sm:items-center">
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="num text-sm font-bold text-ink">{{ $booking->kode_booking }}</span>
                                <x-status-badge :status="$booking->status_booking" />
                                @if ($booking->reschedule_count > 0)
                                    <span class="rounded-md bg-court-tint px-2 py-0.5 text-[11px] font-medium text-court">Jadwal diubah</span>
                                @endif
                                @if ($booking->refund)
                                    <span class="rounded-md bg-[#FEF3C7] px-2 py-0.5 text-[11px] font-medium text-[#B45309]">
                                        Refund {{ $booking->refund->status_refund }}
                                    </span>
                                @endif
                                @if ($booking->status_booking === 'selesai')
                                    @if ($booking->ulasan)
                                        <span class="num inline-flex items-center gap-1 rounded-md bg-canvas px-2 py-0.5 text-[11px] font-semibold text-ink ring-1 ring-hairline">
                                            <svg class="size-3 fill-[#F59E0B] text-[#F59E0B]" viewBox="0 0 24 24" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                            {{ $booking->ulasan->rating }}/5
                                        </span>
                                    @else
                                        <span class="rounded-md bg-[#FEF3C7] px-2 py-0.5 text-[11px] font-semibold text-[#B45309]">Belum diulas</span>
                                    @endif
                                @endif
                                @if ($booking->status_booking === 'menunggu_bayar' && $booking->batas_bayar)
                                    <span class="num text-[11px] font-medium text-[#B45309]">
                                        Batas bayar: {{ $booking->batas_bayar->translatedFormat('H:i') }} WIB
                                    </span>
                                @endif
                            </div>

                            <h2 class="truncate text-base font-semibold text-ink">
                                {{ $lapangan?->nama_lapangan ?? 'Lapangan' }}
                                <span class="font-normal text-ink-muted">· {{ $lapangan?->kategori?->nama_kategori ?? 'Olahraga' }}</span>
                            </h2>

                            @if ($first)
                                <p class="text-xs text-ink-secondary">
                                    {{ $first->tanggal_main->translatedFormat('l, d F Y') }} ·
                                    <span class="num font-medium text-ink">
                                        {{ substr((string) $first->jam_mulai, 0, 5) }}–{{ substr((string) ($last?->jam_selesai ?? $first->jam_selesai), 0, 5) }} WIB
                                    </span>
                                    ({{ $details->count() }} slot jam)
                                </p>
                            @endif

                            @if ($booking->status_booking === 'ditolak' && $booking->pembayaran?->catatan_admin)
                                <p class="text-xs font-medium text-[#B91C1C]">
                                    Alasan penolakan: {{ $booking->pembayaran->catatan_admin }}
                                </p>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-col items-start gap-2.5 sm:items-end">
                            <div class="sm:text-right">
                                <p class="text-[11px] text-ink-muted">Total tagihan</p>
                                <p class="num text-lg font-bold text-ink">{{ $rp($booking->total_bayar) }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if (in_array($booking->status_booking, ['terkonfirmasi', 'selesai'], true))
                                    <a href="{{ route('member.booking.pdf', $booking->kode_booking) }}" class="btn-ghost px-3 py-1.5 text-xs">
                                        <x-icon name="file-text" class="size-3.5" />
                                        Bukti PDF
                                    </a>
                                @endif
                                <a href="{{ route('member.booking.show', $booking->kode_booking) }}"
                                   class="{{ in_array($booking->status_booking, ['menunggu_bayar', 'ditolak'], true) ? 'btn-primary' : 'btn-dark' }} px-4 py-1.5 text-xs">
                                    {{ in_array($booking->status_booking, ['menunggu_bayar', 'ditolak'], true) ? 'Bayar / Upload bukti' : 'Detail' }}
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($bookings->hasPages())
                <div class="mt-6">
                    {{ $bookings->links() }}
                </div>
            @endif
        @else
            <div class="panel mt-6 p-8">
                <x-empty-state title="Belum ada transaksi booking"
                               description="{{ $status === 'semua' ? 'Kamu belum pernah memesan lapangan. Pilih lapangan dan jadwal bermainmu sekarang.' : 'Tidak ada booking dengan status ini.' }}">
                    <a href="{{ route('lapangan.index') }}" class="btn-primary">Cari lapangan</a>
                </x-empty-state>
            </div>
        @endif
    </section>
@endsection
