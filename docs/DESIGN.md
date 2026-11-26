# Design System & UI/UX Blueprint — LapangIn

Dokumen ini menjadi panduan tunggal perancangan antarmuka (*User Interface*) dan pengalaman pengguna (*User Experience*) untuk aplikasi **LapangIn — Sistem Informasi Booking Lapangan Olahraga**. Seluruh halaman Front-End (Pengunjung & Member) maupun Back-End (Admin Panel) harus mengikuti sistem desain ini agar konsisten, cepat dipahami, dan jauh dari tampilan template generik.

---

## 1. Filosofi Desain & Aturan Anti-AI-Slop

Tema visual yang diusung adalah **Sport Editorial / Modern Turf**: bersih, terang, berkarakter lapangan olahraga profesional, dengan fokus pada keterbacaan jadwal dan kejelasan harga.

### Larangan Tegas (*Anti-AI-Slop*)
1. **Dilarang memakai template Bootstrap/AdminLTE kaku** pada halaman publik maupun layout admin — seluruh layout dibangun custom dengan Tailwind CSS sesuai token di dokumen ini.
2. **Dilarang memakai warna murni standar browser** (`red`, `blue`, `green`, `#0000FF`) atau kombinasi gradasi ungu-biru neon generik.
3. **Dilarang menumpuk shadow berat** (`shadow-2xl` hitam pekat pada setiap kartu); gunakan batas rambut (*hairline border* `1px`) dipadukan dengan shadow tipis bernuansa hijau-abu lembut.
4. **Dilarang memakai font default browser** (`Times New Roman` atau `Arial` pada UI web) serta wajib mengatur *whitespace* yang lega antar blok konten.
5. **Setiap angka penting** (jam slot, durasi, kode booking, dan nominal Rupiah) wajib memakai font monospace atau `tabular-nums` agar kolom angka sejajar rapi.

---

## 2. Design Tokens (Warna, Tipografi, & Ruang)

### A. Palet Warna (*Curated Sport Palette*)

| Token | Hex | Peran & Pemakaian |
| :--- | :--- | :--- |
| `--bg-canvas` | `#F8F9F7` | Latar belakang utama halaman (*Warm Alabaster*, tidak putih silau) |
| `--bg-surface` | `#FFFFFF` | Latar kartu, panel formulir, tabel, dan modal |
| `--bg-subtle` | `#F1F4EF` | Latar baris tabel selang-seling, input non-aktif, dan *hover state* netral |
| `--border-hairline` | `#E4E7E2` | Garis tepi kartu, pembatas sidebar, dan garis pemisah tabel |
| `--text-primary` | `#111814` | Judul utama, label penting, dan isi teks utama (*Deep Charcoal*) |
| `--text-secondary` | `#5A655E` | Subjudul, metadata lokasi/kategori, keterangan waktu |
| `--text-muted` | `#8A948E` | Placeholder input, label non-aktif, keterangan kecil |
| `--brand-primary` | `#0F766E` | Aksi utama (CTA Booking, Simpan, Verifikasi) — *Court Emerald* |
| `--brand-hover` | `#115E59` | State hover tombol utama dan tautan aktif |
| `--brand-tint` | `#CCFBF1` / `#F0FDFA` | Badge kategori aktif, highlight slot terpilih, menu sidebar aktif |

### B. Warna Status Semantik

| Status | Hex Teks / Aksen | Latar Badge (`-50` / Tint) | Digunakan Untuk |
| :--- | :--- | :--- | :--- |
| **Tersedia / Lunas / Disetujui** | `#15803D` | `#DCFCE7` | Slot kosong, booking terkonfirmasi, pembayaran valid, lapangan aktif |
| **Menunggu / Tarif Malam** | `#B45309` | `#FEF3C7` | Menunggu bayar, menunggu verifikasi admin, badge tarif jam malam (`>= 18:00`) |
| **Selesai / Lewat** | `#475569` | `#F1F5F9` | Transaksi selesai, jam bermain sudah lewat pada hari ini |
| **Ditolak / Batal / Penuh** | `#DC2626` | `#FEE2E2` | Slot sudah dibooking (*booked*), kuota promo habis, bukti transfer ditolak, kadaluarsa |

