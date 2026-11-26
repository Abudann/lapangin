@extends('layouts.admin')

@section('eyebrow', 'Data master')
@section('title', 'Metode Pembayaran')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form action="{{ route('admin.metode-pembayaran.index') }}" method="GET" class="flex flex-1 gap-2 sm:max-w-sm">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama metode atau rekening…"
                       class="field-input py-2 pl-9 text-[13px]">
            </div>
            <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Cari</button>
        </form>

        <a href="{{ route('admin.metode-pembayaran.create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Tambah metode
        </a>
    </div>

    <section class="panel mt-5 overflow-hidden">
        @if ($metodes->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nama metode</th>
                            <th class="px-5 py-3 font-medium">Nomor rekening / ID</th>
                            <th class="px-5 py-3 font-medium">Atas nama</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($metodes as $item)
                            <tr class="transition hover:bg-subtle/50">
                                <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-ink">{{ $item->nama_metode }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-xs font-medium text-ink">{{ $item->nomor_rekening }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-ink-secondary">{{ $item->atas_nama }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <x-status-badge :status="$item->status_aktif ? 'aktif' : 'perawatan'" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.metode-pembayaran.edit', $item) }}" class="btn-ghost px-3 py-1.5 text-xs">Ubah</a>
                                        <form action="{{ route('admin.metode-pembayaran.destroy', $item) }}" method="POST"
                                              onsubmit="return confirm('Hapus metode {{ addslashes($item->nama_metode) }}?')">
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

            @if ($metodes->hasPages())
                <div class="border-t border-hairline px-5 py-3.5">
                    {{ $metodes->links() }}
                </div>
            @endif
        @else
            <div class="p-6">
                <x-empty-state title="Belum ada metode pembayaran"
                               description="{{ $q !== '' ? 'Tidak ada metode yang cocok dengan kata kunci tersebut.' : 'Tambahkan rekening bank atau QRIS agar member dapat melakukan pembayaran.' }}">
                    <a href="{{ route('admin.metode-pembayaran.create') }}" class="btn-primary">Tambah metode</a>
                </x-empty-state>
            </div>
        @endif
    </section>
@endsection
