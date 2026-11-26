@extends('layouts.app')

@section('title', 'Katalog Lapangan')

@section('content')
    @php
        $items = $lapangan->map(fn ($l) => [
            'slug' => $l->slug,
            'kategori' => $l->kategori->slug,
            'harga' => (float) $l->harga_siang,
            'text' => strtolower($l->nama_lapangan . ' ' . $l->lokasi . ' ' . $l->kategori->nama_kategori . ' ' . ($l->permukaan ?? '')),
        ])->values()->all();

        $validKategori = $kategori->pluck('slug')->contains($initialKategori)
            ? $initialKategori
            : 'semua';
    @endphp

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12"
             x-data="catalogFilter(@js($items))"
             x-init="kategori = '{{ $validKategori }}'">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Katalog arena</p>
                <h1 class="mt-1.5 text-2xl font-bold sm:text-3xl">Semua lapangan</h1>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($initialTanggal)
                    <span class="inline-flex items-center gap-2 rounded-lg border border-court-ring bg-court-tint px-3 py-1 text-xs font-medium text-court-hover">
                        <x-icon name="calendar" class="size-3.5" />
                        Tanggal: <span class="num font-semibold">{{ $initialTanggal }}</span>
                        <a href="{{ route('lapangan.index') }}" class="ml-0.5 text-court hover:text-ink" title="Hapus pilihan tanggal">
                            <x-icon name="x" class="size-3.5" />
                        </a>
                    </span>
                @endif
                <span class="num text-sm text-ink-secondary" x-text="visibleCount + ' lapangan'">{{ $lapangan->count() }} lapangan</span>
            </div>
        </div>

        {{-- Bar filter --}}
        <div class="panel mt-6 flex flex-col gap-3 p-3 sm:p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex gap-1.5 overflow-x-auto pb-1 scrollbar-none lg:pb-0" role="tablist" aria-label="Filter kategori">
                <button type="button" @click="kategori = 'semua'"
                        :class="kategori === 'semua' ? 'bg-ink text-white border-ink' : 'bg-transparent text-ink-secondary border-hairline hover:bg-subtle hover:text-ink'"
                        class="shrink-0 rounded-lg border px-3 py-1.5 text-[13px] font-medium transition">
                    Semua
                </button>
                @foreach ($kategori as $kat)
                    <button type="button" @click="kategori = '{{ $kat->slug }}'"
                            :class="kategori === '{{ $kat->slug }}' ? 'bg-ink text-white border-ink' : 'bg-transparent text-ink-secondary border-hairline hover:bg-subtle hover:text-ink'"
                            class="shrink-0 rounded-lg border px-3 py-1.5 text-[13px] font-medium transition">
                        {{ $kat->nama_kategori }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:w-64">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                    <input type="search" x-model="q" placeholder="Cari lapangan, lokasi, lantai…"
                           class="field-input py-2 pl-9 text-[13px]">
                </div>

                <select x-model="sort" aria-label="Urutkan lapangan" class="field-input py-2 text-[13px] sm:w-44">
                    <option value="rekomendasi">Urutan default</option>
                    <option value="termurah">Tarif terendah</option>
                    <option value="termahal">Tarif tertinggi</option>
                </select>
            </div>
        </div>

        {{-- Grid Lapangan --}}
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($lapangan as $item)
                <div x-show="matches('{{ $item->slug }}')"
                     :style="'order:' + orderOf('{{ $item->slug }}')">
                    <x-field-card :lapangan="$item" :tanggal="$initialTanggal" class="h-full" />
                </div>
            @endforeach
        </div>

        {{-- Empty State --}}
        <div x-show="visibleCount === 0" x-cloak class="mt-6">
            <x-empty-state title="Tidak ada lapangan yang cocok"
                           description="Coba gunakan kata kunci lain atau tampilkan semua cabang olahraga.">
                <button type="button" @click="reset()" class="btn-ghost">Reset filter</button>
            </x-empty-state>
        </div>
    </section>
@endsection
