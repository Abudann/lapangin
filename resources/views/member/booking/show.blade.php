@extends('layouts.app')

@section('title', 'Detail Booking ' . $booking->kode_booking)

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $details = $booking->detailBookings->sortBy('jam_mulai')->values();
        $firstDetail = $details->first();
        $lapangan = $firstDetail?->lapangan;
        $pembayaran = $booking->pembayaran;
        $refund = $booking->refund;
        $ulasan = $booking->ulasan;
        $canUpload = in_array($booking->status_booking, ['menunggu_bayar', 'ditolak'], true)
            && ! ($booking->status_booking === 'menunggu_bayar' && $booking->batas_bayar?->isPast());
        $canCancel = in_array($booking->status_booking, ['menunggu_bayar', 'ditolak'], true);
        $canDownloadPdf = in_array($booking->status_booking, ['terkonfirmasi', 'selesai'], true);
        $canReschedule = (bool) ($rescheduleCheck['allowed'] ?? false);
        $canRefund = (bool) ($refundCheck['allowed'] ?? false);
        $openRefundFormOnError = $errors->hasAny(['bank_tujuan', 'nomor_rekening', 'atas_nama', 'alasan']);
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
                 showRefundForm: @js($openRefundFormOnError),
                 reviewRating: {{ (int) old('rating', 5) }},
                 reviewHover: 0,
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

                @if ($canReschedule)
                    <a href="{{ route('member.booking.reschedule.form', $booking->kode_booking) }}" class="btn-ghost text-xs">
                        <x-icon name="refresh-cw" class="size-4" />
                        Ubah jadwal
                    </a>
                @endif

                @if ($canRefund)
                    <button type="button" @click="showRefundForm = !showRefundForm"
                            class="btn border border-[#FECACA] bg-[#FEF2F2] px-4 py-2 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]">
                        <x-icon name="rotate-ccw" class="size-4" />
                        {{ $refund?->status_refund === 'ditolak' ? 'Ajukan ulang refund' : 'Ajukan refund' }}
                    </button>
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

        {{-- Info kebijakan H-2 untuk booking terkonfirmasi --}}
        @if ($booking->status_booking === 'terkonfirmasi' && (! $canRefund || ! $canReschedule))
            <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-hairline bg-canvas px-4 py-3 text-xs text-ink-secondary">
                <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-ink-muted" />
                <div class="space-y-0.5">
                    @if ($daysUntilPlay !== null && $daysUntilPlay < 3)
                        <p><strong class="text-ink">Batas H-2 tercapai.</strong> Perubahan jadwal dan pengajuan refund hanya dapat dilakukan maksimal H-3 sebelum tanggal bermain.</p>
                    @else
                        @if (! $canReschedule && ! empty($rescheduleCheck['reason']))
                            <p>{{ $rescheduleCheck['reason'] }}</p>
                        @endif
                        @if (! $canRefund && ! empty($refundCheck['reason']))
                            <p>{{ $refundCheck['reason'] }}</p>
                        @endif
                    @endif
                </div>
            </div>
        @endif

        {{-- Riwayat perubahan jadwal jika pernah reschedule --}}
        @if ($booking->reschedule_count > 0 && $booking->jadwal_sebelumnya)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-court-ring bg-court-tint/60 px-5 py-3 text-xs text-court-hover">
                <div>
                    <strong>Jadwal telah diubah (1/1).</strong>
                    Jadwal sebelumnya: <span class="num font-medium">{{ $booking->jadwal_sebelumnya }}</span>
                </div>
                @if ($booking->rescheduled_at)
                    <span class="num text-[11px] opacity-80">Diubah {{ $booking->rescheduled_at->translatedFormat('d M Y, H:i') }} WIB</span>
                @endif
            </div>
        @endif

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

                {{-- Form Pengajuan Refund (tampil saat tombol Ajukan Refund diklik & masih sebelum H-2) --}}
                @if ($canRefund)
                    <section x-show="showRefundForm" x-cloak class="panel border-[#FECACA] p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="eyebrow !text-[10px] !text-[#B91C1C]">Pengajuan pengembalian dana</p>
                                <h2 class="mt-1 text-lg font-bold text-ink">Formulir refund (100% dari nominal terbayar)</h2>
                                <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                    Dana yang akan dikembalikan sebesar <strong class="num text-ink">{{ $rp($pembayaran?->jumlah_bayar ?? 0) }}</strong>.
                                    Pengajuan akan ditinjau admin terlebih dahulu; setelah disetujui, booking dibatalkan dan slot dibuka kembali.
                                </p>
                            </div>
                            <button type="button" @click="showRefundForm = false" class="rounded-lg p-1.5 text-ink-muted hover:bg-subtle hover:text-ink" aria-label="Tutup form refund">
                                <x-icon name="x" class="size-4" />
                            </button>
                        </div>

                        <form action="{{ route('member.refund.store', $booking->kode_booking) }}" method="POST" class="mt-4 space-y-4 border-t border-hairline pt-4">
                            @csrf
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="bank_tujuan" class="field-label text-xs">Bank / E-Wallet tujuan</label>
                                    <input id="bank_tujuan" name="bank_tujuan" type="text" required
                                           value="{{ old('bank_tujuan', $refund?->bank_tujuan) }}"
                                           placeholder="Contoh: BCA / BRI / GoPay / DANA"
                                           class="field-input mt-1 text-xs">
                                    @error('bank_tujuan') <p class="field-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="nomor_rekening" class="field-label text-xs">Nomor rekening / HP</label>
                                    <input id="nomor_rekening" name="nomor_rekening" type="text" required
                                           value="{{ old('nomor_rekening', $refund?->nomor_rekening) }}"
                                           placeholder="Contoh: 1234567890"
                                           class="field-input num mt-1 text-xs">
                                    @error('nomor_rekening') <p class="field-error">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label for="atas_nama" class="field-label text-xs">Nama pemilik rekening</label>
                                <input id="atas_nama" name="atas_nama" type="text" required
                                       value="{{ old('atas_nama', $refund?->atas_nama ?? auth()->user()->nama) }}"
                                       class="field-input mt-1 text-xs">
                                @error('atas_nama') <p class="field-error">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="alasan" class="field-label text-xs">Alasan pengajuan refund</label>
                                <textarea id="alasan" name="alasan" rows="2" required
                                          placeholder="Contoh: Tim batal bertanding karena ada jadwal mendadak."
                                          class="field-input mt-1 text-xs">{{ old('alasan', $refund?->alasan) }}</textarea>
                                @error('alasan') <p class="field-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <button type="button" @click="showRefundForm = false" class="btn-ghost px-4 py-2 text-xs">Batal</button>
                                <button type="submit" class="btn border border-[#B91C1C] bg-[#B91C1C] px-4 py-2 text-xs font-semibold text-white hover:bg-[#991B1B]">
                                    Kirim pengajuan refund
                                </button>
                            </div>
                        </form>
                    </section>
                @endif

                {{-- Kartu Status Refund (jika pernah mengajukan refund) --}}
                @if ($refund)
                    <section class="panel p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="eyebrow !text-[10px]">Status pengembalian dana</p>
                                <h2 class="mt-0.5 text-base font-bold text-ink">Riwayat pengajuan refund</h2>
                            </div>
                            <x-status-badge :status="$refund->status_refund" />
                        </div>

                        <dl class="mt-4 grid gap-3 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:grid-cols-2">
                            <div>
                                <dt class="text-ink-muted">Nominal refund</dt>
                                <dd class="num mt-0.5 text-sm font-bold text-ink">{{ $rp($refund->nominal_refund) }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-muted">Rekening tujuan</dt>
                                <dd class="mt-0.5 font-semibold text-ink">{{ $refund->bank_tujuan }} · <span class="num">{{ $refund->nomor_rekening }}</span></dd>
                                <dd class="text-[11px] text-ink-muted">a.n. {{ $refund->atas_nama }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-ink-muted">Alasan pengajuan</dt>
                                <dd class="mt-0.5 text-ink">{{ $refund->alasan }}</dd>
                            </div>
                            @if ($refund->catatan_admin)
                                <div class="sm:col-span-2 rounded-lg border border-hairline bg-surface px-3 py-2">
                                    <dt class="font-semibold text-ink">Catatan admin {{ $refund->admin ? '(' . $refund->admin->nama . ')' : '' }}</dt>
                                    <dd class="mt-0.5 text-ink-secondary">{{ $refund->catatan_admin }}</dd>
                                </div>
                            @endif
                        </dl>

                        @if ($refund->buktiUrl())
                            <div class="mt-4 border-t border-hairline pt-4">
                                <p class="mb-2 text-xs font-medium text-ink-secondary">Bukti transfer refund dari admin</p>
                                @if ($refund->isPdfProof())
                                    <a href="{{ $refund->buktiUrl() }}" target="_blank" class="btn-ghost text-xs">
                                        <x-icon name="file-text" class="size-4" />
                                        Buka bukti refund PDF
                                    </a>
                                @else
                                    <a href="{{ $refund->buktiUrl() }}" target="_blank" class="block overflow-hidden rounded-xl border border-hairline bg-canvas p-2">
                                        <img src="{{ $refund->buktiUrl() }}" alt="Bukti refund {{ $booking->kode_booking }}" class="max-h-56 w-full rounded-lg object-contain">
                                    </a>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Kartu Ulasan & Rating Lapangan (khusus booking selesai) --}}
                @if ($booking->status_booking === 'selesai')
                    <section id="ulasan" class="panel scroll-mt-24 p-6">
                        <p class="eyebrow !text-[10px]">Penilaian pengalaman bermain</p>
                        <h2 class="mt-1 text-lg font-bold text-ink">
                            {{ $ulasan ? 'Ulasan kamu untuk ' . ($lapangan?->nama_lapangan ?? 'lapangan ini') : 'Beri rating & ulasan lapangan' }}
                        </h2>

                        @if ($ulasan)
                            <div class="mt-4 rounded-xl border border-hairline bg-canvas p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <svg class="size-5 {{ $star <= $ulasan->rating ? 'fill-[#F59E0B] text-[#F59E0B]' : 'fill-none text-hairline' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                            </svg>
                                        @endfor
                                        <span class="num ml-1.5 text-sm font-bold text-ink">{{ $ulasan->rating }}/5</span>
                                    </div>
                                    <span class="num text-[11px] text-ink-muted">Dikirim {{ $ulasan->created_at?->translatedFormat('d M Y') }}</span>
                                </div>
                                @if ($ulasan->komentar)
                                    <p class="mt-2.5 text-sm leading-relaxed text-ink-secondary">{{ $ulasan->komentar }}</p>
                                @else
                                    <p class="mt-2 text-xs italic text-ink-muted">Dikirim tanpa komentar tertulis.</p>
                                @endif
                            </div>
                        @else
                            <p class="mt-1 text-xs text-ink-secondary">
                                Bagikan penilaianmu mengenai kondisi lapangan, pencahayaan, atau fasilitas untuk membantu penyewa lain.
                            </p>

                            <form action="{{ route('member.ulasan.store', $booking->kode_booking) }}" method="POST" class="mt-4 space-y-4">
                                @csrf
                                <input type="hidden" name="rating" :value="reviewRating">

                                <div>
                                    <span class="field-label text-xs">Pilih rating bintang</span>
                                    <div class="mt-2 flex items-center gap-1.5" @mouseleave="reviewHover = 0">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <button type="button"
                                                    @click="reviewRating = {{ $star }}"
                                                    @mouseenter="reviewHover = {{ $star }}"
                                                    class="rounded-md p-1 transition hover:scale-110 focus:outline-none"
                                                    aria-label="Beri {{ $star }} bintang">
                                                <svg class="size-7 transition"
                                                     :class="(reviewHover || reviewRating) >= {{ $star }} ? 'fill-[#F59E0B] text-[#F59E0B]' : 'fill-none text-ink-muted/40'"
                                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                                </svg>
                                            </button>
                                        @endfor
                                        <span class="num ml-2 text-sm font-bold text-ink" x-text="reviewRating + ' / 5'"></span>
                                    </div>
                                    @error('rating') <p class="field-error">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="komentar" class="field-label text-xs">Komentar ulasan (opsional)</label>
                                    <textarea id="komentar" name="komentar" rows="3"
                                              placeholder="Ceritakan pengalaman bermainmu di lapangan ini…"
                                              class="field-input mt-1 text-xs">{{ old('komentar') }}</textarea>
                                    @error('komentar') <p class="field-error">{{ $message }}</p> @enderror
                                </div>

                                <button type="submit" class="btn-primary px-5 py-2.5 text-xs">
                                    Kirim ulasan &amp; rating
                                </button>
                            </form>
                        @endif
                    </section>
                @endif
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
