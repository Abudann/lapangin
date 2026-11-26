@extends('layouts.admin')

@section('eyebrow', 'Ringkasan operasional')
@section('title', 'Dashboard Admin')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $queueData = $queue->map(function ($pembayaran) {
            $booking = $pembayaran->booking;
            $firstDetail = $booking?->detailBookings->first();
            $lapanganNama = $firstDetail?->lapangan?->nama_lapangan ?? '—';
            $jadwalText = $firstDetail
                ? $firstDetail->tanggal_main->translatedFormat('d M') . ' · ' . substr((string) $firstDetail->jam_mulai, 0, 5) . '–' . substr((string) $firstDetail->jam_selesai, 0, 5)
                : '—';

            return [
                'id' => $pembayaran->id,
                'kode' => $booking?->kode_booking ?? '—',
                'member' => $booking?->member?->nama ?? '—',
                'lapangan' => $lapanganNama,
                'jadwal' => $jadwalText,
                'jenis' => $pembayaran->jenis_bayar === 'dp' ? 'DP 50%' : 'Lunas',
                'nominal' => (float) $pembayaran->jumlah_bayar,
                'metode' => $pembayaran->metode?->nama_metode ?? '—',
                'rekening' => $pembayaran->metode?->nomor_rekening ?? '',
                'masuk' => $pembayaran->tanggal_bayar?->diffForHumans() ?? 'Baru saja',
                'status' => $pembayaran->status_verifikasi,
                'bukti_url' => $pembayaran->buktiUrl(),
                'is_pdf' => $pembayaran->isPdfProof(),
                'verify_url' => route('admin.pembayaran.verify', $pembayaran),
            ];
        })->values()->all();
    @endphp

    <div x-data="{
        queue: @js($queueData),
        activeItem: null,
        get pendingCount() {
            return this.queue.filter((item) => item.status === 'menunggu').length;
        },
        openReview(item) {
            this.activeItem = item;
        }
    }" @keydown.escape.window="activeItem = null">

        {{-- 4 Kartu KPI --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kpi as $item)
                <div class="panel p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="eyebrow !text-[10px]">{{ $item['label'] }}</p>
                        @if ($item['trend'] === 'warn')
                            <span class="size-2 rounded-full bg-[#D97706]"></span>
                        @elseif ($item['trend'] === 'up')
                            <span class="size-2 rounded-full bg-[#16A34A]"></span>
                        @endif
                    </div>
                    <p class="num mt-2 text-2xl font-bold tracking-tight text-ink sm:text-[26px]">{{ $item['value'] }}</p>
                    <p @class([
                        'mt-1.5 text-xs',
                        'font-medium text-[#B45309]' => $item['trend'] === 'warn',
                        'text-[#15803D]' => $item['trend'] === 'up',
                        'text-ink-secondary' => $item['trend'] === 'flat',
                    ])>{{ $item['meta'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Antrean Verifikasi Pembayaran --}}
        <section class="panel mt-6 overflow-hidden">
            <div class="flex flex-col gap-2 border-b border-hairline px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold">Antrean verifikasi pembayaran</h2>
                    <p class="text-xs text-ink-secondary">Tinjau bukti transfer yang diunggah member sebelum slot dikonfirmasi.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-md bg-[#FEF3C7] px-2.5 py-1 text-xs font-medium text-[#B45309]">
                        <span class="size-1.5 rounded-full bg-[#D97706]"></span>
                        <span class="num font-semibold" x-text="pendingCount"></span> menunggu verifikasi
                    </span>
                    <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}" class="btn-link text-xs">
                        Lihat antrean
                    </a>
                </div>
            </div>

            @if (count($queueData) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                            <tr>
                                <th class="px-5 py-3 font-medium">Kode</th>
                                <th class="px-5 py-3 font-medium">Member</th>
                                <th class="px-5 py-3 font-medium">Lapangan &amp; jadwal</th>
                                <th class="px-5 py-3 font-medium">Jenis</th>
                                <th class="px-5 py-3 text-right font-medium">Nominal</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            <template x-for="item in queue" :key="item.kode">
                                <tr class="transition hover:bg-subtle/50">
                                    <td class="num whitespace-nowrap px-5 py-3.5 text-xs font-semibold text-ink" x-text="item.kode"></td>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-medium text-ink">
                                        <span x-text="item.member"></span>
                                        <span class="block text-xs font-normal text-ink-muted" x-text="item.masuk"></span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="block font-medium text-ink" x-text="item.lapangan"></span>
                                        <span class="block text-xs text-ink-secondary" x-text="item.jadwal"></span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-xs text-ink-secondary" x-text="item.jenis"></td>
                                    <td class="num whitespace-nowrap px-5 py-3.5 text-right font-semibold text-ink" x-text="window.formatRupiah(item.nominal)"></td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <span class="inline-flex items-center gap-1.5 rounded-md bg-[#FEF3C7] px-2 py-0.5 text-xs font-medium text-[#B45309]">
                                            <span class="size-1.5 rounded-full bg-[#D97706]"></span> Menunggu
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                        <button type="button" @click="openReview(item)" class="btn-ghost px-3 py-1.5 text-xs">
                                            Periksa
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6">
                    <x-empty-state title="Belum ada antrean verifikasi"
                                   description="Pembayaran yang diunggah member setelah checkout akan muncul di sini untuk diverifikasi." />
                </div>
            @endif
        </section>

        {{-- Bagian Bawah 2 Kolom --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            {{-- Kiri: Transaksi Booking Terbaru --}}
            <section class="panel overflow-hidden lg:col-span-7">
                <div class="flex items-center justify-between border-b border-hairline px-5 py-4">
                    <h2 class="text-base font-bold">Transaksi booking terbaru</h2>
                    <a href="{{ route('admin.booking.index') }}" class="btn-link text-xs">Lihat semua</a>
                </div>

                @if ($recentBookings->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                                <tr>
                                    <th class="px-4 py-3 font-medium">Kode</th>
                                    <th class="px-4 py-3 font-medium">Member &amp; lapangan</th>
                                    <th class="px-4 py-3 text-right font-medium">Total</th>
                                    <th class="px-4 py-3 text-right font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline">
                                @foreach ($recentBookings as $b)
                                    @php
                                        $firstField = $b->detailBookings->first()?->lapangan?->nama_lapangan ?? '—';
                                    @endphp
                                    <tr class="transition hover:bg-subtle/50">
                                        <td class="num whitespace-nowrap px-4 py-3 text-xs font-semibold">{{ $b->kode_booking }}</td>
                                        <td class="px-4 py-3">
                                            <span class="block font-medium text-ink">{{ $b->member?->nama ?? '—' }}</span>
                                            <span class="block text-xs text-ink-secondary">{{ $firstField }}</span>
                                        </td>
                                        <td class="num whitespace-nowrap px-4 py-3 text-right font-medium">{{ $rp($b->total_bayar) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right">
                                            <x-status-badge :status="$b->status_booking" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-6">
                        <x-empty-state title="Belum ada transaksi booking"
                                       description="Riwayat pemesanan terbaru dari member akan muncul secara otomatis di sini." />
                    </div>
                @endif
            </section>

            {{-- Kanan: Status Lapangan --}}
            <section class="panel overflow-hidden lg:col-span-5">
                <div class="flex items-center justify-between border-b border-hairline px-5 py-4">
                    <h2 class="text-base font-bold">Status lapangan</h2>
                    <a href="{{ route('admin.lapangan.index') }}" class="btn-link text-xs">Kelola lapangan</a>
                </div>

                @if ($lapangan->isNotEmpty())
                    <ul class="divide-y divide-hairline">
                        @foreach ($lapangan as $l)
                            <li class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.lapangan.edit', $l) }}" class="block truncate text-sm font-medium text-ink transition hover:text-court">
                                        {{ $l->nama_lapangan }}
                                    </a>
                                    <p class="truncate text-xs text-ink-secondary">
                                        {{ $l->kategori?->nama_kategori ?? '—' }} ·
                                        <span class="num">{{ $rp($l->harga_siang) }}–{{ $rp($l->harga_malam) }}</span>
                                    </p>
                                </div>
                                <x-status-badge :status="$l->status_aktif ? 'aktif' : 'perawatan'" />
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="p-6">
                        <x-empty-state title="Belum ada lapangan" description="Tambahkan lapangan pertama untuk mulai menerima reservasi.">
                            <a href="{{ route('admin.lapangan.create') }}" class="btn-primary text-xs">Tambah lapangan</a>
                        </x-empty-state>
                    </div>
                @endif
            </section>
        </div>

        {{-- Modal Pratinjau Bukti Transfer --}}
        <div x-show="activeItem !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="activeItem !== null" x-transition.opacity class="fixed inset-0 bg-ink/45" @click="activeItem = null"></div>

            <div x-show="activeItem !== null" x-transition.scale.95 class="panel relative z-10 w-full max-w-lg overflow-hidden shadow-panel">
                <div class="flex items-center justify-between border-b border-hairline px-5 py-4">
                    <div>
                        <p class="eyebrow !text-[10px]">Pratinjau pembayaran</p>
                        <h3 class="num text-base font-bold" x-text="activeItem?.kode"></h3>
                    </div>
                    <button type="button" @click="activeItem = null" class="rounded-lg p-1.5 text-ink-muted transition hover:bg-subtle hover:text-ink" aria-label="Tutup modal">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="space-y-4 p-5">
                    <dl class="grid grid-cols-2 gap-3 rounded-lg border border-hairline bg-canvas p-3.5 text-xs">
                        <div>
                            <dt class="text-ink-muted">Member</dt>
                            <dd class="mt-0.5 font-semibold text-ink" x-text="activeItem?.member"></dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Lapangan &amp; jadwal</dt>
                            <dd class="mt-0.5 font-semibold text-ink" x-text="activeItem ? activeItem.lapangan + ' (' + activeItem.jadwal + ')' : ''"></dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Metode &amp; jenis</dt>
                            <dd class="mt-0.5 font-semibold text-ink" x-text="activeItem ? activeItem.metode + ' · ' + activeItem.jenis : ''"></dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Nominal transfer</dt>
                            <dd class="num mt-0.5 font-bold text-ink" x-text="activeItem ? window.formatRupiah(activeItem.nominal) : ''"></dd>
                        </div>
                    </dl>
                    <div class="rounded-xl border border-hairline bg-canvas p-3">
                        <template x-if="activeItem?.bukti_url && !activeItem?.is_pdf">
                            <img :src="activeItem.bukti_url" alt="Bukti transfer" class="mx-auto max-h-56 rounded-lg object-contain">
                        </template>
                        <template x-if="activeItem?.bukti_url && activeItem?.is_pdf">
                            <a :href="activeItem.bukti_url" target="_blank" class="btn-ghost w-full text-xs">
                                <x-icon name="file-text" class="size-4" />
                                Buka dokumen PDF bukti transfer
                            </a>
                        </template>
                        <template x-if="!activeItem?.bukti_url">
                            <p class="py-4 text-center text-xs text-ink-muted">Pratinjau berkas tidak tersedia.</p>
                        </template>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-hairline bg-canvas px-5 py-3.5">
                    <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}" class="text-xs font-medium text-court hover:underline">
                        Buka halaman verifikasi lengkap
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="activeItem = null" class="btn-ghost">Tutup</button>
                        <template x-if="activeItem?.verify_url">
                            <form :action="activeItem.verify_url" method="POST">
                                @csrf
                                <input type="hidden" name="keputusan" value="diterima">
                                <button type="submit" class="btn-primary text-xs">
                                    <x-icon name="check" class="size-4" />
                                    Terima
                                </button>
                            </form>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
