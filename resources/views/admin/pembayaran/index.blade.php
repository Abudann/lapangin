@extends('layouts.admin')

@section('eyebrow', 'Transaksi')
@section('title', 'Verifikasi Pembayaran')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $tabs = [
            'menunggu' => 'Menunggu',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'semua' => 'Semua',
        ];
        $totalAll = array_sum($counts);

        $itemsData = $pembayarans->getCollection()->map(function ($pembayaran) {
            $booking = $pembayaran->booking;
            $first = $booking?->detailBookings->sortBy('jam_mulai')->first();
            $last = $booking?->detailBookings->sortBy('jam_mulai')->last();

            $jadwal = $first
                ? $first->tanggal_main->translatedFormat('d M Y') . ' · ' . substr((string) $first->jam_mulai, 0, 5) . '–' . substr((string) ($last?->jam_selesai ?? $first->jam_selesai), 0, 5)
                : '—';

            return [
                'id' => $pembayaran->id,
                'kode' => $booking?->kode_booking ?? '—',
                'member' => $booking?->member?->nama ?? '—',
                'member_telp' => $booking?->member?->no_telp ?? '—',
                'lapangan' => $first?->lapangan?->nama_lapangan ?? '—',
                'jadwal' => $jadwal,
                'jenis' => $pembayaran->jenis_bayar === 'dp' ? 'DP 50%' : 'Lunas (100%)',
                'nominal' => (float) $pembayaran->jumlah_bayar,
                'total_tagihan' => (float) ($booking?->total_bayar ?? 0),
                'metode' => $pembayaran->metode?->nama_metode ?? '—',
                'rekening' => $pembayaran->metode?->nomor_rekening ?? '',
                'masuk' => $pembayaran->tanggal_bayar?->translatedFormat('d M Y H:i') ?? '—',
                'status' => $pembayaran->status_verifikasi,
                'catatan' => $pembayaran->catatan_admin ?? '',
                'admin_nama' => $pembayaran->admin?->nama ?? null,
                'bukti_url' => $pembayaran->buktiUrl(),
                'is_pdf' => $pembayaran->isPdfProof(),
                'verify_url' => route('admin.pembayaran.verify', $pembayaran),
            ];
        })->keyBy('id')->all();
    @endphp

    <div x-data="{
        items: @js($itemsData),
        activeItem: null,
        rejectMode: false,
        catatan: '',
        openModal(id) {
            this.activeItem = this.items[id] || null;
            this.rejectMode = false;
            this.catatan = '';
        },
        closeModal() {
            this.activeItem = null;
            this.rejectMode = false;
            this.catatan = '';
        }
    }" @keydown.escape.window="closeModal()">

        {{-- Filter Bar --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($tabs as $key => $label)
                    @php
                        $count = $key === 'semua' ? $totalAll : ($counts[$key] ?? 0);
                        $active = $status === $key;
                    @endphp
                    <a href="{{ route('admin.pembayaran.index', array_filter(['status' => $key, 'q' => $q])) }}"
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

            <form action="{{ route('admin.pembayaran.index') }}" method="GET" class="flex gap-2 sm:w-80">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode booking / member…"
                           class="field-input py-2 pl-9 text-[13px]">
                </div>
                <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Cari</button>
            </form>
        </div>

        {{-- Tabel Antrean Pembayaran --}}
        <section class="panel mt-5 overflow-hidden">
            @if ($pembayarans->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                            <tr>
                                <th class="px-5 py-3 font-medium">Kode booking</th>
                                <th class="px-5 py-3 font-medium">Member</th>
                                <th class="px-5 py-3 font-medium">Lapangan &amp; jadwal</th>
                                <th class="px-5 py-3 font-medium">Metode / jenis</th>
                                <th class="px-5 py-3 text-right font-medium">Nominal</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            @foreach ($pembayarans as $item)
                                @php
                                    $row = $itemsData[$item->id];
                                @endphp
                                <tr class="transition hover:bg-subtle/50">
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <span class="num font-semibold text-ink">{{ $row['kode'] }}</span>
                                        <p class="num text-[11px] text-ink-muted">{{ $row['masuk'] }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-ink">{{ $row['member'] }}</p>
                                        <p class="num text-xs text-ink-muted">{{ $row['member_telp'] }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-ink">{{ $row['lapangan'] }}</p>
                                        <p class="num text-xs text-ink-secondary">{{ $row['jadwal'] }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                                        <p class="font-medium text-ink">{{ $row['metode'] }}</p>
                                        <p class="text-ink-muted">{{ $row['jenis'] }}</p>
                                    </td>
                                    <td class="num whitespace-nowrap px-5 py-3.5 text-right font-semibold text-ink">
                                        {{ $rp($row['nominal']) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <x-status-badge :status="$row['status']" />
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                        <button type="button" @click="openModal({{ $item->id }})"
                                                class="{{ $row['status'] === 'menunggu' ? 'btn-primary' : 'btn-ghost' }} px-3.5 py-1.5 text-xs">
                                            {{ $row['status'] === 'menunggu' ? 'Verifikasi' : 'Detail bukti' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($pembayarans->hasPages())
                    <div class="border-t border-hairline px-5 py-3.5">
                        {{ $pembayarans->links() }}
                    </div>
                @endif
            @else
                <div class="p-8">
                    <x-empty-state title="Tidak ada data pembayaran"
                                   description="{{ $status === 'menunggu' ? 'Seluruh bukti pembayaran yang masuk sudah ditinjau.' : 'Belum ada data pembayaran yang cocok dengan filter.' }}" />
                </div>
            @endif
        </section>

        {{-- Modal Verifikasi & Pratinjau Bukti --}}
        <div x-show="activeItem !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="activeItem !== null" x-transition.opacity class="fixed inset-0 bg-ink/45" @click="closeModal()"></div>

            <div x-show="activeItem !== null" x-transition.scale.95 class="panel relative z-10 max-h-[92vh] w-full max-w-2xl overflow-y-auto shadow-panel">
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-hairline bg-surface px-5 py-4">
                    <div>
                        <p class="eyebrow !text-[10px]">Tinjauan bukti pembayaran</p>
                        <h3 class="num text-base font-bold" x-text="activeItem?.kode"></h3>
                    </div>
                    <button type="button" @click="closeModal()" class="rounded-lg p-1.5 text-ink-muted transition hover:bg-subtle hover:text-ink" aria-label="Tutup modal">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="space-y-4 p-5">
                    <dl class="grid grid-cols-2 gap-3 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:grid-cols-3">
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
                            <dt class="text-ink-muted">Nominal ditransfer</dt>
                            <dd class="num mt-0.5 font-bold text-court" x-text="activeItem ? window.formatRupiah(activeItem.nominal) : ''"></dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Total tagihan</dt>
                            <dd class="num mt-0.5 font-semibold text-ink" x-text="activeItem ? window.formatRupiah(activeItem.total_tagihan) : ''"></dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Diunggah</dt>
                            <dd class="num mt-0.5 text-ink" x-text="activeItem?.masuk"></dd>
                        </div>
                    </dl>

                    {{-- Pratinjau File Bukti --}}
                    <div class="rounded-xl border border-hairline bg-canvas p-3">
                        <div class="mb-2 flex items-center justify-between text-xs">
                            <span class="font-medium text-ink-secondary">Bukti transfer terlampir</span>
                            <template x-if="activeItem?.bukti_url">
                                <a :href="activeItem.bukti_url" target="_blank" class="font-medium text-court hover:underline">Buka di tab baru</a>
                            </template>
                        </div>

                        <template x-if="activeItem?.bukti_url && !activeItem?.is_pdf">
                            <img :src="activeItem.bukti_url" alt="Bukti transfer" class="mx-auto max-h-72 rounded-lg object-contain">
                        </template>

                        <template x-if="activeItem?.bukti_url && activeItem?.is_pdf">
                            <div class="rounded-lg border border-dashed border-hairline bg-surface p-5 text-center text-xs">
                                <p class="font-medium text-ink">Bukti transfer berformat dokumen PDF.</p>
                                <a :href="activeItem.bukti_url" target="_blank" class="btn-primary mt-3 inline-flex text-xs">
                                    <x-icon name="file-text" class="size-4" />
                                    Buka dokumen PDF
                                </a>
                            </div>
                        </template>

                        <template x-if="!activeItem?.bukti_url">
                            <p class="py-6 text-center text-xs text-ink-muted">Berkas bukti transfer tidak tersedia.</p>
                        </template>
                    </div>

                    {{-- Riwayat jika sudah diverifikasi --}}
                    <template x-if="activeItem && activeItem.status !== 'menunggu'">
                        <div class="rounded-xl border border-hairline bg-canvas p-4 text-xs">
                            <p class="font-semibold text-ink">
                                Status: <span class="uppercase" x-text="activeItem.status"></span>
                                <span x-show="activeItem.admin_nama" x-text="' oleh ' + activeItem.admin_nama"></span>
                            </p>
                            <p x-show="activeItem.catatan" class="mt-1 text-ink-secondary" x-text="'Catatan: ' + activeItem.catatan"></p>
                        </div>
                    </template>

                    {{-- Aksi Verifikasi --}}
                    <template x-if="activeItem && activeItem.status === 'menunggu'">
                        <div class="space-y-3 border-t border-hairline pt-4">
                            <div x-show="!rejectMode" class="flex flex-wrap items-center justify-end gap-2.5">
                                <button type="button" @click="rejectMode = true"
                                        class="btn border border-[#FECACA] bg-[#FEF2F2] px-4 py-2 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]">
                                    Tolak bukti
                                </button>

                                <form :action="activeItem.verify_url" method="POST">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="diterima">
                                    <button type="submit" class="btn-primary px-5 py-2 text-xs">
                                        <x-icon name="check" class="size-4" />
                                        Terima &amp; konfirmasi booking
                                    </button>
                                </form>
                            </div>

                            <form x-show="rejectMode" x-cloak :action="activeItem.verify_url" method="POST" class="space-y-3 rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4">
                                @csrf
                                <input type="hidden" name="keputusan" value="ditolak">
                                <div>
                                    <label for="catatan_admin" class="block text-xs font-semibold text-[#991B1B]">Alasan penolakan (wajib diisi)</label>
                                    <textarea id="catatan_admin" name="catatan_admin" x-model="catatan" rows="2" required
                                              placeholder="Contoh: Nominal transfer kurang dari DP 50% atau gambar bukti buram."
                                              class="field-input mt-1.5 bg-white text-xs"></textarea>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" @click="rejectMode = false" class="btn-ghost px-3 py-1.5 text-xs">Batal</button>
                                    <button type="submit" class="btn border border-[#B91C1C] bg-[#B91C1C] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#991B1B]">
                                        Konfirmasi tolak
                                    </button>
                                </div>
                            </form>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
@endsection
