@extends('layouts.admin')

@section('eyebrow', 'Moderasi')
@section('title', 'Ulasan & Rating Lapangan')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="panel p-5">
            <p class="text-xs font-medium text-ink-secondary">Total ulasan masuk</p>
            <p class="num mt-2 text-2xl font-bold text-ink">{{ $totalUlasan }}</p>
            <p class="mt-1 text-xs text-ink-muted">Dari transaksi berstatus selesai</p>
        </div>
        <div class="panel p-5">
            <p class="text-xs font-medium text-ink-secondary">Rata-rata rating keseluruhan</p>
            <p class="num mt-2 flex items-center gap-1.5 text-2xl font-bold text-ink">
                <svg class="size-5 fill-[#F59E0B] text-[#F59E0B]" viewBox="0 0 24 24" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                {{ $avgRating !== null ? number_format($avgRating, 1) : '—' }}
                <span class="text-xs font-normal text-ink-muted">/ 5.0</span>
            </p>
            <p class="mt-1 text-xs text-ink-muted">Tampil otomatis di halaman publik</p>
        </div>
    </div>

    <form action="{{ route('admin.ulasan.index') }}" method="GET" class="panel mt-5 p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari komentar, member, kode…"
                       class="field-input py-2 pl-9 text-xs">
            </div>

            <select name="lapangan_id" class="field-input py-2 text-xs">
                <option value="">Semua lapangan</option>
                @foreach ($lapangans as $lap)
                    <option value="{{ $lap->id }}" @selected((string) $lapanganId === (string) $lap->id)>{{ $lap->nama_lapangan }}</option>
                @endforeach
            </select>

            <select name="rating" class="field-input py-2 text-xs">
                <option value="">Semua rating</option>
                @for ($s = 5; $s >= 1; $s--)
                    <option value="{{ $s }}" @selected((string) $rating === (string) $s)>{{ $s }} Bintang</option>
                @endfor
            </select>

            <div class="flex gap-2">
                <button type="submit" class="btn-dark flex-1 py-2 text-xs">Filter</button>
                <a href="{{ route('admin.ulasan.index') }}" class="btn-ghost px-3 py-2 text-xs">Reset</a>
            </div>
        </div>
    </form>

    <section class="panel mt-5 overflow-hidden">
        @if ($ulasans->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Tanggal &amp; kode</th>
                            <th class="px-5 py-3 font-medium">Member</th>
                            <th class="px-5 py-3 font-medium">Lapangan</th>
                            <th class="px-5 py-3 font-medium">Rating</th>
                            <th class="px-5 py-3 font-medium">Komentar</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($ulasans as $item)
                            <tr class="transition hover:bg-subtle/50">
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                                    <span class="num font-semibold text-ink">{{ $item->booking?->kode_booking ?? '—' }}</span>
                                    <p class="num text-[11px] text-ink-muted">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink">{{ $item->member?->nama ?? '—' }}</p>
                                    <p class="text-xs text-ink-muted">{{ $item->member?->email ?? '' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <p class="font-medium text-ink">{{ $item->lapangan?->nama_lapangan ?? '—' }}</p>
                                    <p class="text-xs text-ink-muted">{{ $item->lapangan?->kategori?->nama_kategori ?? '' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <div class="flex items-center gap-0.5">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <svg class="size-3.5 {{ $star <= $item->rating ? 'fill-[#F59E0B] text-[#F59E0B]' : 'fill-none text-hairline' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                            </svg>
                                        @endfor
                                        <span class="num ml-1 text-xs font-bold text-ink">{{ $item->rating }}</span>
                                    </div>
                                </td>
                                <td class="max-w-md px-5 py-3.5 text-xs leading-relaxed text-ink-secondary">
                                    {{ $item->komentar ?: '— (tanpa komentar tertulis)' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <form action="{{ route('admin.ulasan.destroy', $item) }}" method="POST"
                                          onsubmit="return confirm('Hapus ulasan ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]">
                                            <x-icon name="trash" class="size-3.5" />
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($ulasans->hasPages())
                <div class="border-t border-hairline px-5 py-3.5">
                    {{ $ulasans->links() }}
                </div>
            @endif
        @else
            <div class="p-8">
                <x-empty-state title="Belum ada ulasan"
                               description="Ulasan yang dikirim member setelah menyelesaikan sewa lapangan akan muncul di sini." />
            </div>
        @endif
    </section>
@endsection
