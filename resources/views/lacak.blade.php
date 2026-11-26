@extends('layouts.app')

@section('title', 'Lacak Kode Booking')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    @endphp

    <section class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="eyebrow">Cek status reservasi</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Lacak kode booking</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
                Masukkan kode booking seperti <code class="font-mono text-ink">BK-20261119-A1B2</code> untuk memeriksa status jadwal dan konfirmasi pembayaran.
            </p>
        </div>

        <form action="{{ route('booking.track') }}" method="GET" class="panel mt-6 p-4 sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                    <input type="text" name="kode" value="{{ $kode }}" placeholder="Contoh: BK-20261119-XXXX"
                           class="field-input pl-10 font-mono text-sm uppercase tracking-wide" autofocus>
                </div>
                <button type="submit" class="btn-primary shrink-0 px-6 py-2.5">
                    Cek status
                </button>
            </div>
        </form>

        @if ($kode !== '' && ! $booking)
            <div class="panel mt-6 p-8">
                <x-empty-state title="Kode booking tidak ditemukan"
                               description="Pastikan kode yang kamu masukkan sudah sesuai format BK-YYYYMMDD-XXXX tanpa spasi tambahan.">
                    <a href="{{ route('lapangan.index') }}" class="btn-primary">Lihat katalog lapangan</a>
                </x-empty-state>
            </div>
        @elseif ($booking)
            @php
                $firstDetail = $booking->detailBookings->first();
                $lapangan = $firstDetail?->lapangan;
                $pembayaran = $booking->pembayaran;
            @endphp

            <article class="panel mt-6 overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline bg-canvas px-6 py-5">
                    <div>
                        <p class="eyebrow !text-[10px]">Kode reservasi</p>
                        <h2 class="num mt-0.5 text-xl font-bold text-ink">{{ $booking->kode_booking }}</h2>
                        <p class="mt-1 text-xs text-ink-secondary">
                            Dipesan pada {{ $booking->tanggal_booking?->translatedFormat('d F Y') ?? '—' }}
                        </p>
                    </div>
                    <x-status-badge :status="$booking->status_booking" />
                </div>

                <div class="grid gap-6 p-6 md:grid-cols-12">
                    <div class="space-y-5 md:col-span-7">
                        <div>
                            <p class="eyebrow !text-[10px]">Lapangan</p>
                            <p class="mt-1 text-base font-bold text-ink">{{ $lapangan?->nama_lapangan ?? '—' }}</p>
                            <p class="text-xs text-ink-secondary">
                                {{ $lapangan?->kategori?->nama_kategori ?? 'Olahraga' }} · {{ $lapangan?->lokasi ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="eyebrow !text-[10px]">Slot jam terdaftar</p>
                            <ul class="mt-2 divide-y divide-hairline rounded-xl border border-hairline">
                                @foreach ($booking->detailBookings->sortBy('jam_mulai') as $detail)
                                    <li class="flex items-center justify-between px-4 py-2.5 text-xs">
                                        <div>
                                            <span class="font-medium text-ink">{{ $detail->tanggal_main->translatedFormat('D, d M Y') }}</span>
                                            <span class="num ml-2 text-ink-secondary">{{ substr((string) $detail->jam_mulai, 0, 5) }}–{{ substr((string) $detail->jam_selesai, 0, 5) }} WIB</span>
                                        </div>
                                        <span class="num font-semibold text-ink">{{ $rp($detail->subtotal) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div class="space-y-4 rounded-xl border border-hairline bg-canvas p-4 md:col-span-5">
                        <p class="eyebrow !text-[10px]">Ringkasan tagihan</p>
                        <dl class="space-y-2 text-xs">
                            <div class="flex justify-between text-ink-secondary">
                                <dt>Total biaya</dt>
                                <dd class="num text-ink">{{ $rp($booking->total_biaya) }}</dd>
                            </div>
                            @if ((float) $booking->potongan_diskon > 0)
                                <div class="flex justify-between text-[#15803D]">
                                    <dt>Potongan promo</dt>
                                    <dd class="num">-{{ $rp($booking->potongan_diskon) }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between border-t border-hairline pt-2 text-sm font-bold text-ink">
                                <dt>Total tagihan</dt>
                                <dd class="num">{{ $rp($booking->total_bayar) }}</dd>
                            </div>
                        </dl>

                        <div class="border-t border-hairline pt-3 text-xs">
                            <p class="eyebrow !text-[10px]">Status pembayaran</p>
                            @if ($pembayaran)
                                <div class="mt-2 flex items-center justify-between">
                                    <span class="text-ink-secondary">{{ $pembayaran->metode?->nama_metode ?? 'Transfer' }} ({{ strtoupper($pembayaran->jenis_bayar) }})</span>
                                    <x-status-badge :status="$pembayaran->status_verifikasi" />
                                </div>
                                <p class="num mt-1 font-semibold text-ink">Nominal: {{ $rp($pembayaran->jumlah_bayar) }}</p>
                                @if ($pembayaran->status_verifikasi === 'ditolak' && $pembayaran->catatan_admin)
                                    <p class="mt-2 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[#B91C1C]">
                                        Catatan admin: {{ $pembayaran->catatan_admin }}
                                    </p>
                                @endif
                            @elseif ($booking->status_booking === 'menunggu_bayar' && $booking->batas_bayar)
                                <p class="mt-1.5 text-ink-secondary">
                                    Menunggu upload bukti transfer sebelum
                                    <strong class="num text-ink">{{ $booking->batas_bayar->translatedFormat('d M Y H:i') }} WIB</strong>.
                                </p>
                            @else
                                <p class="mt-1.5 text-ink-secondary">Belum ada bukti transfer tercatat.</p>
                            @endif
                        </div>

                        @if (auth()->check() && (int) auth()->id() === (int) $booking->member_id)
                            <div class="pt-2">
                                <a href="{{ route('member.booking.show', $booking->kode_booking) }}" class="btn-primary w-full text-xs">
                                    Kelola booking saya
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @else
            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="panel p-4">
                    <p class="num text-xs font-bold text-court">01 · Kode unik</p>
                    <p class="mt-1 text-xs leading-relaxed text-ink-secondary">Setiap transaksi mendapat kode unik saat checkout slot selesai disimpan.</p>
                </div>
                <div class="panel p-4">
                    <p class="num text-xs font-bold text-court">02 · Batas 60 menit</p>
                    <p class="mt-1 text-xs leading-relaxed text-ink-secondary">Slot otomatis dilepas kembali jika bukti transfer tidak diunggah tepat waktu.</p>
                </div>
                <div class="panel p-4">
                    <p class="num text-xs font-bold text-court">03 · Privasi terjaga</p>
                    <p class="mt-1 text-xs leading-relaxed text-ink-secondary">Halaman publik hanya menampilkan jadwal &amp; status tanpa data kontak pribadi.</p>
                </div>
            </div>
        @endif
    </section>
@endsection
