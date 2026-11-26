<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LapanganController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\MetodePembayaranController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PromoController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Member\BookingController as MemberBookingController;
use App\Http\Controllers\Member\PembayaranController as MemberPembayaranController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lapangan', [HomeController::class, 'catalog'])->name('lapangan.index');
Route::get('/lapangan/{slug}', [HomeController::class, 'show'])->name('lapangan.show');
Route::get('/lapangan/{slug}/slots', [HomeController::class, 'slots'])->name('lapangan.slots');
Route::get('/lacak', [HomeController::class, 'track'])->name('booking.track');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::middleware(['auth', 'role:member'])
    ->name('member.')
    ->group(function () {
        Route::get('/booking', [MemberBookingController::class, 'index'])->name('booking.index');
        Route::post('/booking/preview-promo', [MemberBookingController::class, 'previewPromo'])->name('booking.preview-promo');
        Route::post('/booking', [MemberBookingController::class, 'store'])->name('booking.store');
        Route::get('/booking/{kodeBooking}', [MemberBookingController::class, 'show'])->name('booking.show');
        Route::post('/booking/{kodeBooking}/batal', [MemberBookingController::class, 'cancel'])->name('booking.cancel');
        Route::get('/booking/{kodeBooking}/pdf', [MemberBookingController::class, 'pdf'])->name('booking.pdf');
        Route::post('/booking/{kodeBooking}/pembayaran', [MemberPembayaranController::class, 'store'])->name('pembayaran.store');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/{pembayaran}/verifikasi', [AdminPembayaranController::class, 'verify'])->name('pembayaran.verify');

        Route::get('/booking', [AdminBookingController::class, 'index'])->name('booking.index');
        Route::get('/booking/data', [AdminBookingController::class, 'data'])->name('booking.data');
        Route::patch('/booking/{booking}/selesai', [AdminBookingController::class, 'complete'])->name('booking.complete');
        Route::patch('/booking/{booking}/batal', [AdminBookingController::class, 'cancel'])->name('booking.cancel');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');
        Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');

        Route::resource('kategori', KategoriController::class)->except(['show']);
        Route::resource('lapangan', LapanganController::class)->except(['show']);
        Route::resource('metode-pembayaran', MetodePembayaranController::class)->except(['show']);
        Route::resource('promo', PromoController::class)->except(['show']);
        Route::resource('users', UserController::class)->except(['show']);
    });
