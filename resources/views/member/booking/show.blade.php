@extends('layouts.app')

@section('title', 'Detail Booking ' . $booking->kode_booking)

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $details = $booking->detailBookings->sortBy('jam_mulai')->values();
        $firstDetail = $details->first();
        $lapangan = $firstDetail?->lapangan;
        $pembayaran = $booking->pembayaran;
        $canUpload = in_array($booking->status_booking, ['menunggu_bayar', 'ditolak'], true)
            && ! ($booking->status_booking === 'menunggu_bayar' && $booking->batas_bayar?->isPast());
        $canCancel = in_array($booking->status_booking, ['menunggu_bayar', 'ditolak'], true);
        $canDownloadPdf = in_array($booking->status_booking, ['terkonfirmasi', 'selesai'], true);
        $deadlineIso = $booking->status_booking === 'menunggu_bayar' && $booking->batas_bayar
            ? $booking->batas_bayar->toIso8601String()
            : null;
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8"
             x-data="{
                 deadline: @js($deadlineIso),
                 statusBooking: @js($booking->status_booking),
                 secondsLeft: 0,
                 jenis: @js(old('jenis_bayar', $pembayaran?->jenis_bayar ?? 'lunas')),
                 totalBayar: {{ (float) $booking->total_bayar }},
                 copiedId: null,
                 previewUrl: null,
                 previewIsPdf: false,
                 fileName: '',
                 init() {
                     if (this.statusBooking === 'menunggu_bayar' && this.deadline) {
                         this.tick();
                         setInterval(() => this.tick(), 1000);
                     }
                 },
                 tick() {
                     const diff = Math.floor((Date.parse(this.deadline) - Date.now()) / 1000);
                     this.secondsLeft = Math.max(0, diff);
                 },
                 get formattedCountdown() {
                     const mins = Math.floor(this.secondsLeft / 60);
                     const secs = this.secondsLeft % 60;
                     return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                 },
                 get nominalBayar() {
                     return this.jenis === 'dp' ? Math.round(this.totalBayar * 0.5) : Math.round(this.totalBayar);
                 },
                 copyRekening(id, text) {
                     if (!navigator.clipboard) return;
                     navigator.clipboard.writeText(text);
                     this.copiedId = id;
                     setTimeout(() => { if (this.copiedId === id) this.copiedId = null; }, 1800);
                 },
                 handleFile(event) {
                     const file = event.target.files?.[0];
                     if (!file) {
                         this.previewUrl = null;
                         this.fileName = '';
                         this.previewIsPdf = false;
                         return;
                     }
                     this.fileName = file.name;
                     this.previewIsPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                     if (!this.previewIsPdf) {
                         const reader = new FileReader();
                         reader.onload = (e) => { this.previewUrl = e.target?.result || null; };
                         reader.readAsDataURL(file);
                     } else {
                         this.previewUrl = null;
                     }
                 }
             }">
        {{-- Breadcrumb --}}
        <nav class="mb-5 flex items-center gap-2 text-xs text-ink-muted">
            <a href="{{ route('member.booking.index') }}" class="transition hover:text-ink">Booking saya</a>
            <span>/</span>
            <span class="num font-medium text-ink">{{ $booking->kode_booking }}</span>
        </nav>

        {{-- Header --}}
        <div class="panel flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="num text-2xl font-bold tracking-tight text-ink">{{ $booking->kode_booking }}</h1>
                    <x-status-badge :status="$booking->status_booking" />
                </div>
                <p class="mt-1.5 text-xs text-ink-secondary">
                    Dibuat pada {{ $booking->tanggal_booking?->translatedFormat('l, d F Y') ?? '—' }}
                    @if ($booking->promo)
                        · Promo <span class="font-mono font-semibold text-court">{{ $booking->promo->kode_promo }}</span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($canDownloadPdf)
                    <a href="{{ route('member.booking.pdf', $booking->kode_booking) }}" class="btn-primary">
                        <x-icon name="file-text" class="size-4" />
                        Unduh Bukti PDF
                    </a>
                @endif

                @if ($canCancel)
                    <form action="{{ route('member.booking.cancel', $booking->kode_booking) }}" method="POST"
                          onsubmit="return confirm('Batalkan booking {{ $booking->kode_booking }}? Slot akan dilepaskan kembali.')">
                        @csrf
                        <button type="submit" class="btn border border-[#FECACA] bg-[#FEF2F2] px-4 py-2 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]">
                            Batalkan booking
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Banner Countdown / Rejection Note --}}
        @if ($booking->status_booking === 'menunggu_bayar' && $booking->batas_bayar)
            <div class="mt-4 flex flex-col justify-between gap-2 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-5 py-3.5 text-xs text-[#92400E] sm:flex-row sm:items-center">
                <div>
                    <strong>Tenggat pembayaran aktif.</strong>
                    Unggah bukti transfer sebelum <span class="num font-semibold">{{ $booking->batas_bayar->translatedFormat('d M Y, H:i') }} WIB</span>
                    agar slot tidak otomatis dilepas.
                </div>
                <div class="num shrink-0 rounded-lg bg-white px-3 py-1.5 text-sm font-bold text-[#B45309] ring-1 ring-[#FDE68A]">
                    <span x-show="secondsLeft > 0">Sisa waktu: <span x-text="formattedCountdown"></span></span>
                    <span x-show="secondsLeft === 0" x-cloak>Waktu habis — muat ulang halaman</span>
                </div>
            </div>
        @endif

        @if ($booking->status_booking === 'ditolak' && $pembayaran?->catatan_admin)
            <div class="mt-4 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-5 py-4 text-xs text-[#991B1B]">
                <p class="font-bold">Bukti pembayaran sebelumnya ditolak admin</p>
                <p class="mt-1">Catatan admin: {{ $pembayaran->catatan_admin }}</p>
                <p class="mt-1 text-[#B91C1C]">Silakan unggah ulang bukti transfer yang sesuai melalui formulir di sebelah kanan.</p>
            </div>
        @endif

        {{-- Konten Utama 2 Kolom --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Kolom Kiri: Venue, Slot & Rincian Biaya --}}
            <div class="space-y-6 lg:col-span-7">
                <section class="panel p-6">
                    <p class="eyebrow !text-[10px]">Informasi lapangan</p>
                    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-ink">{{ $lapangan?->nama_lapangan ?? '—' }}</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                {{ $lapangan?->kategori?->nama_kategori ?? 'Olahraga' }} · {{ $lapangan?->lokasi ?? '—' }}
                            </p>
                        </div>
                        @if ($lapangan)
                            <a href="{{ route('lapangan.show', $lapangan->slug) }}" class="btn-ghost px-3 py-1.5 text-xs">
                                Lihat profil lapangan
                            </a>
                        @endif
                    </div>

                    <div class="mt-5 overflow-hidden rounded-xl border border-hairline">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-hairline bg-canvas text-ink-secondary">
                                <tr>
                                    <th class="px-4 py-2.5 font-medium">Tanggal main</th>
                                    <th class="px-4 py-2.5 font-medium">Sesi jam</th>
                                    <th class="px-4 py-2.5 text-center font-medium">Durasi</th>
                                    <th class="px-4 py-2.5 text-right font-medium">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline">
                                @foreach ($details as $detail)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-ink">{{ $detail->tanggal_main->translatedFormat('D, d M Y') }}</td>
                                        <td class="num px-4 py-3 text-ink-secondary">
                                            {{ substr((string) $detail->jam_mulai, 0, 5) }}–{{ substr((string) $detail->jam_selesai, 0, 5) }} WIB
                                        </td>
                                        <td class="num px-4 py-3 text-center text-ink-secondary">{{ $detail->durasi_jam }} jam</td>
                                        <td class="num px-4 py-3 text-right font-semibold text-ink">{{ $rp($detail->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <dl class="mt-5 space-y-2 border-t border-hairline pt-4 text-sm">
                        <div class="flex justify-between text-ink-secondary">
                            <dt>Subtotal ({{ $details->count() }} jam)</dt>
                            <dd class="num font-medium text-ink">{{ $rp($booking->total_biaya) }}</dd>
                        </div>
                        @if ((float) $booking->potongan_diskon > 0)
                            <div class="flex justify-between text-[#15803D]">
                                <dt>Potongan promo</dt>
                                <dd class="num font-medium">-{{ $rp($booking->potongan_diskon) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-hairline pt-2.5 text-base font-bold text-ink">
                            <dt>Total bayar</dt>
                            <dd class="num">{{ $rp($booking->total_bayar) }}</dd>
                        </div>
                        <div class="flex justify-between text-xs text-ink-muted">
                            <dt>Opsi DP 50%</dt>
                            <dd class="num">{{ $rp((float) $booking->total_bayar * 0.5) }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            {{-- Kolom Kanan: Instruksi & Form Pembayaran / Status Pembayaran --}}
            <aside class="space-y-6 lg:col-span-5">
                @if ($canUpload)
                    <section class="panel p-6">
                        <p class="eyebrow !text-[10px]">Langkah pembayaran</p>
                        <h2 class="mt-1 text-lg font-bold text-ink">
                            {{ $booking->status_booking === 'ditolak' ? 'Unggah ulang bukti bayar' : 'Upload bukti transfer' }}
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                            Transfer sesuai nominal pilihan ke salah satu rekening resmi berikut, lalu unggah bukti transfernya.
                        </p>

                        {{-- Daftar Rekening Tujuan --}}
                        <div class="mt-4 space-y-2.5">
                            @forelse ($metodes as $metode)
                                <div class="flex items-center justify-between gap-3 rounded-xl border border-hairline bg-canvas px-3.5 py-2.5">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-ink">{{ $metode->nama_metode }}</p>
                                        <p class="num mt-0.5 text-xs font-semibold text-court">{{ $metode->nomor_rekening }}</p>
                                        <p class="truncate text-[11px] text-ink-muted">a.n. {{ $metode->atas_nama }}</p>
                                    </div>
                                    <button type="button"
                                            @click="copyRekening({{ $metode->id }}, @js($metode->nomor_rekening))"
                                            class="btn-ghost shrink-0 px-2.5 py-1 text-[11px]">
                                        <span x-show="copiedId !== {{ $metode->id }}">Salin</span>
                                        <span x-show="copiedId === {{ $metode->id }}" x-cloak class="font-semibold text-court">Tersalin</span>
                                    </button>
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-hairline p-3 text-xs text-ink-muted">
                                    Belum ada rekening pembayaran aktif. Hubungi admin.
                                </p>
                            @endforelse
                        </div>

                        <form action="{{ route('member.pembayaran.store', $booking->kode_booking) }}"
                              method="POST"
                              enctype="multipart/form-data"
                              class="mt-5 space-y-4 border-t border-hairline pt-4">
                            @csrf

                            <div>
                                <label class="field-label text-xs">Jenis pembayaran</label>
                                <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                                    <label class="cursor-pointer rounded-xl border p-3 transition"
                                           :class="jenis === 'lunas' ? 'border-court bg-court-tint/60' : 'border-hairline bg-surface hover:border-ink/25'">
                                        <input type="radio" name="jenis_bayar" value="lunas" x-model="jenis" class="sr-only">
                                        <span class="block text-xs font-bold text-ink">Lunas (100%)</span>
                                        <span class="num mt-0.5 block text-xs font-semibold text-court">{{ $rp($booking->total_bayar) }}</span>
                                    </label>
                                    <label class="cursor-pointer rounded-xl border p-3 transition"
                                           :class="jenis === 'dp' ? 'border-court bg-court-tint/60' : 'border-hairline bg-surface hover:border-ink/25'">
                                        <input type="radio" name="jenis_bayar" value="dp" x-model="jenis" class="sr-only">
                                        <span class="block text-xs font-bold text-ink">DP (50%)</span>
                                        <span class="num mt-0.5 block text-xs font-semibold text-court">{{ $rp((float) $booking->total_bayar * 0.5) }}</span>
                                    </label>
                                </div>
                                @error('jenis_bayar')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="metode_id" class="field-label text-xs">Tujuan transfer</label>
                                <select id="metode_id" name="metode_id" required class="field-input mt-1">
                                    <option value="">Pilih rekening tujuan…</option>
                                    @foreach ($metodes as $metode)
                                        <option value="{{ $metode->id }}" @selected((int) old('metode_id', $pembayaran?->metode_id) === $metode->id)>
                                            {{ $metode->nama_metode }} — {{ $metode->nomor_rekening }} (a.n. {{ $metode->atas_nama }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('metode_id')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="rounded-xl bg-canvas px-3.5 py-2.5 text-xs">
                                <span class="text-ink-secondary">Nominal wajib ditransfer:</span>
                                <strong class="num ml-1 text-sm text-ink" x-text="window.formatRupiah(nominalBayar)"></strong>
                            </div>

                            <div>
                                <label for="bukti_transfer" class="field-label text-xs">File bukti transfer (JPG/PNG/PDF, maks. 2 MB)</label>
                                <input id="bukti_transfer" name="bukti_transfer" type="file"
                                       accept=".jpg,.jpeg,.png,.pdf" required
                                       @change="handleFile($event)"
                                       class="field-input mt-1 file:mr-3 file:rounded-md file:border-0 file:bg-court-tint file:px-3 file:py-1 file:text-xs file:font-semibold file:text-court">
                                @error('bukti_transfer')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror

                                <div x-show="previewUrl" x-cloak class="mt-3 overflow-hidden rounded-xl border border-hairline bg-canvas p-2">
                                    <img :src="previewUrl" alt="Pratinjau bukti transfer" class="max-h-52 w-full rounded-lg object-contain">
                                </div>
                                <p x-show="previewIsPdf && fileName" x-cloak class="mt-2 rounded-lg bg-canvas px-3 py-2 font-mono text-xs text-ink">
                                    File PDF siap diunggah: <span x-text="fileName"></span>
                                </p>
                            </div>

                            <button type="submit" class="btn-primary w-full py-2.5" @disabled($metodes->isEmpty())>
                                Kirim bukti pembayaran
                            </button>
                        </form>
                    </section>
                @else
                    <section class="panel p-6">
                        <p class="eyebrow !text-[10px]">Informasi pembayaran</p>
                        <h2 class="mt-1 text-lg font-bold text-ink">Riwayat pembayaran</h2>

                        @if ($pembayaran)
                            <dl class="mt-4 space-y-2.5 text-xs">
                                <div class="flex justify-between">
                                    <dt class="text-ink-secondary">Status verifikasi</dt>
                                    <dd><x-status-badge :status="$pembayaran->status_verifikasi" /></dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-ink-secondary">Metode transfer</dt>
                                    <dd class="font-semibold text-ink">{{ $pembayaran->metode?->nama_metode ?? '—' }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-ink-secondary">Jenis pembayaran</dt>
                                    <dd class="font-semibold text-ink">{{ $pembayaran->jenis_bayar === 'dp' ? 'DP 50%' : 'Lunas (100%)' }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-ink-secondary">Nominal transfer</dt>
                                    <dd class="num font-bold text-ink">{{ $rp($pembayaran->jumlah_bayar) }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-ink-secondary">Waktu unggah</dt>
                                    <dd class="num text-ink">{{ $pembayaran->tanggal_bayar?->translatedFormat('d M Y H:i') ?? '—' }} WIB</dd>
                                </div>
                                @if ($pembayaran->jenis_bayar === 'dp' && $booking->status_booking === 'terkonfirmasi')
                                    <div class="flex justify-between border-t border-hairline pt-2 text-[#B45309]">
                                        <dt>Sisa pelunasan di venue</dt>
                                        <dd class="num font-bold">{{ $rp(max(0, (float) $booking->total_bayar - (float) $pembayaran->jumlah_bayar)) }}</dd>
                                    </div>
                                @endif
                            </dl>

                            @if ($pembayaran->buktiUrl())
                                <div class="mt-4 border-t border-hairline pt-4">
                                    <p class="mb-2 text-xs font-medium text-ink-secondary">Bukti terunggah</p>
                                    @if ($pembayaran->isPdfProof())
                                        <a href="{{ $pembayaran->buktiUrl() }}" target="_blank" class="btn-ghost w-full text-xs">
                                            <x-icon name="file-text" class="size-4" />
                                            Buka dokumen PDF bukti bayar
                                        </a>
                                    @else
                                        <a href="{{ $pembayaran->buktiUrl() }}" target="_blank" class="block overflow-hidden rounded-xl border border-hairline bg-canvas p-2">
                                            <img src="{{ $pembayaran->buktiUrl() }}" alt="Bukti transfer {{ $booking->kode_booking }}"
                                                 class="max-h-56 w-full rounded-lg object-contain">
                                        </a>
                                    @endif
                                </div>
                            @endif
                        @else
                            <div class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-xs text-ink-secondary">
                                @if ($booking->status_booking === 'dibatalkan')
                                    Booking ini telah dibatalkan oleh pemesan. Slot jadwal telah dibuka kembali.
                                @elseif ($booking->status_booking === 'kedaluwarsa')
                                    Batas waktu pembayaran 60 menit telah habis sehingga transaksi ini kedaluwarsa secara otomatis.
                                @else
                                    Belum ada data pembayaran yang diunggah.
                                @endif
                            </div>
                        @endif
                    </section>
                @endif
            </aside>
        </div>
    </section>
@endsection
