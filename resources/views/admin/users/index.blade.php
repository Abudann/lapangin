@extends('layouts.admin')

@section('eyebrow', 'Data master')
@section('title', 'Kelola Pengguna')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <div class="relative w-full sm:w-56">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama, email, telp…"
                       class="field-input py-2 pl-9 text-[13px]">
            </div>

            <select name="role" aria-label="Filter peran" class="field-input w-full py-2 text-[13px] sm:w-36">
                <option value="">Semua peran</option>
                <option value="admin" @selected($role === 'admin')>Admin</option>
                <option value="member" @selected($role === 'member')>Member</option>
            </select>

            <button type="submit" class="btn-ghost px-3.5 py-2 text-[13px]">Terapkan</button>
            @if ($q !== '' || $role !== '')
                <a href="{{ route('admin.users.index') }}" class="btn-link text-xs">Reset</a>
            @endif
        </form>

        <a href="{{ route('admin.users.create') }}" class="btn-primary shrink-0">
            <x-icon name="plus" class="size-4" />
            Tambah pengguna
        </a>
    </div>

    <section class="panel mt-5 overflow-hidden">
        @if ($users->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-hairline bg-canvas text-xs text-ink-secondary">
                        <tr>
                            <th class="px-5 py-3 font-medium">Pengguna</th>
                            <th class="px-5 py-3 font-medium">Kontak</th>
                            <th class="px-5 py-3 font-medium">Peran</th>
                            <th class="px-5 py-3 font-medium">Terdaftar</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($users as $item)
                            <tr class="transition hover:bg-subtle/50">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if ($item->avatarUrl())
                                            <img src="{{ $item->avatarUrl() }}" alt="{{ $item->nama }}" class="size-9 rounded-full border border-hairline object-cover">
                                        @else
                                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink font-display text-xs font-bold text-white">
                                                {{ $item->initials() }}
                                            </span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-ink">
                                                {{ $item->nama }}
                                                @if ($item->id === auth()->id())
                                                    <span class="ml-1 rounded bg-court-tint px-1.5 py-0.5 text-[10px] font-semibold text-court">Anda</span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-ink-secondary">{{ $item->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-xs text-ink-secondary">{{ $item->no_telp ?: '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 font-mono text-[11px] font-semibold uppercase tracking-label',
                                        'bg-court-tint text-court' => $item->role === 'admin',
                                        'bg-subtle text-ink-secondary' => $item->role !== 'admin',
                                    ])>
                                        {{ $item->role }}
                                        @if ($item->kode_admin)
                                            · {{ $item->kode_admin }}
                                        @endif
                                    </span>
                                </td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-xs text-ink-secondary">
                                    {{ $item->tanggal_daftar?->translatedFormat('d M Y') ?? $item->created_at?->translatedFormat('d M Y') ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $item) }}" class="btn-ghost px-3 py-1.5 text-xs">Ubah</a>
                                        @if ($item->id !== auth()->id())
                                            <form action="{{ route('admin.users.destroy', $item) }}" method="POST"
                                                  onsubmit="return confirm('Hapus pengguna {{ addslashes($item->nama) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs text-[#B91C1C] hover:bg-[#FEE2E2]">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-hairline px-5 py-3.5">
                    {{ $users->links() }}
                </div>
            @endif
        @else
            <div class="p-6">
                <x-empty-state title="Tidak ada pengguna ditemukan"
                               description="Coba ubah filter peran atau kata kunci pencarian.">
                    <a href="{{ route('admin.users.create') }}" class="btn-primary">Tambah pengguna</a>
                </x-empty-state>
            </div>
        @endif
    </section>
@endsection
