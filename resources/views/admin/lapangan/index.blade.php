@extends('layouts.admin')

@section('eyebrow', 'Data master')
@section('title', 'Kelola Lapangan')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    @endphp

    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <form action="{{ route('admin.lapangan.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <div class="relative w-full sm:w-56">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau lokasi…"
                       class="field-input py-2 pl-9 text-[13px]">
            </div>

            <select name="kategori_id" aria-label="Filter kategori" class="field-input w-full py-2 text-[13px] sm:w-44">
                <option value="">Semua kategori</option>
                @foreach ($kategoris as $kat)
                    <option value="{{ $kat->id }}" @selected((string) $kategoriId === (string) $kat->id)>{{ $kat->nama_kategori }}</option>
                @endforeach
            </select>

            <select name="status" aria-label="Filter status" class="field-input w-full py-2 text-[13px] sm:w-36">
                <option value="">Semua status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="perawatan" @selected($status === 'perawatan')>Perawatan</option>
            </select>

            <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Terapkan</button>
            @if ($q !== '' || $kategoriId !== '' || $status !== '')
                <a href="{{ route('admin.lapangan.index') }}" class="btn-link text-xs">Reset</a>
            @endif
        </form>

        <a href="{{ route('admin.lapangan.create') }}" class="btn-primary shrink-0">
            <x-icon name="plus" class="size-4" />
            Tambah lapangan
        </a>
    </div>

    <section class="panel mt-5 overflow-hidden">
        @if ($lapangans->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Lapangan</th>
                            <th class="px-5 py-3 font-medium">Kategori</th>
                            <th class="px-5 py-3 text-right font-medium">Tarif siang</th>
                            <th class="px-5 py-3 text-right font-medium">Tarif malam</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($lapangans as $item)
                            <tr class="transition hover:bg-subtle/50">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-16 shrink-0 overflow-hidden rounded-md border border-hairline">
                                            @if ($item->gambarUrl())
                                                <img src="{{ $item->gambarUrl() }}" alt="{{ $item->nama_lapangan }}" class="h-full w-full object-cover">
                                            @else
                                                <x-court-art :kategori="$item->kategori->slug" />
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-semibold text-ink">{{ $item->nama_lapangan }}</p>
                                            <p class="text-xs text-ink-secondary">{{ $item->lokasi }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs font-medium text-ink-secondary">{{ $item->kategori?->nama_kategori ?? '—' }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-right font-medium text-ink">{{ $rp($item->harga_siang) }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-right font-medium text-ink">{{ $rp($item->harga_malam) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <x-status-badge :status="$item->status_aktif ? 'aktif' : 'perawatan'" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.lapangan.edit', $item) }}" class="btn-ghost px-3 py-1.5 text-xs">Ubah</a>
                                        <form action="{{ route('admin.lapangan.destroy', $item) }}" method="POST"
                                              onsubmit="return confirm('Hapus lapangan {{ addslashes($item->nama_lapangan) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs text-[#B91C1C] hover:bg-[#FEE2E2]">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($lapangans->hasPages())
                <div class="border-t border-hairline px-5 py-3.5">
                    {{ $lapangans->links() }}
                </div>
            @endif
        @else
            <div class="p-6">
                <x-empty-state title="Tidak ada data lapangan"
                               description="Coba ubah filter pencarian atau tambahkan lapangan baru.">
                    <a href="{{ route('admin.lapangan.create') }}" class="btn-primary">Tambah lapangan</a>
                </x-empty-state>
            </div>
        @endif
    </section>
@endsection
