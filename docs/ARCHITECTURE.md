# Arsitektur Sistem & Rencana Pengujian — LapangIn

Dokumen ini menjelaskan arsitektur perangkat lunak aplikasi **LapangIn** berbasis **Laravel 11**, struktur direktori, lapisan layanan (*Service Layer*), peta routing, serta rancangan pengujian **White Box** dan **Black Box** untuk kebutuhan laporan PSBO.

---

## 1. Pola Arsitektur: MVC + Service Layer

Agar kode tetap rapi, mudah diuji secara unit (*unit testable*), dan tidak menumpuk logika bisnis di Controller, aplikasi memakai pola **MVC + Service Layer**:

```text
HTTP Request
   │
   ▼
Middleware (Auth / RoleMiddleware: admin | member)
   │
   ▼
FormRequest / Validasi Input
   │
   ▼
Controller (Mengatur alur HTTP & memilih View / Redirect)
   │
   ▼
Service Layer (Logika bisnis inti & DB::transaction)
   ├── PricingService   → Hitung tarif siang/malam per slot & subtotal
   ├── PromoService     → Validasi kode promo & kalkulasi potongan
   ├── BookingService   → Cek bentrok slot, auto-expired, simpan booking
   └── PaymentService   → Simpan bukti bayar & proses verifikasi admin
   │
   ▼
Eloquent Models (8 Model → 8 Tabel MariaDB/MySQL)
   │
   ▼
Blade Views (Tailwind CSS) / DomPDF / Maatwebsite Excel
```

> **Keterkaitan dengan Class Diagram PSBO:** Pemisahan logika ke `PricingService`, `PromoService`, `BookingService`, dan `PaymentService` merepresentasikan method operasi yang didefinisikan pada class `Lapangan`, `Promo`, `Booking`, `DetailBooking`, dan `Pembayaran` di Class Diagram.

---

## 2. Struktur Direktori yang Direncanakan

```text
app/
├── Exports/
│   └── LaporanBookingExport.php          # Export Excel (maatwebsite/excel)
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php            # Login, Register, Logout
│   │   ├── ProfileController.php         # Edit Profil & Ganti Password
│   │   ├── HomeController.php            # Beranda, Katalog, Detail & Cek Slot, Lacak
│   │   ├── Member/
│   │   │   ├── BookingController.php     # Checkout, Riwayat, Batalkan, Cetak PDF
│   │   │   └── PembayaranController.php  # Upload bukti transfer
│   │   └── Admin/
│   │       ├── DashboardController.php
│   │       ├── KategoriController.php
│   │       ├── LapanganController.php
│   │       ├── MetodePembayaranController.php
│   │       ├── PromoController.php
│   │       ├── UserController.php
│   │       ├── BookingController.php     # Monitoring booking & ubah status selesai
│   │       ├── PembayaranController.php  # Antrean verifikasi Terima/Tolak
│   │       └── LaporanController.php     # Filter laporan + Export PDF & Excel
│   └── Middleware/
│       └── EnsureRole.php                # Proteksi role admin / member
├── Models/
│   ├── User.php
│   ├── KategoriOlahraga.php
│   ├── Lapangan.php
│   ├── Promo.php
│   ├── MetodePembayaran.php
│   ├── Booking.php
│   ├── DetailBooking.php
│   └── Pembayaran.php
└── Services/
    ├── SlotAvailabilityService.php
    ├── PricingService.php
    ├── PromoService.php
    ├── BookingService.php
    └── PaymentService.php
```

---

## 3. Peta Routing Aktual (`routes/web.php`)

### Publik (Tanpa Login)
* `GET /` — Halaman Beranda
* `GET /lapangan` — Katalog Lapangan & Filter Kategori/Lokasi
* `GET /lapangan/{slug}` — Detail Lapangan & Slot Picker per Tanggal
* `GET /lapangan/{slug}/slots` — Endpoint JSON slot tersedia untuk tanggal pilihan
* `GET /lacak` — Halaman Lacak Status via Kode Booking (tanpa data kontak pribadi)

