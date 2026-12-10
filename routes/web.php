<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LapanganController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\MetodePembayaranController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PromoController;
use App\Http\Controllers\Admin\RefundController as AdminRefundController;
use App\Http\Controllers\Admin\UlasanController as AdminUlasanController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Member\BookingController as MemberBookingController;
use App\Http\Controllers\Member\PembayaranController as MemberPembayaranController;
use App\Http\Controllers\Member\RefundController as MemberRefundController;
use App\Http\Controllers\Member\UlasanController as MemberUlasanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Daftar rute web LapangIn: memetakan URL browser ke method Controller yang sesuai.
// Parameter dalam kurung kurawal seperti {slug} atau {kodeBooking} bersifat dinamis
// dan otomatis dikirim ke argumen method di Controller.

// --- 1. Halaman Publik (bisa diakses tanpa login) ---
Route::get('/', [HomeController::class, 'index'])->name('home'); // -> view('home')
Route::get('/lapangan', [HomeController::class, 'catalog'])->name('lapangan.index'); // -> view('lapangan.index')
Route::get('/lapangan/{slug}', [HomeController::class, 'show'])->name('lapangan.show'); // 1 rute + 1 view untuk semua lapangan via slug
Route::get('/lapangan/{slug}/slots', [HomeController::class, 'slots'])->name('lapangan.slots'); // endpoint JSON cek jam kosong real-time
Route::get('/lacak', [HomeController::class, 'track'])->name('booking.track'); // lacak status booking pakai kode (tanpa bocorkan data pribadi)

// --- 2. Autentikasi Tamu (hanya untuk user yang belum login) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// --- 3. Akun Terautentikasi (berlaku untuk member maupun admin) ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// --- 4. Area Member (wajib login + role 'member' dicek oleh middleware EnsureRole) ---
Route::middleware(['auth', 'role:member'])
    ->name('member.')
    ->group(function () {
        Route::get('/booking', [MemberBookingController::class, 'index'])->name('booking.index'); // riwayat booking saya
        Route::post('/booking/preview-promo', [MemberBookingController::class, 'previewPromo'])->name('booking.preview-promo'); // cek potongan promo via AJAX
        Route::post('/booking', [MemberBookingController::class, 'store'])->name('booking.store'); // simpan transaksi booking baru
        Route::get('/booking/{kodeBooking}', [MemberBookingController::class, 'show'])->name('booking.show'); // detail booking & form upload bayar
        Route::post('/booking/{kodeBooking}/batal', [MemberBookingController::class, 'cancel'])->name('booking.cancel'); // batalkan booking milik sendiri
        Route::get('/booking/{kodeBooking}/pdf', [MemberBookingController::class, 'pdf'])->name('booking.pdf'); // unduh bukti booking PDF
        Route::post('/booking/{kodeBooking}/pembayaran', [MemberPembayaranController::class, 'store'])->name('pembayaran.store'); // upload bukti transfer DP/Lunas
        Route::post('/booking/{kodeBooking}/refund', [MemberRefundController::class, 'store'])->name('refund.store'); // ajukan refund sebelum H-2
        Route::get('/booking/{kodeBooking}/reschedule', [MemberBookingController::class, 'rescheduleForm'])->name('booking.reschedule.form'); // halaman pilih jadwal baru sebelum H-2
        Route::post('/booking/{kodeBooking}/reschedule', [MemberBookingController::class, 'reschedule'])->name('booking.reschedule'); // simpan perubahan jadwal atomik
        Route::post('/booking/{kodeBooking}/ulasan', [MemberUlasanController::class, 'store'])->name('ulasan.store'); // kirim review & rating setelah selesai
    });

// --- 5. Area Admin (prefix URL /admin, wajib login + role 'admin') ---
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard'); // ringkasan KPI & antrean terbaru

        // Verifikasi bukti transfer dari member
        Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/{pembayaran}/verifikasi', [AdminPembayaranController::class, 'verify'])->name('pembayaran.verify');

        // Verifikasi pengajuan refund dari member
        Route::get('/refund', [AdminRefundController::class, 'index'])->name('refund.index');
        Route::post('/refund/{refund}/proses', [AdminRefundController::class, 'process'])->name('refund.process');

        // Moderasi ulasan & rating lapangan
        Route::get('/ulasan', [AdminUlasanController::class, 'index'])->name('ulasan.index');
        Route::delete('/ulasan/{ulasan}', [AdminUlasanController::class, 'destroy'])->name('ulasan.destroy');

        // Daftar seluruh booking (server-side DataTables) serta aksi selesai & batal
        Route::get('/booking', [AdminBookingController::class, 'index'])->name('booking.index');
        Route::get('/booking/data', [AdminBookingController::class, 'data'])->name('booking.data'); // JSON untuk Yajra DataTables
        Route::patch('/booking/{booking}/selesai', [AdminBookingController::class, 'complete'])->name('booking.complete');
        Route::patch('/booking/{booking}/batal', [AdminBookingController::class, 'cancel'])->name('booking.cancel');

        // Rekap laporan transaksi & ekspor PDF / Excel
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');
        Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');

        // CRUD data master (index, create, store, edit, update, destroy — tanpa halaman show terpisah)
        Route::resource('kategori', KategoriController::class)->except(['show']);
        Route::resource('lapangan', LapanganController::class)->except(['show']);
        Route::resource('metode-pembayaran', MetodePembayaranController::class)->except(['show']);
        Route::resource('promo', PromoController::class)->except(['show']);
        Route::resource('users', UserController::class)->except(['show']);
    });