### C. Tipografi (Google Fonts)

Muat tiga keluarga font di `<head>` layout master:
1. **`Plus Jakarta Sans`** (`600, 700, 800`): Heading halaman, nama lapangan, angka KPI dashboard.
2. **`Inter`** (`400, 500, 600`): Teks paragraf, label formulir, tombol, tabel data, navigasi.
3. **`JetBrains Mono`** (`500, 600`): Kode booking (`BK-20261119-001`), kode promo, rentang jam slot (`19:00 - 20:00`), dan nominal harga dengan kelas Tailwind `tabular-nums`.

#### Skala Tipografi
* **Hero Display:** `36px` (mobile) / `48px` (desktop), `font-bold`, `tracking-tight`, `leading-[1.12]`.
* **Page Title (`h1`):** `24px–28px`, `font-bold`, `tracking-tight`.
* **Section Heading (`h2`):** `18px–20px`, `font-semibold`.
* **Card Title (`h3`):** `16px`, `font-semibold`.
* **Body UI:** `14px`, `leading-relaxed` (`1.6`).
* **Caption / Badge:** `12px`, `font-medium`.

### D. Border Radius, Elevation, & Spacing
* **Container Maksimal:** `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8` (padding vertikal antar section `py-12` s/d `py-16`).
* **Radius Konsisten:**
  * Input, tombol, badge slot: `rounded-lg` (`8px`).
  * Kartu lapangan, panel ringkasan, kartu KPI: `rounded-xl` (`12px`).
  * Hero banner, modal dialog: `rounded-2xl` (`16px`).
* **Elevation Halus:** `shadow-[0_1px_2px_rgba(17,24,20,0.05)]` pada kondisi diam, naik ke `shadow-[0_8px_24px_rgba(17,24,20,0.08)]` saat hover pada kartu interaktif.

### E. Konfigurasi Awal `tailwind.config.js`
```js
theme: {
  extend: {
    fontFamily: {
      display: ['"Plus Jakarta Sans"', 'sans-serif'],
      sans: ['Inter', 'sans-serif'],
      mono: ['"JetBrains Mono"', 'monospace'],
    },
    colors: {
      canvas: '#F8F9F7',
      surface: '#FFFFFF',
      subtle: '#F1F4EF',
      hairline: '#E4E7E2',
      ink: {
        DEFAULT: '#111814',
        secondary: '#5A655E',
        muted: '#8A948E',
      },
      emeraldcourt: {
        DEFAULT: '#0F766E',
        hover: '#115E59',
        tint: '#F0FDFA',
        ring: '#99F6E4',
      },
    },
  },
}
```

---

## 3. Micro-Interactions & Aksesibilitas

1. **Transisi Halus:** Semua elemen klik memakai `transition-all duration-150 ease-out`. Kartu lapangan di katalog terangkat ringan `-translate-y-0.5` saat hover tanpa pergeseran layout.
2. **Tactile Press:** Tombol utama menerapkan `active:scale-[0.98]` agar terasa responsif saat ditekan.
3. **Slot Picker Feedback:** Saat user mengklik slot jam kosong, slot langsung berubah ke gaya terpilih (border `#0F766E` `2px`, latar `#F0FDFA`, ikon centang kecil) sekaligus memperbarui panel ringkasan biaya secara langsung tanpa reload halaman.
4. **Focus Ring Aksesibel:** Semua input dan tombol memakai `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F766E] focus-visible:ring-offset-2`.
5. **Empty & Loading State:** Jika hasil filter lapangan kosong atau belum ada transaksi, tampilkan komponen *empty state* bersih (ikon tipis + pesan singkat + tombol reset filter) — bukan tabel kosong mentah.

