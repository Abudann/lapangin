@extends('layouts.admin')

@section('eyebrow', 'Transaksi')
@section('title', 'Permintaan Refund')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $tabs = [
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'semua' => 'Semua',
        ];
        $totalAll = array_sum($counts);

        $itemsData = $refunds->getCollection()->map(function ($refund) {
            $booking = $refund->booking;
            $first = $booking?->detailBookings->sortBy('jam_mulai')->first();
            $last = $booking?->detailBookings->sortBy('jam_mulai')->last();

            $jadwal = $first
                ? $first->tanggal_main->translatedFormat('d M Y') . ' · ' . substr((string) $first->jam_mulai, 0, 5) . '–' . substr((string) ($last?->jam_selesai ?? $first->jam_selesai), 0, 5)
                : '—';

            return [
                'id' => $refund->id,
                'kode' => $booking?->kode_booking ?? '—',
                'member' => $refund->member?->nama ?? '—',
                'member_telp' => $refund->member?->no_telp ?? '—',
                'lapangan' => $first?->lapangan?->nama_lapangan ?? '—',
                'jadwal' => $jadwal,
                'nominal' => (float) $refund->nominal_refund,
                'jenis_bayar' => $booking?->pembayaran?->jenis_bayar === 'dp' ? 'DP 50%' : 'Lunas (100%)',
                'bank' => $refund->bank_tujuan,
                'rekening' => $refund->nomor_rekening,
                'atas_nama' => $refund->atas_nama,
                'alasan' => $refund->alasan,
                'masuk' => $refund->created_at?->translatedFormat('d M Y H:i') ?? '—',
                'status' => $refund->status_refund,
                'catatan' => $refund->catatan_admin ?? '',
                'admin_nama' => $refund->admin?->nama ?? null,
                'bukti_url' => $refund->buktiUrl(),
                'is_pdf' => $refund->isPdfProof(),
                'process_url' => route('admin.refund.process', $refund),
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
                    <a href="{{ route('admin.refund.index', array_filter(['status' => $key, 'q' => $q])) }}"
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

            <form action="{{ route('admin.refund.index') }}" method="GET" class="flex gap-2 sm:w-80">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode, member, rekening…"
                           class="field-input py-2 pl-9 text-[13px]">
                </div>
                <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Cari</button>
            </form>
        </div>

        {{-- Tabel Antrean Refund --}}
        <section class="panel mt-5 overflow-hidden">
            @if ($refunds->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                            <tr>
                                <th class="px-5 py-3 font-medium">Kode booking</th>
                                <th class="px-5 py-3 font-medium">Member</th>
                                <th class="px-5 py-3 font-medium">Lapangan &amp; jadwal</th>
                                <th class="px-5 py-3 font-medium">Rekening tujuan</th>
                                <th class="px-5 py-3 text-right font-medium">Nominal refund</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            @foreach ($refunds as $item)
                                @php $row = $itemsData[$item->id]; @endphp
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
                                    <td class="px-5 py-3.5 text-xs">
                                        <p class="font-semibold text-ink">{{ $row['bank'] }} · <span class="num">{{ $row['rekening'] }}</span></p>
                                        <p class="text-ink-muted">a.n. {{ $row['atas_nama'] }}</p>
                                    </td>
                                    <td class="num whitespace-nowrap px-5 py-3.5 text-right font-semibold text-ink">
                                        {{ $rp($row['nominal']) }}
                                        <span class="block font-sans text-[10px] font-normal text-ink-muted">{{ $row['jenis_bayar'] }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <x-status-badge :status="$row['status']" />
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                        <button type="button" @click="openModal({{ $item->id }})"
                                                class="{{ $row['status'] === 'menunggu' ? 'btn-primary' : 'btn-ghost' }} px-3.5 py-1.5 text-xs">
                                            {{ $row['status'] === 'menunggu' ? 'Proses' : 'Detail' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($refunds->hasPages())
                    <div class="border-t border-hairline px-5 py-3.5">
                        {{ $refunds->links() }}
                    </div>
                @endif
            @else
                <div class="p-8">
                    <x-empty-state title="Tidak ada permintaan refund"
                                   description="{{ $status === 'menunggu' ? 'Seluruh pengajuan refund member sudah diproses.' : 'Belum ada data pengajuan refund yang cocok dengan filter.' }}" />
                </div>
            @endif
        </section>

        {{-- Modal Proses Refund --}}
        <div x-show="activeItem !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="activeItem !== null" x-transition.opacity class="fixed inset-0 bg-ink/45" @click="closeModal()"></div>

            <div x-show="activeItem !== null" x-transition.scale.95 class="panel relative z-10 max-h-[92vh] w-full max-w-2xl overflow-y-auto shadow-panel">
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-hairline bg-surface px-5 py-4">
                    <div>
                        <p class="eyebrow !text-[10px]">Peninjauan pengajuan refund</p>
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
                            <dt class="text-ink-muted">Nominal refund</dt>
                            <dd class="num mt-0.5 font-bold text-[#B91C1C]" x-text="activeItem ? window.formatRupiah(activeItem.nominal) : ''"></dd>
                        </div>
                        <div class="col-span-2 sm:col-span-3 border-t border-hairline pt-2.5">
                            <dt class="text-ink-muted">Tujuan transfer pengembalian</dt>
                            <dd class="mt-0.5 font-semibold text-ink" x-text="activeItem ? activeItem.bank + ' · ' + activeItem.rekening + ' (a.n. ' + activeItem.atas_nama + ')' : ''"></dd>
                        </div>
                        <div class="col-span-2 sm:col-span-3">
                            <dt class="text-ink-muted">Alasan member</dt>
                            <dd class="mt-0.5 text-ink" x-text="activeItem?.alasan"></dd>
                        </div>
                    </dl>

                    <template x-if="activeItem && activeItem.status !== 'menunggu'">
                        <div class="space-y-3 rounded-xl border border-hairline bg-canvas p-4 text-xs">
                            <p class="font-semibold text-ink">
                                Status: <span class="uppercase" x-text="activeItem.status"></span>
                                <span x-show="activeItem.admin_nama" x-text="' oleh ' + activeItem.admin_nama"></span>
                            </p>
                            <p x-show="activeItem.catatan" class="text-ink-secondary" x-text="'Catatan: ' + activeItem.catatan"></p>
                            <template x-if="activeItem.bukti_url">
                                <div class="pt-2">
                                    <a :href="activeItem.bukti_url" target="_blank" class="btn-ghost inline-flex text-xs">
                                        <x-icon name="file-text" class="size-4" />
                                        Lihat bukti transfer refund
                                    </a>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="activeItem && activeItem.status === 'menunggu'">
                        <div class="space-y-4 border-t border-hairline pt-4">
                            <form x-show="!rejectMode" :action="activeItem.process_url" method="POST" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-court-ring bg-court-tint/40 p-4">
                                @csrf
                                <input type="hidden" name="keputusan" value="disetujui">
                                <div>
                                    <label for="bukti_refund" class="block text-xs font-semibold text-ink">Bukti transfer refund (opsional · JPG/PNG/PDF, maks. 2 MB)</label>
                                    <input id="bukti_refund" name="bukti_refund" type="file" accept=".jpg,.jpeg,.png,.pdf"
                                           class="field-input mt-1.5 bg-white text-xs file:mr-3 file:rounded-md file:border-0 file:bg-court-tint file:px-3 file:py-1 file:text-xs file:font-semibold file:text-court">
                                </div>
                                <div>
                                    <label for="catatan_approve" class="block text-xs font-semibold text-ink">Catatan untuk member (opsional)</label>
                                    <input id="catatan_approve" name="catatan_admin" type="text" placeholder="Contoh: Dana sudah ditransfer ke rekening BCA."
                                           class="field-input mt-1 bg-white text-xs">
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <button type="button" @click="rejectMode = true"
                                            class="btn border border-[#FECACA] bg-[#FEF2F2] px-4 py-2 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]">
                                        Tolak refund
                                    </button>
                                    <button type="submit" class="btn-primary px-5 py-2 text-xs">
                                        <x-icon name="check" class="size-4" />
                                        Setujui refund &amp; batalkan booking
                                    </button>
                                </div>
                            </form>

                            <form x-show="rejectMode" x-cloak :action="activeItem.process_url" method="POST" class="space-y-3 rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4">
                                @csrf
                                <input type="hidden" name="keputusan" value="ditolak">
                                <div>
                                    <label for="catatan_reject_refund" class="block text-xs font-semibold text-[#991B1B]">Alasan penolakan (wajib diisi)</label>
                                    <textarea id="catatan_reject_refund" name="catatan_admin" x-model="catatan" rows="2" required
                                              placeholder="Contoh: Nomor rekening tujuan tidak sesuai dengan nama pemilik akun."
                                              class="field-input mt-1.5 bg-white text-xs"></textarea>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" @click="rejectMode = false" class="btn-ghost px-3 py-1.5 text-xs">Batal</button>
                                    <button type="submit" class="btn border border-[#B91C1C] bg-[#B91C1C] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#991B1B]">
                                        Konfirmasi tolak refund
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
