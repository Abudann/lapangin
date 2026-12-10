@props(['lapangan', 'tanggal' => null])

@php
    $aktif = (bool) $lapangan->status_aktif;
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $href = route('lapangan.show', array_filter([
        'slug' => $lapangan->slug,
        'tanggal' => $tanggal,
    ]));
    $gambarUrl = $lapangan->gambarUrl();
    $ulasanCount = (int) ($lapangan->ulasan_count ?? 0);
    $avgRating = $ulasanCount > 0 && $lapangan->ulasan_avg_rating !== null
        ? number_format((float) $lapangan->ulasan_avg_rating, 1)
        : null;
@endphp

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-xl border border-hairline bg-surface shadow-rest transition duration-200 ease-out hover:-translate-y-0.5 hover:shadow-lift focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-court focus-visible:ring-offset-2 focus-visible:ring-offset-canvas']) }}>
    <div class="relative aspect-[16/10] overflow-hidden">
        @if ($gambarUrl)
            <img src="{{ $gambarUrl }}" alt="{{ $lapangan->nama_lapangan }}"
                 @class(['h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]', 'grayscale-[70%] opacity-80' => ! $aktif])>
        @else
            <x-court-art :kategori="$lapangan->kategori->slug" @class(['transition duration-500 ease-out group-hover:scale-[1.03]', 'grayscale-[70%] opacity-80' => ! $aktif]) />
        @endif

        <span class="absolute left-3 top-3 rounded-md bg-white/95 px-2 py-1 font-mono text-[10px] font-semibold uppercase tracking-label text-ink">
            {{ $lapangan->kategori->nama_kategori }}
        </span>

        @if (! $aktif)
            <span class="absolute right-3 top-3">
                <x-status-badge status="perawatan" />
            </span>
        @elseif ($avgRating !== null)
            <span class="num absolute right-3 top-3 inline-flex items-center gap-1 rounded-md bg-white/95 px-2 py-1 text-[11px] font-semibold text-ink shadow-sm">
                <svg class="size-3.5 fill-[#F59E0B] text-[#F59E0B]" viewBox="0 0 24 24" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                {{ $avgRating }}
                <span class="font-normal text-ink-muted">({{ $ulasanCount }})</span>
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-4">
        <div class="flex items-start justify-between gap-3">
            <h3 class="text-base font-semibold leading-snug">{{ $lapangan->nama_lapangan }}</h3>
            <x-icon name="arrow-right" class="mt-1 size-4 shrink-0 text-ink-muted transition duration-200 group-hover:translate-x-0.5 group-hover:text-court" />
        </div>
        <div class="mt-1 flex items-center justify-between gap-2 text-[13px] text-ink-secondary">
            <p class="flex min-w-0 items-center gap-1.5 truncate">
                <x-icon name="map-pin" class="size-3.5 shrink-0" />
                <span class="truncate">{{ $lapangan->lokasi }}</span>
            </p>
            @if ($avgRating === null)
                <span class="shrink-0 text-[11px] text-ink-muted">Belum ada ulasan</span>
            @endif
        </div>

        <dl class="mt-4 grid grid-cols-2 border-t border-hairline pt-3 text-[13px]">
            <div>
                <dt class="eyebrow !text-[10px]">Siang</dt>
                <dd class="num mt-0.5 font-semibold text-ink">{{ $rp($lapangan->harga_siang) }}<span class="font-sans text-xs font-normal text-ink-muted">/jam</span></dd>
            </div>
            <div class="border-l border-hairline pl-3">
                <dt class="eyebrow !text-[10px]">Malam</dt>
                <dd class="num mt-0.5 font-semibold text-ink">{{ $rp($lapangan->harga_malam) }}<span class="font-sans text-xs font-normal text-ink-muted">/jam</span></dd>
            </div>
        </dl>
    </div>
</a>
