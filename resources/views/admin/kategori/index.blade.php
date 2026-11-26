@extends('layouts.admin')

@section('eyebrow', 'Data master')
@section('title', 'Kategori Olahraga')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form action="{{ route('admin.kategori.index') }}" method="GET" class="flex flex-1 gap-2 sm:max-w-sm">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau deskripsi…"
                       class="field-input py-2 pl-9 text-[13px]">
            </div>
            <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Cari</button>
        </form>

        <a href="{{ route('admin.kategori.create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Tambah kategori
        </a>
    </div>

    <section class="panel mt-5 overflow-hidden">
        @if ($kategoris->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nama kategori</th>
                            <th class="px-5 py-3 font-medium">Slug</th>
                            <th class="px-5 py-3 font-medium">Deskripsi</th>
                            <th class="px-5 py-3 text-center font-medium">Lapangan</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($kategoris as $item)
                            <tr class="transition hover:bg-subtle/50">
                                <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-ink">{{ $item->nama_kategori }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-xs text-ink-secondary">{{ $item->slug }}</td>
                                <td class="max-w-md px-5 py-3.5 text-xs text-ink-secondary">{{ $item->deskripsi ?: '—' }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-center font-semibold text-ink">{{ $item->lapangan_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.kategori.edit', $item) }}" class="btn-ghost px-3 py-1.5 text-xs">Ubah</a>
                                        <form action="{{ route('admin.kategori.destroy', $item) }}" method="POST"
                                              onsubmit="return confirm('Hapus kategori {{ addslashes($item->nama_kategori) }}?')">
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

            @if ($kategoris->hasPages())
                <div class="border-t border-hairline px-5 py-3.5">
                    {{ $kategoris->links() }}
                </div>
            @endif
        @else
            <div class="p-6">
                <x-empty-state title="Belum ada kategori olahraga"
                               description="{{ $q !== '' ? 'Tidak ditemukan kategori yang cocok dengan pencarian Anda.' : 'Tambahkan kategori olahraga pertama seperti Futsal atau Badminton.' }}">
                    @if ($q !== '')
                        <a href="{{ route('admin.kategori.index') }}" class="btn-ghost">Reset pencarian</a>
                    @else
                        <a href="{{ route('admin.kategori.create') }}" class="btn-primary">Tambah kategori</a>
                    @endif
                </x-empty-state>
            </div>
        @endif
    </section>
@endsection
