@props(['status'])

@php
    $map = [
        'tersedia' => ['Tersedia', 'emerald'],
        'aktif' => ['Aktif', 'emerald'],
        'perawatan' => ['Perawatan', 'slate'],
        'menunggu_bayar' => ['Menunggu bayar', 'amber'],
        'menunggu_verifikasi' => ['Menunggu verifikasi', 'amber'],
        'terkonfirmasi' => ['Terkonfirmasi', 'emerald'],
        'selesai' => ['Selesai', 'slate'],
        'menunggu' => ['Menunggu', 'amber'],
        'diterima' => ['Diterima', 'emerald'],
        'disetujui' => ['Disetujui', 'emerald'],
        'ditolak' => ['Ditolak', 'red'],
        'dibatalkan' => ['Dibatalkan', 'red'],
        'kedaluwarsa' => ['Kedaluwarsa', 'red'],
    ];

    [$label, $tone] = $map[$status] ?? [ucfirst(str_replace('_', ' ', $status)), 'slate'];

    $classes = [
        'emerald' => 'bg-[#DCFCE7] text-[#15803D]',
        'amber' => 'bg-[#FEF3C7] text-[#B45309]',
        'slate' => 'bg-[#F1F5F9] text-[#475569]',
        'red' => 'bg-[#FEE2E2] text-[#B91C1C]',
    ][$tone];

    $dot = [
        'emerald' => 'bg-[#16A34A]',
        'amber' => 'bg-[#D97706]',
        'slate' => 'bg-[#94A3B8]',
        'red' => 'bg-[#DC2626]',
    ][$tone];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium {$classes}"]) }}>
    <span class="size-1.5 rounded-full {{ $dot }}"></span>
    {{ $label }}
</span>
