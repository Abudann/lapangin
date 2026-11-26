<?php

namespace App\Exports;

use App\Models\Booking;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanBookingExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, Booking>  $bookings
     */
    public function __construct(
        private readonly Collection $bookings,
    ) {}

    public function collection(): Collection
    {
        return $this->bookings;
    }

    public function headings(): array
    {
        return [
            'Kode Booking',
            'Tanggal Booking',
            'Member',
            'Email Member',
            'Lapangan',
            'Kategori',
            'Jadwal Main',
            'Total Biaya (Rp)',
            'Potongan Diskon (Rp)',
            'Total Bayar (Rp)',
            'Jenis Bayar',
            'Nominal Transfer (Rp)',
            'Status Verifikasi',
            'Status Booking',
        ];
    }

    /**
     * @param  Booking  $booking
     */
    public function map($booking): array
    {
        $firstDetail = $booking->detailBookings->first();
        $lapangan = $firstDetail?->lapangan;
        $jadwalSlots = $booking->detailBookings
            ->map(fn ($d) => $d->tanggal_main->format('d/m/Y') . ' ' . substr((string) $d->jam_mulai, 0, 5) . '-' . substr((string) $d->jam_selesai, 0, 5))
            ->implode(', ');

        $pembayaran = $booking->pembayaran;

        return [
            $booking->kode_booking,
            $booking->tanggal_booking?->format('d/m/Y') ?? '-',
            $booking->member?->nama ?? '-',
            $booking->member?->email ?? '-',
            $lapangan?->nama_lapangan ?? '-',
            $lapangan?->kategori?->nama_kategori ?? '-',
            $jadwalSlots !== '' ? $jadwalSlots : '-',
            (float) $booking->total_biaya,
            (float) $booking->potongan_diskon,
            (float) $booking->total_bayar,
            $pembayaran ? strtoupper($pembayaran->jenis_bayar) : '-',
            $pembayaran ? (float) $pembayaran->jumlah_bayar : 0.0,
            $pembayaran?->status_verifikasi ?? '-',
            $booking->status_booking,
        ];
    }
}
