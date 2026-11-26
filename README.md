# LapangIn — Sistem Informasi Booking Lapangan Olahraga

Aplikasi web full-stack berbasis **Laravel 11** untuk manajemen penyewaan dan reservasi jadwal lapangan olahraga (*Futsal, Badminton, Mini Soccer, Padel, Basket*) secara online dengan validasi anti-bentrok, tarif dinamis siang/malam, kode promo, verifikasi pembayaran oleh admin, serta pelaporan PDF dan Excel.

Proyek ini dikembangkan untuk memenuhi Tugas Proyek terpadu pada mata kuliah **Web Programming II (697)** dan **Pengembangan Sistem Berorientasi Objek / PSBO (397)** — Program Studi Informatika, Fakultas Teknologi Informasi, Universitas Nusa Mandiri.

---

## Fitur Utama

* **Katalog & Cek Ketersediaan Real-Time:** Pengunjung dapat menelusuri daftar lapangan berdasarkan kategori olahraga, mencari lokasi, serta melihat slot jam yang tersedia atau sudah terisi pada tanggal tertentu.
* **Booking Multi-Slot Anti-Bentrok:** Member dapat memilih satu atau beberapa slot jam bermain, mendapatkan kalkulasi otomatis tarif **siang (`< 18:00`)** dan **malam (`>= 18:00`)**, serta mencegah bentrokan jadwal pada lapangan dan tanggal yang sama.
* **Kode Promo & Batas Waktu Bayar:** Mendukung penerapan voucher diskon dengan validasi masa berlaku, minimal transaksi, dan kuota, serta batas waktu pembayaran otomatis (*auto-expired*).
* **Pembayaran Semi-Otomatis & Verifikasi Admin:** Member memilih metode pembayaran (Transfer Bank / QRIS / E-Wallet), mengunggah bukti transfer (DP atau Lunas), lalu Admin memverifikasi (*Terima* / *Tolak* dengan catatan) dari panel backend.
* **Bukti Booking & Laporan:** Member dapat mencetak **Bukti Booking PDF** (`barryvdh/laravel-dompdf`), sementara Admin dapat mengekspor rekap transaksi ke **PDF** dan **Excel** (`maatwebsite/excel`) serta memantau tabel interaktif (`yajra/laravel-datatables-oracle`).

---

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend Framework** | Laravel 11.x (PHP 8.2+) |
| **Frontend & Styling** | Blade Templates, Tailwind CSS 3.x, Alpine.js 3.x, Vite 6 |
| **Database** | MariaDB / MySQL (atau SQLite untuk pengembangan awal) |
| **Paket Laravel Pendukung** | `barryvdh/laravel-dompdf`, `maatwebsite/excel`, `yajra/laravel-datatables-oracle` |
| **Pengujian** | PHPUnit 11 (Unit & Feature Testing) |

---

## Struktur Direktori Utama

```text
booking-lapangan/
├── app/
│   ├── Http/Controllers/      # Auth, Front-End, Member, & Admin Controllers
│   ├── Models/                # 8 Eloquent Models (User, Lapangan, Booking, dll.)
│   └── Services/              # Logika bisnis: Booking, Pricing, Promo, Payment
├── database/
│   ├── migrations/            # 8 tabel utama sistem
│   └── seeders/               # Data dummy kategori, lapangan, promo, & user
├── docs/                      # Dokumentasi desain UI/UX, arsitektur, DB, & roadmap
├── resources/
│   ├── css/                   # Konfigurasi Tailwind & token desain
│   ├── js/                    # Interaktivitas slot picker & UI
│   └── views/                 # Template Blade (layouts, auth, front, member, admin)
└── routes/web.php             # Peta routing aplikasi
```

---

## Indeks Dokumentasi

Seluruh rancangan teknis dan desain tersedia di folder `docs/`:

* [**Design System & UI/UX Blueprint (`docs/DESIGN.md`)**](docs/DESIGN.md) — Palet warna, tipografi, komponen, wireframe halaman, aturan *anti-AI-slop*, dan urutan implementasi tampilan.
* [**Skema Database & Eloquent (`docs/DATABASE.md`)**](docs/DATABASE.md) — ERD Mermaid, spesifikasi lengkap 8 tabel (pemetaan dari 10 class UML), indeks anti-bentrok, dan relasi antar model.
* [**User Stories & Acceptance Criteria (`docs/USER-STORIES.md`)**](docs/USER-STORIES.md) — Skenario kebutuhan pengguna per aktor (`Pengunjung`, `Member`, `Admin`) sebagai acuan pengembangan dan pengujian Black Box.
* [**Arsitektur Sistem & Rencana Testing (`docs/ARCHITECTURE.md`)**](docs/ARCHITECTURE.md) — Pola MVC + Service Layer, struktur folder, peta routing, dan strategi pengujian White Box & Black Box.
* [**Roadmap Pengerjaan (`docs/ROADMAP.md`)**](docs/ROADMAP.md) — Jadwal sinkronisasi milestone **Web Programming II (P10–P15)** dan **PSBO (P10–P15)**.

---

## Instalasi & Menjalankan Secara Lokal

1. **Salin konfigurasi environment dan sesuaikan koneksi database di `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
2. **Instal dependensi PHP dan aset frontend:**
   ```bash
   composer install
   bun install   # atau: npm install
   ```
3. **Jalankan migrasi database, seeder, dan symlink penyimpanan publik:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
4. **Jalankan build aset, pengujian otomatis, dan server pengembangan lokal:**
   ```bash
   bun run build   # atau: bun run dev di terminal terpisah
   php artisan test
   php artisan serve
   ```
5. Buka aplikasi di `http://127.0.0.1:8000`.
