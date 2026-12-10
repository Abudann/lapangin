@extends('layouts.app')

@section('title', $lapangan->nama_lapangan)

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $aktif = (bool) $lapangan->status_aktif;
        $gambarUrl = $lapangan->gambarUrl();
        $fasilitas = is_array($lapangan->fasilitas) ? $lapangan->fasilitas : [];
        $promoCodes = array_keys($promos);
        $ulasanCount = (int) ($lapangan->ulasan_count ?? $ulasans->count());
        $avgRating = $ulasanCount > 0 && $lapangan->ulasan_avg_rating !== null
            ? round((float) $lapangan->ulasan_avg_rating, 1)
            : null;
    @endphp

    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10"
             x-data="slotPicker(@js([
                 'days' => $days,
                 'booked' => $booked,
                 'promos' => $promos,
                 'hargaSiang' => (float) $lapangan->harga_siang,
                 'hargaMalam' => (float) $lapangan->harga_malam,
                 'currentHour' => $currentHour,
                 'initialDate' => $initialDate,
             ]))">

        <a href="{{ route('lapangan.index') }}" class="btn-link !text-ink-secondary hover:!text-ink">
            <x-icon name="arrow-left" class="size-4" /> Kembali ke katalog lapangan
        </a>

        <div class="mt-5 grid gap-8 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start">
            {{-- Kolom kiri: Informasi lapangan + Interactive Slot Picker --}}
            <div class="space-y-6">
                <div class="panel overflow-hidden">
                    <div class="relative aspect-[16/9] overflow-hidden">
                        @if ($gambarUrl)
                            <img src="{{ $gambarUrl }}" alt="{{ $lapangan->nama_lapangan }}"
                                 @class(['h-full w-full object-cover', 'grayscale-[70%] opacity-80' => ! $aktif])>
                        @else
                            <x-court-art :kategori="$lapangan->kategori->slug" @class(['grayscale-[70%] opacity-80' => ! $aktif]) />
                        @endif
                        <span class="absolute left-4 top-4 rounded-md bg-white/95 px-2.5 py-1 font-mono text-[10px] font-semibold uppercase tracking-label text-ink">
                            {{ $lapangan->kategori->nama_kategori }}
                        </span>
                        <span class="absolute right-4 top-4">
                            <x-status-badge :status="$aktif ? 'tersedia' : 'perawatan'" />
                        </span>
                    </div>

                    <div class="p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h1 class="text-2xl font-bold sm:text-3xl">{{ $lapangan->nama_lapangan }}</h1>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-secondary">
                                    <p class="flex items-center gap-1.5">
                                        <x-icon name="map-pin" class="size-4 shrink-0" />
                                        {{ $lapangan->lokasi }}
                                    </p>
                                    @if ($avgRating !== null)
                                        <a href="#ulasan-lapangan" class="inline-flex items-center gap-1 font-medium text-ink transition hover:text-court">
                                            <svg class="size-4 fill-[#F59E0B] text-[#F59E0B]" viewBox="0 0 24 24" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                            <span class="num font-bold">{{ number_format($avgRating, 1) }}</span>
                                            <span class="text-xs text-ink-muted">({{ $ulasanCount }} ulasan)</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-ink-muted">Belum ada ulasan</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex gap-5 rounded-lg border border-hairline bg-canvas px-4 py-2.5 text-sm">
                                <div>
                                    <span class="eyebrow !text-[10px] block">Siang (&lt;18:00)</span>
                                    <span class="num font-semibold text-ink">{{ $rp($lapangan->harga_siang) }}</span>
                                </div>
                                <div class="border-l border-hairline pl-5">
                                    <span class="eyebrow !text-[10px] block">Malam (&ge;18:00)</span>
                                    <span class="num font-semibold text-ink">{{ $rp($lapangan->harga_malam) }}</span>
                                </div>
                            </div>
                        </div>

                        @if ($lapangan->deskripsi)
                            <p class="mt-4 text-sm text-ink-secondary">{{ $lapangan->deskripsi }}</p>
                        @endif

                        <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-hairline pt-5 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="eyebrow !text-[10px]">Permukaan</dt>
                                <dd class="mt-1 font-medium text-ink">{{ $lapangan->permukaan ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="eyebrow !text-[10px]">Ukuran</dt>
                                <dd class="num mt-1 font-medium text-ink">{{ $lapangan->ukuran ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="eyebrow !text-[10px]">Kapasitas</dt>
                                <dd class="mt-1 font-medium text-ink">{{ $lapangan->kapasitas ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="eyebrow !text-[10px]">Operasional</dt>
                                <dd class="num mt-1 font-medium text-ink">07:00 – 23:00</dd>
                            </div>
                        </dl>

                        @if (count($fasilitas) > 0)
                            <div class="mt-5 flex flex-wrap gap-2 border-t border-hairline pt-4">
                                @foreach ($fasilitas as $fas)
                                    <span class="rounded-md border border-hairline bg-subtle/70 px-2.5 py-1 text-xs font-medium text-ink-secondary">
                                        {{ $fas }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Interactive Time-Slot Picker --}}
                @if ($aktif)
                    <div class="panel p-6">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-lg font-bold">Pilih tanggal &amp; jam bermain</h2>
                                <p class="text-xs text-ink-secondary">Klik satu atau beberapa slot kosong untuk menghitung biaya otomatis.</p>
                            </div>
                            <span class="rounded-md bg-court-tint px-2.5 py-1 text-xs font-medium text-court-hover">
                                <span class="num font-semibold" x-text="availableCount"></span> slot tersedia
                            </span>
                        </div>

                        {{-- Strip 7 hari --}}
                        <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-7">
                            <template x-for="d in days" :key="d.date">
                                <button type="button" @click="pickDate(d.date)"
                                        :class="date === d.date
                                            ? 'border-court bg-court-tint text-ink ring-1 ring-court'
                                            : 'border-hairline bg-surface text-ink-secondary hover:border-ink-muted/40 hover:text-ink'"
                                        class="rounded-lg border px-2.5 py-2 text-center transition">
                                    <span class="block truncate text-[11px] font-medium" x-text="d.weekday"></span>
                                    <span class="num mt-0.5 block text-base font-bold text-ink" x-text="d.day"></span>
                                    <span class="block text-[11px]" x-text="d.month"></span>
                                </button>
                            </template>
                        </div>

                        {{-- Legenda status --}}
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-y border-hairline py-3 text-xs text-ink-secondary">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="size-3 rounded border border-hairline bg-surface"></span> Tersedia
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="size-3 rounded border border-court bg-court-tint"></span> Dipilih
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="size-3 rounded border border-hairline bg-subtle"></span> Terisi
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="size-3 rounded border border-hairline/70 bg-canvas"></span> Lewat
                                </span>
                            </div>
                            <span class="inline-flex items-center gap-1 text-[11px] text-[#B45309]">
                                <x-icon name="moon" class="size-3.5" /> Tarif malam mulai 18:00
                            </span>
                        </div>

                        {{-- Grid 16 slot jam (07:00 - 23:00) --}}
                        <div class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            <template x-for="h in hours" :key="h">
                                <button type="button"
                                        @click="toggle(h)"
                                        :disabled="stateOf(h) === 'terisi' || stateOf(h) === 'lewat'"
                                        :class="{
                                            'border-hairline bg-surface hover:border-court hover:bg-court-tint/50 cursor-pointer': stateOf(h) === 'tersedia',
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
                                        <template x-if="stateOf(h) !== 'dipilih' && isNight(h)">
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
                @else
                    <div class="panel p-6">
                        <x-empty-state title="Lapangan sedang dalam perawatan"
                                       description="Jadwal pemesanan untuk lapangan ini ditutup sementara hingga pemeliharaan selesai.">
                            <a href="{{ route('lapangan.index') }}" class="btn-primary">Pilih lapangan lain</a>
                        </x-empty-state>
                    </div>
                @endif

                {{-- Ulasan & Rating Penyewa (Terbuka untuk Pengunjung & Member) --}}
                <section id="ulasan-lapangan" class="panel p-6">
                    <div class="flex flex-col gap-3 border-b border-hairline pb-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="eyebrow !text-[10px]">Penilaian penyewa</p>
                            <h2 class="mt-1 text-lg font-bold text-ink">Ulasan &amp; rating lapangan</h2>
                        </div>

                        @if ($avgRating !== null)
                            <div class="flex items-center gap-3 rounded-xl border border-hairline bg-canvas px-4 py-2.5">
                                <div class="flex items-center gap-1">
                                    <svg class="size-5 fill-[#F59E0B] text-[#F59E0B]" viewBox="0 0 24 24" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                    <span class="num text-xl font-extrabold text-ink">{{ number_format($avgRating, 1) }}</span>
                                    <span class="num text-xs text-ink-muted">/ 5.0</span>
                                </div>
                                <span class="border-l border-hairline pl-3 text-xs text-ink-secondary">
                                    <strong class="num text-ink">{{ $ulasanCount }}</strong> ulasan terverifikasi
                                </span>
                            </div>
                        @endif
                    </div>

                    @if ($ulasans->isNotEmpty())
                        <ul class="mt-4 divide-y divide-hairline">
                            @foreach ($ulasans as $ulasan)
                                <li class="py-4 first:pt-1 last:pb-0">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-3">
                                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-court-tint font-display text-xs font-bold text-court">
                                                {{ $ulasan->member?->initials() ?? 'MB' }}
                                            </span>
                                            <div>
                                                <p class="text-sm font-semibold text-ink">{{ $ulasan->member?->nama ?? 'Member LapangIn' }}</p>
                                                <p class="num text-[11px] text-ink-muted">{{ $ulasan->created_at?->translatedFormat('d M Y') }}</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-0.5" aria-label="Rating {{ $ulasan->rating }} dari 5">
                                            @for ($star = 1; $star <= 5; $star++)
                                                <svg class="size-4 {{ $star <= $ulasan->rating ? 'fill-[#F59E0B] text-[#F59E0B]' : 'fill-none text-hairline' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                                </svg>
                                            @endfor
                                        </div>
                                    </div>

                                    @if ($ulasan->komentar)
                                        <p class="mt-2.5 text-sm leading-relaxed text-ink-secondary">{{ $ulasan->komentar }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="mt-4 rounded-xl border border-dashed border-hairline bg-canvas px-4 py-6 text-center text-xs text-ink-secondary">
                            Belum ada ulasan untuk lapangan ini. Member dapat memberikan rating setelah menyelesaikan jadwal bermain.
                        </div>
                    @endif
                </section>
            </div>

            {{-- Kolom kanan: Sticky Ringkasan Pemesanan --}}
            <aside class="panel p-5 lg:sticky lg:top-24">
                <p class="eyebrow">Ringkasan pemesanan</p>
                <h2 class="mt-1 text-lg font-bold">{{ $lapangan->nama_lapangan }}</h2>
                <p class="mt-0.5 text-sm text-ink-secondary" x-text="activeDay?.long"></p>

                <div class="mt-5 border-t border-hairline pt-4">
                    <template x-if="selected.length === 0">
                        <p class="rounded-lg border border-dashed border-hairline bg-canvas px-3.5 py-5 text-center text-xs text-ink-secondary">
                            Klik satu atau beberapa slot jam kosong di sebelah kiri untuk melihat rincian biaya.
                        </p>
                    </template>

                    <template x-if="selected.length > 0">
                        <ul class="space-y-2">
                            <template x-for="h in selected" :key="h">
                                <li class="flex items-center justify-between gap-2 rounded-lg bg-canvas px-3 py-2 text-xs">
                                    <div>
                                        <span class="num font-semibold text-ink" x-text="label(h) + ' – ' + label(h + 1)"></span>
                                        <span class="ml-1.5 text-ink-secondary" x-text="isNight(h) ? '(Malam)' : '(Siang)'"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="num font-semibold text-ink" x-text="window.formatRupiah(priceOf(h))"></span>
                                        <button type="button" @click="toggle(h)" class="rounded p-0.5 text-ink-muted transition hover:text-ink" aria-label="Hapus slot">
                                            <x-icon name="x" class="size-3.5" />
                                        </button>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </template>
                </div>

                {{-- Form Kode Promo --}}
                <form @submit.prevent="applyPromo()" class="mt-5 border-t border-hairline pt-4">
                    <label for="kode-promo" class="field-label text-xs">Kode promo (opsional)</label>
                    <div class="flex gap-2">
                        <input id="kode-promo" type="text" x-model="promoInput" placeholder="Masukkan kode promo"
                               class="field-input py-2 font-mono text-xs uppercase">
                        <button type="submit" class="btn-ghost shrink-0 px-3.5 py-2 text-xs">Pakai</button>
                    </div>
                    @if (count($promoCodes) > 0)
                        <p class="mt-1.5 text-[11px] text-ink-muted">
                            Promo aktif:
                            @foreach ($promoCodes as $code)
                                <code class="font-mono text-ink-secondary">{{ $code }}</code>@if (! $loop->last), @endif
                            @endforeach
                        </p>
                    @endif

                    <p x-show="promoError" x-cloak class="mt-2 text-xs font-medium text-[#DC2626]" x-text="promoError"></p>

                    <div x-show="promo && !promoEligible" x-cloak class="mt-2 rounded-lg bg-[#FEF3C7] px-3 py-2 text-xs text-[#B45309]">
                        Promo <strong class="font-mono" x-text="promo?.code"></strong> butuh minimal transaksi
                        <strong class="num" x-text="promo ? window.formatRupiah(promo.min) : ''"></strong>.
                    </div>

                    <div x-show="promoEligible" x-cloak class="mt-2 flex items-center justify-between rounded-lg bg-[#DCFCE7] px-3 py-2 text-xs text-[#15803D]">
                        <span>
                            Promo <strong class="font-mono" x-text="promo?.code"></strong> (-<span x-text="promo?.persen"></span>%) aktif
                        </span>
                        <button type="button" @click="removePromo()" class="font-semibold underline">Lepas</button>
                    </div>
                </form>

                {{-- Rincian Total --}}
                <dl class="mt-5 space-y-2 border-t border-hairline pt-4 text-sm">
                    <div class="flex justify-between text-ink-secondary">
                        <dt>Subtotal (<span class="num" x-text="selected.length"></span> jam)</dt>
                        <dd class="num font-medium text-ink" x-text="window.formatRupiah(subtotal)"></dd>
                    </div>
                    <div x-show="discount > 0" x-cloak class="flex justify-between text-[#15803D]">
                        <dt>Diskon promo</dt>
                        <dd class="num font-medium" x-text="'-' + window.formatRupiah(discount)"></dd>
                    </div>
                    <div class="flex items-baseline justify-between border-t border-hairline pt-2.5">
                        <dt class="font-semibold text-ink">Total bayar</dt>
                        <dd class="num text-lg font-bold text-ink" x-text="window.formatRupiah(total)"></dd>
                    </div>
                    <div class="flex justify-between text-xs text-ink-muted">
                        <dt>Opsi DP 50%</dt>
                        <dd class="num" x-text="window.formatRupiah(Math.round(total / 2))"></dd>
                    </div>
                </dl>

                @auth
                    @if (auth()->user()->isMember())
                        <form action="{{ route('member.booking.store') }}" method="POST" class="mt-5">
                            @csrf
                            <input type="hidden" name="lapangan_id" value="{{ $lapangan->id }}">
                            <input type="hidden" name="tanggal" :value="date">
                            <input type="hidden" name="slots" :value="selected.join(',')">
                            <input type="hidden" name="kode_promo" :value="promoEligible && promo ? promo.code : ''">
                            <button type="submit" :disabled="selected.length === 0 || {{ $aktif ? 'false' : 'true' }}" class="btn-primary w-full py-3">
                                Buat booking &amp; lanjut bayar
                                <x-icon name="arrow-right" class="size-4" />
                            </button>
                        </form>
                    @else
                        <div class="mt-5 rounded-xl border border-hairline bg-canvas p-3.5 text-center text-xs text-ink-secondary">
                            Kamu sedang masuk sebagai <strong>Admin</strong>. Pemesanan lapangan hanya dapat dilakukan menggunakan akun Member.
                        </div>
                    @endif
                @else
                    <div class="mt-5 space-y-2">
                        <a href="{{ route('login', ['redirect' => route('lapangan.show', $lapangan->slug, false)]) }}" class="btn-primary w-full py-3">
                            Masuk untuk booking
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                        <p class="text-center text-[11px] text-ink-muted">
                            Belum punya akun? <a href="{{ route('register') }}" class="font-medium text-court hover:underline">Daftar member</a>
                        </p>
                    </div>
                @endauth

                <p class="mt-3 text-center text-[11px] text-ink-muted">
                    Slot ditahan selama 60 menit sambil menunggu bukti transfer.
                </p>
            </aside>
        </div>
    </section>
@endsection