---

## 4. Arsitektur Halaman & Wireframe Struktur

### A. Peta Halaman Aplikasi

| Area | Halaman | Aktor | Fungsi Utama |
| :--- | :--- | :--- | :--- |
| **Front-End** | Beranda (`/`) | Pengunjung, Member | Hero + quick search, filter kategori, lapangan unggulan, 3 langkah booking |
| **Front-End** | Katalog Lapangan (`/lapangan`) | Pengunjung, Member | Grid lapangan, filter kategori/lokasi/rentang harga, status aktif |
| **Front-End** | Detail Lapangan & Slot Picker (`/lapangan/{id}`) | Pengunjung, Member | Galeri/info tarif siang & malam, pilih tanggal, grid slot jam 07:00–23:00, sticky summary |
| **Auth** | Login, Register & Profil | Semua | Form split minimal (ilustrasi/ringkasan kiri, form kanan), edit profil & ganti password |
| **Member** | Checkout & Pembayaran (`/booking/checkout`, `/booking/{kode}`) | Member | Cek rincian slot, input kode promo, pilih metode bayar & jenis bayar (DP/Lunas), timer batas bayar, upload bukti transfer, cetak bukti PDF |
| **Member** | Riwayat Booking (`/member/booking`) | Member | Daftar transaksi beserta badge status, filter status, tombol lacak/upload/cetak PDF |
| **Admin** | Dashboard (`/admin`) | Admin | 4 kartu KPI hari ini, antrean verifikasi cepat, jadwal main hari ini |
| **Admin** | Data Master (`/admin/kategori`, `/lapangan`, `/metode-pembayaran`, `/promo`, `/users`) | Admin | Tabel terstruktur + aksi Tambah/Edit/Nonaktifkan dengan konfirmasi jelas |
| **Admin** | Transaksi & Verifikasi (`/admin/booking`, `/admin/pembayaran`) | Admin | Preview bukti transfer dalam modal, tombol Setujui / Tolak dengan catatan admin |
| **Admin** | Laporan (`/admin/laporan`) | Admin | Filter rentang tanggal & status, ringkasan omzet, tombol Export PDF & Export Excel |

---

### B. Wireframe Struktur Halaman Kunci

#### 1. Beranda (`/`)
```text
+------------------------------------------------------------------------------+
| [LapangIn]     Beranda   Katalog Lapangan   Cara Booking    [Masuk] [Daftar] |
+------------------------------------------------------------------------------+
|  HERO SECTION (2 Kolom Asimetris, latar #F8F9F7)                             |
|  Kiri: Badge kecil "Booking Online Tanpa Antre"                              |
|        H1: "Pesan Lapangan Olahraga Favoritmu dalam Hitungan Detik"          |
|        Subjudul + Quick Search Bar: [Pilih Kategori v] [Tanggal] [Cari Slot] |
|  Kanan: Kartu visual lapangan modern + mini preview slot jam tersedia hari ini |
+------------------------------------------------------------------------------+
|  FILTER KATEGORI PILLS: [Semua] [Futsal] [Badminton] [Mini Soccer] [Padel]   |
+------------------------------------------------------------------------------+
|  GRID LAPANGAN POPULER (3 Kolom Desktop, 2 Tablet, 1 Mobile)                 |
|  +-----------------------+  +-----------------------+  +-------------------+ |
|  | [Foto 16:10 + Badge]  |  | [Foto 16:10 + Badge]  |  | ...               | |
|  | Lapangan Futsal A     |  | Court Badminton 1     |  |                   | |
|  | Lokasi: Arena Utama   |  | Lokasi: Hall Timur    |  |                   | |
|  | Rp 120.000 / jam      |  | Rp 75.000 / jam       |  |                   | |
|  | [Lihat Jadwal ->]     |  | [Lihat Jadwal ->]     |  |                   | |
|  +-----------------------+  +-----------------------+  +-------------------+ |
+------------------------------------------------------------------------------+
|  CARA BOOKING (3 Langkah Horizontal Bernomor)                                |
|  01. Pilih Lapangan & Jam  |  02. Konfirmasi & Bayar  |  03. Cetak Bukti PDF |
+------------------------------------------------------------------------------+
```

