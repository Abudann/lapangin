@extends('layouts.app')

@section('title', 'Pesan Lapangan Olahraga Online')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $activeLapangan = $lapangan->where('status_aktif', true)->values();
        $minHarga = $activeLapangan->min('harga_siang');
        $today = $days[0];
        $previewHours = range(17, 22);
    @endphp

    {{-- Hero 2 kolom asimetris --}}
    <section class="mx-auto max-w-7xl px-4 pb-16 pt-10 sm:px-6 lg:px-8 lg:pb-20 lg:pt-14">
        <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-7">
                <p class="eyebrow text-court">Buka setiap hari · 07:00 – 23:00 WIB</p>

                <h1 class="mt-3 font-display text-4xl font-extrabold leading-[1.1] tracking-tight text-ink sm:text-5xl">
                    Pesan lapangan tanpa tunggu balasan chat.
                </h1>

                <p class="mt-4 max-w-xl text-base text-ink-secondary sm:text-[17px]">
                    Lihat slot jam yang benar-benar kosong, cek selisih tarif siang dan malam, lalu kunci jadwal bermainmu dalam satu halaman.
                </p>

                {{-- Quick Search Bar --}}
                <form action="{{ route('lapangan.index') }}" method="GET"
                      class="panel mt-8 grid gap-2 p-2 sm:grid-cols-[1fr_1fr_auto] sm:items-center">
                    <label class="block rounded-lg px-2.5 py-1.5 transition focus-within:bg-subtle/60">
                        <span class="eyebrow !text-[10px]">Cabang olahraga</span>
                        <select name="kategori" class="mt-0.5 block w-full bg-transparent text-sm font-medium text-ink focus:outline-none">
                            <option value="semua">Semua olahraga</option>
                            @foreach ($kategori as $kat)
                                <option value="{{ $kat->slug }}">{{ $kat->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block rounded-lg border-t border-hairline px-2.5 py-1.5 transition focus-within:bg-subtle/60 sm:border-l sm:border-t-0">
                        <span class="eyebrow !text-[10px]">Tanggal main</span>
                        <select name="tanggal" class="mt-0.5 block w-full bg-transparent text-sm font-medium text-ink focus:outline-none">
                            @foreach ($days as $day)
                                <option value="{{ $day['date'] }}">{{ $day['weekday'] }} ({{ $day['day'] }} {{ $day['month'] }})</option>
                            @endforeach
                        </select>
                    </label>

                    <button type="submit" class="btn-primary h-full px-5 py-3">
                        <x-icon name="search" class="size-4" />
                        Cari jadwal
                    </button>
                </form>

                {{-- Strip fakta ringkas --}}
                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 text-[13px] text-ink-secondary">
                    <span><strong class="num font-semibold text-ink">{{ $activeLapangan->count() }}</strong> lapangan aktif</span>
                    @if ($minHarga !== null)
                        <span class="text-hairline" aria-hidden="true">|</span>
                        <span>Mulai <strong class="num font-semibold text-ink">{{ $rp($minHarga) }}</strong>/jam</span>
                    @endif
                    <span class="text-hairline" aria-hidden="true">|</span>
                    <span>Bisa <strong class="font-semibold text-ink">DP 50%</strong> · tahan slot 60 menit</span>
                </div>
            </div>

            {{-- Kartu Jadwal Langsung Hari Ini --}}
            <div class="lg:col-span-5">
                @if ($featured)
                    <div class="panel overflow-hidden shadow-panel">
                        <div class="relative aspect-[16/9] overflow-hidden">
                            @if ($featured->gambarUrl())
                                <img src="{{ $featured->gambarUrl() }}" alt="{{ $featured->nama_lapangan }}" class="h-full w-full object-cover">
                            @else
                                <x-court-art :kategori="$featured->kategori->slug" />
                            @endif
                            <span class="absolute left-3.5 top-3.5 inline-flex items-center gap-1.5 rounded-md bg-white/95 px-2.5 py-1 font-mono text-[10px] font-semibold uppercase tracking-label text-ink">
                                <span class="size-1.5 rounded-full bg-[#16A34A]"></span>
                                Jadwal hari ini
                            </span>
                            <span class="absolute right-3.5 top-3.5 rounded-md bg-ink/80 px-2.5 py-1 font-mono text-[10px] font-medium uppercase tracking-label text-white">
                                {{ $featured->kategori->nama_kategori }}
                            </span>
                        </div>

                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-bold">{{ $featured->nama_lapangan }}</h2>
                                    <p class="mt-0.5 flex items-center gap-1.5 text-[13px] text-ink-secondary">
                                        <x-icon name="map-pin" class="size-3.5" />
                                        {{ $featured->lokasi }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="eyebrow !text-[10px]">Mulai</span>
                                    <p class="num text-sm font-semibold text-ink">{{ $rp($featured->harga_siang) }}</p>
                                </div>
                            </div>

                            <div class="mt-4 border-t border-hairline pt-4">
                                <div class="flex items-center justify-between text-xs text-ink-secondary">
                                    <span>Slot sore &amp; malam ({{ $today['day'] }} {{ $today['month'] }})</span>
                                    <span class="font-mono text-[11px] text-ink-muted">17:00 – 23:00</span>
                                </div>

                                <div class="mt-2.5 grid grid-cols-3 gap-2">
                                    @foreach ($previewHours as $h)
                                        @php
                                            $lewat = $h <= $currentHour;
                                            $terisi = in_array($h, $featuredBooked, true);
                                            $jamLabel = sprintf('%02d:00', $h);
                                        @endphp

                                        @if ($lewat)
                                            <div class="rounded-lg border border-hairline/70 bg-canvas px-2.5 py-2 text-center opacity-60">
                                                <span class="num block text-xs font-semibold text-ink-muted">{{ $jamLabel }}</span>
                                                <span class="block text-[11px] text-ink-muted">Lewat</span>
                                            </div>
                                        @elseif ($terisi)
                                            <div class="rounded-lg border border-hairline bg-subtle px-2.5 py-2 text-center">
                                                <span class="num block text-xs font-semibold text-ink-secondary line-through">{{ $jamLabel }}</span>
                                                <span class="block text-[11px] text-ink-muted">Terisi</span>
                                            </div>
                                        @else
                                            <a href="{{ route('lapangan.show', ['slug' => $featured->slug, 'tanggal' => $today['date']]) }}"
                                               class="rounded-lg border border-court-ring bg-court-tint px-2.5 py-2 text-center transition hover:border-court hover:bg-court-soft/60">
                                                <span class="num block text-xs font-semibold text-court">{{ $jamLabel }}</span>
                                                <span class="block text-[11px] font-medium text-court-hover">Tersedia</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-hairline pt-3.5 text-xs">
                                <span class="text-ink-secondary">Tarif malam berlaku mulai <strong class="num font-medium text-ink">18:00</strong></span>
                                <a href="{{ route('lapangan.show', $featured->slug) }}" class="btn-link text-xs">
                                    Pilih jam <x-icon name="arrow-right" class="size-3.5" />
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <x-empty-state title="Belum ada lapangan terdaftar" description="Admin dapat menambahkan data lapangan melalui panel manajemen." />
                @endif
            </div>
        </div>
    </section>

    {{-- Katalog Pilihan --}}
    @php
        $activeByKat = $activeLapangan->groupBy(fn ($l) => $l->kategori->slug)->map->count()->all();
    @endphp
    <section class="border-t border-hairline bg-surface/60 py-16" x-data="{ kategori: 'semua', counts: @js($activeByKat) }">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow">Katalog arena</p>
                    <h2 class="mt-1.5 text-2xl font-bold sm:text-3xl">Lapangan yang siap dipesan</h2>
                </div>
                <a href="{{ route('lapangan.index') }}" class="btn-link">
                    Lihat semua lapangan <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            {{-- Filter pills --}}
            <div class="mt-6 flex gap-2 overflow-x-auto pb-1 scrollbar-none" role="tablist" aria-label="Filter kategori olahraga">
                <button type="button" @click="kategori = 'semua'"
                        :class="kategori === 'semua' ? 'bg-ink text-white border-ink' : 'bg-surface text-ink-secondary border-hairline hover:text-ink'"
                        class="shrink-0 rounded-lg border px-3.5 py-1.5 text-sm font-medium transition">
                    Semua
                </button>
                @foreach ($kategori as $kat)
                    <button type="button" @click="kategori = '{{ $kat->slug }}'"
                            :class="kategori === '{{ $kat->slug }}' ? 'bg-ink text-white border-ink' : 'bg-surface text-ink-secondary border-hairline hover:text-ink'"
                            class="shrink-0 rounded-lg border px-3.5 py-1.5 text-sm font-medium transition">
                        {{ $kat->nama_kategori }}
                    </button>
                @endforeach
            </div>

            <div class="mt-7 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($activeLapangan as $item)
                    <div x-show="kategori === 'semua' || kategori === '{{ $item->kategori->slug }}'" x-transition.opacity.duration.150ms>
                        <x-field-card :lapangan="$item" class="h-full" />
                    </div>
                @endforeach
            </div>

            <div x-show="kategori !== 'semua' && !(counts[kategori] > 0)" x-cloak class="mt-6">
                <x-empty-state title="Belum ada lapangan aktif di kategori ini" description="Beberapa lapangan mungkin sedang dalam perawatan. Cek status lengkapnya di katalog.">
                    <a :href="'{{ route('lapangan.index') }}?kategori=' + encodeURIComponent(kategori)" class="btn-ghost">Cek status di katalog</a>
                </x-empty-state>
            </div>
        </div>
    </section>

    {{-- Cara Booking --}}
    <section id="cara-booking" class="border-t border-hairline py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-xl">
                <p class="eyebrow">Alur pemesanan</p>
                <h2 class="mt-1.5 text-2xl font-bold sm:text-3xl">Tiga langkah dari pilih jam hingga main</h2>
            </div>

            <div class="mt-10 grid gap-8 md:grid-cols-3">
                <div class="border-t border-ink pt-5">
                    <span class="num text-xs font-semibold text-court">01</span>
                    <h3 class="mt-2.5 text-lg font-semibold">Pilih lapangan &amp; slot jam</h3>
                    <p class="mt-2 text-sm text-ink-secondary">
                        Tentukan tanggal main dan klik satu atau beberapa jam yang masih kosong. Sistem otomatis memisahkan tarif siang dan malam.
                    </p>
                </div>

                <div class="border-t border-hairline pt-5">
                    <span class="num text-xs font-semibold text-court">02</span>
                    <h3 class="mt-2.5 text-lg font-semibold">Transfer &amp; unggah bukti bayar</h3>
                    <p class="mt-2 text-sm text-ink-secondary">
                        Masukkan kode promo jika ada, pilih bayar DP 50% atau lunas, lalu unggah bukti transfer sebelum batas waktu 60 menit habis.
                    </p>
                </div>

                <div class="border-t border-hairline pt-5">
                    <span class="num text-xs font-semibold text-court">03</span>
                    <h3 class="mt-2.5 text-lg font-semibold">Cetak bukti booking PDF</h3>
                    <p class="mt-2 text-sm text-ink-secondary">
                        Setelah admin memverifikasi bukti pembayaran, status berubah menjadi terkonfirmasi dan bukti booking PDF siap diunduh.
                    </p>
                </div>
            </div>

            <div class="panel mt-12 flex flex-col items-start justify-between gap-4 p-6 sm:flex-row sm:items-center sm:p-8">
                <div>
                    <h3 class="text-lg font-bold">Siap amankan jadwal main minggu ini?</h3>
                    <p class="mt-1 text-sm text-ink-secondary">Cek jam kosong sekarang atau buat akun member agar proses checkout lebih cepat.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('lapangan.index') }}" class="btn-primary">Lihat katalog lapangan</a>
                    @guest
                        <a href="{{ route('register') }}" class="btn-ghost">Buat akun member</a>
                    @endguest
                </div>
            </div>
        </div>
    </section>
@endsection
