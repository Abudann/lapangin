<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\View\View;

/**
 * Dashboard utama Admin (GET /admin -> resources/views/admin/dashboard.blade.php).
 * Menampilkan 4 kartu KPI, antrean bukti transfer menunggu verifikasi, dan booking terbaru.
 */
class DashboardController extends Controller
{
    /**
     * Menghitung ringkasan KPI harian/bulanan dan memuat data panel dashboard.
     */
    public function index(BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $bookingToday = Booking::query()
            ->whereDate('tanggal_booking', now()->toDateString())
            ->count();

        $pendingCount = Pembayaran::query()
            ->where('status_verifikasi', 'menunggu')
            ->count();

        // Hanya hitung omzet dari transaksi valid (terkonfirmasi & selesai) di bulan berjalan
        $monthlyRevenue = (float) Booking::query()
            ->whereMonth('tanggal_booking', now()->month)
            ->whereYear('tanggal_booking', now()->year)
            ->whereIn('status_booking', ['terkonfirmasi', 'selesai'])
            ->sum('total_bayar');

        $activeCourts = Lapangan::query()->where('status_aktif', true)->count();
        $totalCourts = Lapangan::query()->count();
        $totalMembers = User::query()->where('role', 'member')->count();

        $kpi = [
            [
                'label' => 'Booking hari ini',
                'value' => (string) $bookingToday,
                'meta' => $totalMembers . ' member terdaftar',
                'trend' => 'up',
            ],
            [
                'label' => 'Perlu verifikasi',
                'value' => (string) $pendingCount,
                'meta' => $pendingCount > 0 ? 'Segera tinjau bukti transfer' : 'Antrean bersih',
                'trend' => $pendingCount > 0 ? 'warn' : 'up',
            ],
            [
                'label' => 'Pendapatan bulan ini',
                'value' => 'Rp' . number_format($monthlyRevenue, 0, ',', '.'),
                'meta' => now()->locale('id')->translatedFormat('F Y'),
                'trend' => 'flat',
            ],
            [
                'label' => 'Lapangan aktif',
                'value' => "{$activeCourts} / {$totalCourts}",
                'meta' => 'Siap dipesan online',
                'trend' => $activeCourts > 0 ? 'up' : 'warn',
            ],
        ];

        $queue = Pembayaran::query()
            ->with(['booking.member', 'booking.detailBookings.lapangan', 'metode'])
            ->where('status_verifikasi', 'menunggu')
            ->latest('tanggal_bayar')
            ->take(8)
            ->get();

        $recentBookings = Booking::query()
            ->with(['member', 'detailBookings.lapangan'])
            ->latest('id')
            ->take(6)
            ->get();

        $lapangan = Lapangan::query()
            ->with('kategori')
            ->orderByDesc('status_aktif')
            ->orderBy('nama_lapangan')
            ->get();

        return view('admin.dashboard', [
            'kpi' => $kpi,
            'queue' => $queue,
            'recentBookings' => $recentBookings,
            'lapangan' => $lapangan,
        ]);
    }
}