#### 2. Detail Lapangan & Interactive Time-Slot Picker (`/lapangan/{id}`)
*(Halaman paling krusial secara UX — menggantikan form input jam manual yang rawan salah)*
```text
+------------------------------------------------------------------------------+
| <- Kembali ke Katalog                                                        |
+----------------------------------------+-------------------------------------+
| KIRI (62% - Info & Slot Picker)        | KANAN (38% - Sticky Booking Summary) |
| +------------------------------------+ | +---------------------------------+ |
| | [Foto Lapangan Rasio 16:9]         | | | Ringkasan Pemesanan             | |
| | Badge Kategori | Nama Lapangan     | | | Lapangan: Futsal Arena A        | |
| | Lokasi & Fasilitas ringkas         | | | Tanggal : 20 Nov 2026           | |
| | Tarif Siang (<18:00): Rp 120rb/jam | | |---------------------------------| |
| | Tarif Malam (>=18:00): Rp 150rb/jm | | | Slot Dipilih (2 jam):           | |
| +------------------------------------+ | | • 17:00-18:00 (Siang) Rp120.000 | |
|                                        | | • 18:00-19:00 (Malam) Rp150.000 | |
| Pilih Tanggal Main: [ 2026-11-20 📅 ]  | |---------------------------------| |
|                                        | | Kode Promo: [HEMAT10 ] [Pakai]  | |
| Legenda Slot:                          | | Subtotal       : Rp 270.000     | |
| [ ] Tersedia  [■] Dipilih  [x] Terisi  | | Diskon (10%)   : -Rp 27.000     | |
|                                        | | Total Bayar    : Rp 243.000     | |
| GRID SLOT JAM (07:00 - 23:00, 4 kolom):| |                                 | |
| [07:00-08:00 ✓] [08:00-09:00 x] ...    | | [   Lanjut ke Pembayaran  ->  ] | |
| [17:00-18:00 ●] [18:00-19:00 ●] ...    | | * Jika belum login -> redirect  | |
|   (Slot >=18:00 berlabel kecil "Malam")| |   ke /login lalu balik ke sini  | |
+----------------------------------------+-------------------------------------+
```

#### 3. Checkout & Upload Bukti Bayar (`/booking/{kode}`)
```text
+------------------------------------------------------------------------------+
| Kode Booking: BK-20261119-001          Status: [● Menunggu Pembayaran]       |
| Selesaikan pembayaran sebelum: 19 Nov 2026, 17:30 WIB (Sisa: 59m 12d)        |
+----------------------------------------+-------------------------------------+
| KIRI (Detail & Instruksi Transfer)     | KANAN (Form Upload Bukti Bayar)     |
| 1. Ringkasan Slot & Tarif              | Pilih Jenis Bayar:                  |
| 2. Pilih Metode Pembayaran (Radio Card)|  (•) Lunas penuh (Rp 243.000)       |
|    [BCA - 1234567890 a.n LapangIn 📋]  |  ( ) DP 50%        (Rp 121.500)       |
|    [QRIS LapangIn Arena]               |                                     |
|                                        | Upload Bukti Transfer (JPG/PNG/PDF):|
|                                        | +---------------------------------+ |
|                                        | |   Klik atau seret gambar bukti  | |
|                                        | +---------------------------------+ |
|                                        | [ Kirim Bukti Pembayaran ]          |
|                                        | (Setelah Disetujui: [Cetak PDF])    |
+----------------------------------------+-------------------------------------+
```

