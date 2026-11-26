@extends('layouts.admin')

@section('eyebrow', 'Data master')
@section('title', 'Kode Promo & Diskon')

@section('content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form action="{{ route('admin.promo.index') }}" method="GET" class="flex flex-1 gap-2 sm:max-w-sm">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode promo…"
                       class="field-input py-2 pl-9 font-mono text-[13px] uppercase">
            </div>
            <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Cari</button>
        </form>

        <a href="{{ route('admin.promo.create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Tambah promo
        </a>
    </div>

    <section class="panel mt-5 overflow-hidden">
        @if ($promos->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Kode promo</th>
                            <th class="px-5 py-3 text-center font-medium">Diskon</th>
                            <th class="px-5 py-3 text-right font-medium">Min. transaksi</th>
                            <th class="px-5 py-3 text-center font-medium">Sisa kuota</th>
                            <th class="px-5 py-3 font-medium">Berlaku sampai</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($promos as $item)
                            <tr class="transition hover:bg-subtle/50">
                                <td class="num whitespace-nowrap px-5 py-3.5 font-semibold text-ink">{{ $item->kode_promo }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-center font-semibold text-court">{{ $item->persen_diskon }}%</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-right text-ink">{{ $rp($item->min_transaksi) }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-center text-ink">{{ $item->kuota }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-xs text-ink-secondary">{{ $item->berlaku_sampai->translatedFormat('d M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <x-status-badge :status="$item->status_aktif ? 'aktif' : 'perawatan'" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.promo.edit', $item) }}" class="btn-ghost px-3 py-1.5 text-xs">Ubah</a>
                                        <form action="{{ route('admin.promo.destroy', $item) }}" method="POST"
                                              onsubmit="return confirm('Hapus promo {{ addslashes($item->kode_promo) }}?')">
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

            @if ($promos->hasPages())
                <div class="border-t border-hairline px-5 py-3.5">
                    {{ $promos->links() }}
                </div>
            @endif
        @else
            <div class="p-6">
                <x-empty-state title="Belum ada kode promo"
                               description="{{ $q !== '' ? 'Tidak ditemukan kode promo yang cocok.' : 'Buat kode promo untuk menarik pemesanan di jam sepi atau akhir pekan.' }}">
                    <a href="{{ route('admin.promo.create') }}" class="btn-primary">Tambah promo</a>
                </x-empty-state>
            </div>
        @endif
    </section>
@endsection