### Autentikasi & Profil
* `GET /login`, `POST /login` — Masuk akun (mendukung `?redirect=/...` aman untuk alur tamu → detail lapangan)
* `GET /register`, `POST /register` — Registrasi Member
* `POST /logout` — Keluar sesi
* `GET /profil`, `PUT /profil`, `PUT /profil/password` — Manajemen Profil (`auth`)

### Member (`auth`, `role:member`)
* `GET /booking` — Daftar riwayat booking milik member
* `POST /booking/preview-promo` — Cek validitas promo & estimasi potongan
* `POST /booking` — Simpan transaksi booking multi-slot
* `GET /booking/{kodeBooking}` — Detail transaksi, countdown batas bayar, & form upload bukti
* `POST /booking/{kodeBooking}/pembayaran` — Upload bukti pembayaran (`dp` / `lunas`)
* `POST /booking/{kodeBooking}/batal` — Batalkan booking (`menunggu_bayar` / `ditolak`)
* `GET /booking/{kodeBooking}/pdf` — Unduh Bukti Booking PDF (setelah terkonfirmasi)

### Admin (`auth`, `role:admin`, prefix `/admin`)
* `GET /admin` — Dashboard KPI & antrean hari ini
* `resource` CRUD: `kategori`, `lapangan`, `metode-pembayaran`, `promo`, `users`
* `GET /admin/booking`, `GET /admin/booking/data` — Monitoring booking (`yajra/laravel-datatables-oracle` JSON)
* `PATCH /admin/booking/{booking}/selesai`, `PATCH /admin/booking/{booking}/batal` — Selesaikan sesi atau batalkan booking bermasalah
* `GET /admin/pembayaran`, `POST /admin/pembayaran/{pembayaran}/verifikasi` — Verifikasi bayar (`diterima` / `ditolak`)
* `GET /admin/laporan` — Halaman filter laporan
* `GET /admin/laporan/pdf`, `GET /admin/laporan/excel` — Export laporan resmi

---

## 4. Paket Laravel Tambahan (Tahap Implementasi Backend)

Sesuai standar modul **Web Programming II**:
```bash
composer require barryvdh/laravel-dompdf maatwebsite/excel yajra/laravel-datatables-oracle
```

---

## 5. Rencana Pengujian (Bahan Bab II.C Laporan PSBO)

### A. Pengujian White Box (Basis Path & Unit Testing PHPUnit)
Fokus pengujian alur logika bercabang (*Cyclomatic Complexity*) pada Service Layer:
1. **`PricingService::hitungTarifPerJam()` & `hitungRincianSlots()`**:
   * Jalur 1: Jam mulai `< 18:00` → pakai `harga_siang`.
   * Jalur 2: Jam mulai `>= 18:00` → pakai `harga_malam`.
   * Jalur 3: Multi-slot lintas batas `17:00–19:00` → jam ke-1 tarif siang + jam ke-2 tarif malam.
   * Jalur 4: Opsi bayar `dp` (50%) vs `lunas` (100%) via `hitungJumlahBayar()`.
2. **`BookingService::isBentrok()`, `expireOverdueBookings()`, `cancelByAdmin()`**:
   * Jalur 1: Tidak ada irisan jam → `false` (boleh pesan).
   * Jalur 2: Ada irisan jam dengan status aktif → `true` (ditolak).
   * Jalur 3: Jam sama tetapi status booking `dibatalkan` / `kedaluwarsa` / `ditolak` / overdue → `false` (boleh pesan).
3. **`PromoService::validasiPromo()`**:
   * Uji semua cabang: kosong, kode tidak ditemukan, non-aktif, kadaluarsa tanggal, kuota `0`, total `< min_transaksi`, dan kondisi valid.

### B. Pengujian Black Box (Skenario Fungsional)
Menguji kesesuaian input–output pada antarmuka terhadap *Acceptance Criteria* di `docs/USER-STORIES.md`:
* Login valid/invalid dan proteksi akses silang role (`Member` mencoba akses `/admin`).
* Booking slot yang sudah dipesan bersamaan (harus gagal dengan pesan bentrok).
* Upload bukti bayar format tidak sesuai / ukuran `> 2 MB` (harus ditolak validator).
* Verifikasi `Terima` & `Tolak` oleh Admin serta keakuratan file PDF/Excel hasil ekspor.