#### 4. Admin Panel (Custom Sidebar Layout — `/admin/*`)
```text
+--------------------+---------------------------------------------------------+
| SIDEBAR (256px)    | TOPBAR: Breadcrumb Halaman           [Admin Profile v]  |
| [LapangIn Admin]   +---------------------------------------------------------+
|                    | KPI CARDS (4 Kolom):                                    |
| UTAMA              | [Booking Hari Ini] [Perlu Verifikasi] [Omzet Bulan] [+] |
| • Dashboard        +---------------------------------------------------------+
| • Verifikasi Bayar | ANTREAN VERIFIKASI TERBARU                              |
|   (badge angka)    | +-----------------------------------------------------+ |
|                    | | Kode   | Member | Lapangan | Nominal | Bukti | Aksi | |
| DATA MASTER        | | BK-001 | Andi   | Futsal A | 243.000 | [Lihat] [✓][x]| |
| • Kategori         | +-----------------------------------------------------+ |
| • Lapangan         |                                                         |
| • Metode Bayar     | JADWAL LAPANGAN HARI INI (Ringkasan Slot Terisi)        |
| • Promo            |                                                         |
| • Pengguna         |                                                         |
|                    |                                                         |
| LAPORAN            |                                                         |
| • Data Booking     |                                                         |
| • Rekap Laporan    |                                                         |
+--------------------+---------------------------------------------------------+
```

---

## 5. Komponen Reusable Blade (`resources/views/components/`)

| Komponen | Kegunaan |
| :--- | :--- |
| `<x-navbar />` | Navigasi atas responsif dengan menu mobile drawer & state user login |
| `<x-admin-sidebar />` | Sidebar navigasi backend lengkap dengan badge jumlah pembayaran `menunggu` |
| `<x-status-badge :status="..." />` | Badge status semantik seragam untuk `booking`, `pembayaran`, dan `lapangan` |
| `<x-field-card :lapangan="..." />` | Kartu lapangan katalog dengan rasio foto tetap `16:10`, badge kategori, & harga mulai |
| `<x-slot-button />` | Tombol jam slot dengan 4 state visual (`tersedia`, `dipilih`, `terbooked`, `lewat`) |
| `<x-empty-state />` | Tampilan standar saat data/pencarian kosong |
| `<x-flash-alert />` | Notifikasi toast/alert bersih untuk pesan sukses, error validasi, atau peringatan |

---

## 6. Urutan Implementasi UI/UX (Checklist)

Kerjakan tampilan secara bertahap agar prototipe bisa langsung ditinjau di browser:

- [ ] **Langkah 1:** Konfigurasi `tailwind.config.js`, Google Fonts (`Plus Jakarta Sans`, `Inter`, `JetBrains Mono`), dan token warna di `resources/css/app.css`.
- [ ] **Langkah 2:** Buat 3 layout dasar di `resources/views/layouts/`:
  - `app.blade.php` (layout publik & member)
  - `auth.blade.php` (layout login & registrasi)
  - `admin.blade.php` (layout sidebar backend responsif)
- [ ] **Langkah 3:** Bangun komponen reusable (`navbar`, `admin-sidebar`, `status-badge`, `field-card`, `flash-alert`, `empty-state`).
- [ ] **Langkah 4:** Implementasi tampilan **Beranda** (`/`) dan **Katalog Lapangan** (`/lapangan`) dengan data sample/seeder.
- [ ] **Langkah 5:** Implementasi tampilan **Detail Lapangan + Interactive Slot Picker** (`/lapangan/{id}`) lengkap dengan perhitungan JavaScript preview tarif siang/malam dan kode promo.
- [ ] **Langkah 6:** Implementasi tampilan **Auth (Login, Register)**, **Member (Checkout/Upload Bukti, Riwayat Booking, Edit Profil)**, dan **Bukti Booking PDF**.
- [ ] **Langkah 7:** Implementasi tampilan **Admin Panel** (Dashboard KPI, 5 halaman CRUD Data Master, Modal Verifikasi Pembayaran, Halaman Laporan & Export PDF/Excel).
