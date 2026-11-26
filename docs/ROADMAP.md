# Roadmap Pengembangan Terpadu — LapangIn

Roadmap ini menyelaraskan jadwal praktikum **Web Programming II (697)** dan **Pengembangan Sistem Berorientasi Objek / PSBO (397)** agar 1 proyek menghasilkan nilai optimal di kedua mata kuliah.

---

## Ringkasan Sinkronisasi Dua Mata Kuliah

| Fase | Target Pertemuan | Fokus Web Programming II (Aplikasi) | Fokus PSBO (Desain, UML & Laporan) |
| :--- | :--- | :--- | :--- |
| **Fase 0** | Persiapan & UI/UX | Setup Laravel 11, Tailwind CSS, dokumentasi proyek, layout & komponen prototipe UI/UX | Finalisasi Class Diagram & sinkronisasi Use Case |
| **Fase 1** | **Pertemuan 10** | 8 Migrations + Seeders, Auth (Login/Register/Logout), Middleware Role, Edit Profil & Ganti Password | Use Case Diagram (+ Spesifikasi & Skenario) & Activity Diagram |
| **Fase 2** | **Pertemuan 11** | CRUD Data Master Admin (Kategori, Lapangan, Metode Bayar, Promo, User) + Katalog Depan & Cek Slot | Sequence Diagram, Component Diagram, Deployment Diagram & Bab I–II.B Makalah |
| **Fase 3** | **Pertemuan 12** | Booking Multi-Slot Anti-Bentrok, Tarif Siang/Malam, Promo, Auto-Expired, Upload Bukti, Verifikasi Admin, Export PDF & Excel | Pengujian White Box (PHPUnit + Flowgraph) & Black Box (Bab II.C) |
| **Fase 4** | **Pertemuan 13–15** | Finalisasi bugfix, responsive check, demo program & pengumpulan link proyek ke Google Drive | Bab II.D–IV Makalah Lengkap, Slide Presentasi & Presentasi Final Proyek |

---

## Rincian Checklist per Fase

### Fase 0 — Setup, Dokumentasi & UI/UX Blueprint *(Selesai)*
- [x] Setup project Laravel 11 di `/home/abudan/Workspace/Project/booking-lapangan`
- [x] Konfigurasi `.gitignore` aman (`.env`, kredensial, dan `docs/PRD.md`)
- [x] Menyusun dokumentasi lengkap (`DESIGN.md`, `DATABASE.md`, `USER-STORIES.md`, `ARCHITECTURE.md`, `ROADMAP.md`)
- [x] Pasang Google Fonts & token Tailwind dari `docs/DESIGN.md`
- [x] Bangun 3 layout master Blade (`app`, `auth`, `admin`) & komponen UI reusable
- [x] Buat prototipe interaktif halaman Beranda, Katalog, Detail Slot Picker, dan Dashboard Admin

### Fase 1 — Database, Auth & Manajemen Profil *(Selesai — Target P10)*
- [x] Konfigurasi database MariaDB/MySQL di `.env` (`db_lapangin`)
- [x] Buat 8 file migration & 8 Eloquent Model lengkap dengan relasi
- [x] Buat Seeder data realistis (1 Admin, 2 Member, 4 Kategori, 6 Lapangan, 3 Metode Bayar, 2 Promo)
- [x] Implementasi Register, Login, Logout, `EnsureRole` middleware
- [x] Implementasi halaman Edit Profil, upload foto profil, dan Ganti Password

### Fase 2 — Data Master & Katalog Lapangan *(Selesai — Target P11)*
- [x] CRUD Kategori Olahraga, Lapangan (upload foto & tarif siang/malam), Promo, Metode Pembayaran, dan User
- [x] Hubungkan halaman Beranda & Katalog Front-End dengan database + filter kategori/pencarian
- [x] Hubungkan Detail Lapangan + slot jam `07:00–23:00` ke query `detail_booking`

### Fase 3 — Transaksi, Anti-Bentrok, Verifikasi & Laporan *(Target P12)*
- [x] Implementasi `PricingService`, `PromoService`, `BookingService`, dan `PaymentService`
- [x] Transaksi booking multi-slot dalam `DB::transaction()` + auto-expired `batas_bayar`
- [x] Upload bukti bayar (`dp` / `lunas`), halaman lacak kode booking, & halaman verifikasi Admin
- [x] Pasang `barryvdh/laravel-dompdf`, `maatwebsite/excel`, dan `yajra/laravel-datatables-oracle`
- [x] Cetak Bukti Booking PDF (Member) & Export Laporan PDF / Excel (Admin)

### Fase 4 — Testing, Polish & Pengumpulan Final *(Target P13–P15)*
- [x] Tulis unit & feature test PHPUnit untuk White Box & verifikasi seluruh skenario Black Box
- [x] Finalisasi bugfix UI, halaman error kustom (403/404), dan seeder demo (`DemoBookingSeeder`) untuk Web Programming II
- [x] *(Tahap PSBO)* Ambil screenshot seluruh halaman sebagai lampiran desain antarmuka di makalah PSBO
- [x] *(Tahap PSBO)* Finalisasi makalah sesuai `Outline Laporan Tugas Proyek PSBO.docx` & diagram UML lengkap
- [ ] *(Tahap PSBO)* Simulasi demo presentasi untuk kedua mata kuliah & persiapkan paket submission bersih
