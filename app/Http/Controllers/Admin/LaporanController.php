<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanBookingExport;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\KategoriOlahraga;
use App\Services\BookingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Rekap laporan transaksi booking & pendapatan di panel Admin,
 * sekaligus ekspor ke PDF (DomPDF A4 landscape) dan Excel (.xlsx via Maatwebsite/Excel).
 */
class LaporanController extends Controller
{
    /**
     * Halaman rekap laporan web (GET /admin/laporan -> resources/views/admin/laporan/index.blade.php).
     */
    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $filters = $this->extractFilters($request);
        $bookings = $this->queryFilteredBookings($filters)->get();
        $summary = $this->computeSummary($bookings);
        $kategoris = KategoriOlahraga::query()->orderBy('nama_kategori')->get();

        return view('admin.laporan.index', [
            'filters' => $filters,
            'bookings' => $bookings,
            'summary' => $summary,
            'kategoris' => $kategoris,
        ]);
    }

    /**
     * Unduh laporan dalam format PDF A4 landscape memakai filter yang sama dengan halaman web.
     */
    public function exportPdf(Request $request, BookingService $bookingService): Response
    {
        $bookingService->expireOverdueBookings();

        $filters = $this->extractFilters($request);
        $bookings = $this->queryFilteredBookings($filters)->get();
        $summary = $this->computeSummary($bookings);

        $pdf = Pdf::loadView('pdf.laporan-booking', [
            'filters' => $filters,
            'bookings' => $bookings,
            'summary' => $summary,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("Laporan-Booking-{$filters['dari']}-sd-{$filters['sampai']}.pdf");
    }

    /**
     * Unduh laporan dalam format spreadsheet Excel (.xlsx) melalui class LaporanBookingExport.
     */
    public function exportExcel(Request $request, BookingService $bookingService): BinaryFileResponse
    {
        $bookingService->expireOverdueBookings();

        $filters = $this->extractFilters($request);
        $bookings = $this->queryFilteredBookings($filters)->get();

        return Excel::download(
            new LaporanBookingExport($bookings),
            "Laporan-Booking-{$filters['dari']}-sd-{$filters['sampai']}.xlsx"
        );
    }

    /**
     * Memvalidasi parameter filter (rentang tanggal default awal bulan s.d. hari ini, status default 'valid').
     * Jika user membalik urutan tanggal (dari > sampai), otomatis ditukar.
     *
     * @return array{dari: string, sampai: string, status: string, kategori_id: ?int}
     */
    private function extractFilters(Request $request): array
    {
        $validated = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:valid,semua,menunggu_bayar,menunggu_verifikasi,terkonfirmasi,selesai,ditolak,dibatalkan,kedaluwarsa'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_olahraga,id'],
        ]);

        $dari = $validated['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $validated['sampai'] ?? now()->toDateString();

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'status' => $validated['status'] ?? 'valid',
            'kategori_id' => isset($validated['kategori_id']) ? (int) $validated['kategori_id'] : null,
        ];
    }

    /**
     * Satu query builder bersama untuk tampilan web, PDF, dan Excel agar angka laporan selalu identik.
     */
    private function queryFilteredBookings(array $filters): Builder
    {
        return Booking::query()
            ->with(['member', 'promo', 'detailBookings.lapangan.kategori', 'pembayaran.metode', 'refund'])
            ->whereDate('tanggal_booking', '>=', $filters['dari'])
            ->whereDate('tanggal_booking', '<=', $filters['sampai'])
            ->when($filters['status'] === 'valid', fn (Builder $q) => $q->whereIn('status_booking', ['terkonfirmasi', 'selesai']))
            ->when(
                ! in_array($filters['status'], ['valid', 'semua'], true),
                fn (Builder $q) => $q->where('status_booking', $filters['status'])
            )
            ->when(
                $filters['kategori_id'] !== null,
                fn (Builder $q) => $q->whereHas(
                    'detailBookings.lapangan',
                    fn (Builder $l) => $l->where('kategori_id', $filters['kategori_id'])
                )
            )
            ->orderByDesc('tanggal_booking')
            ->orderByDesc('id');
    }

    /**
     * Menghitung ringkasan angka (total transaksi, omzet transaksi valid, diskon, dana terbayar bersih, dan total refund).
     *
     * @param  Collection<int, Booking>  $bookings
     * @return array{total_transaksi: int, total_valid: int, total_omzet: float, total_diskon: float, total_terbayar: float, total_refund: float, jumlah_refund: int}
     */
    private function computeSummary(Collection $bookings): array
    {
        $validBookings = $bookings->filter(fn (Booking $b) => in_array($b->status_booking, ['terkonfirmasi', 'selesai'], true));
        $refundedBookings = $bookings->filter(fn (Booking $b) => $b->refund?->status_refund === 'disetujui');

        return [
            'total_transaksi' => $bookings->count(),
            'total_valid' => $validBookings->count(),
            'total_omzet' => (float) $validBookings->sum('total_bayar'),
            'total_diskon' => (float) $validBookings->sum('potongan_diskon'),
            'total_terbayar' => (float) $bookings
                ->filter(fn (Booking $b) => $b->pembayaran?->status_verifikasi === 'diterima' && $b->refund?->status_refund !== 'disetujui')
                ->sum(fn (Booking $b) => (float) $b->pembayaran->jumlah_bayar),
            'total_refund' => (float) $refundedBookings->sum(fn (Booking $b) => (float) $b->refund->nominal_refund),
            'jumlah_refund' => $refundedBookings->count(),
        ];
    }
}
