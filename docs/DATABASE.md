# Desain Database & Pemetaan Model — LapangIn

Dokumen ini mendefinisikan struktur database relasional **LapangIn** yang dipetakan secara langsung dari **Class Diagram (10 Class)** menjadi **8 Tabel Laravel** melalui strategi *Single Table Inheritance* pada entitas pengguna (`User`, `Admin`, dan `Member` digabung ke tabel `users` dengan pembeda kolom `role`).

---

## 1. Entity-Relationship Diagram (Mermaid)

```mermaid
erDiagram
    USERS {
        bigint id PK
        string nama
        string email UK
        string password
        string no_telp
        string foto_profil
        enum role "admin | member"
        string kode_admin "nullable"
        text alamat "nullable"
        date tanggal_daftar "nullable"
    }

    KATEGORI_OLAHRAGA {
        bigint id PK
        string nama_kategori
        text deskripsi
    }

    LAPANGAN {
        bigint id PK
        bigint kategori_id FK
        string nama_lapangan
        string lokasi
        decimal harga_siang
        decimal harga_malam
        string gambar
        boolean status_aktif
    }

    PROMO {
        bigint id PK
        string kode_promo UK
        unsignedTinyInteger persen_diskon
        decimal min_transaksi
        unsignedInteger kuota
        date berlaku_sampai
        boolean status_aktif
    }

    METODE_PEMBAYARAN {
        bigint id PK
        string nama_metode
        string nomor_rekening
        string atas_nama
        boolean status_aktif
    }

    BOOKING {
        bigint id PK
        string kode_booking UK
        bigint member_id FK
        bigint promo_id FK "nullable"
        date tanggal_booking
        decimal total_biaya
        decimal potongan_diskon
        decimal total_bayar
        enum status_booking "menunggu_bayar | menunggu_verifikasi | terkonfirmasi | selesai | ditolak | dibatalkan | kedaluwarsa"
        datetime batas_bayar
    }

    DETAIL_BOOKING {
        bigint id PK
        bigint booking_id FK
        bigint lapangan_id FK
        date tanggal_main
        time jam_mulai
        time jam_selesai
        unsignedTinyInteger durasi_jam
        decimal subtotal
    }

    PEMBAYARAN {
        bigint id PK
        bigint booking_id FK
        bigint metode_id FK
        bigint admin_id FK "nullable"
        enum jenis_bayar "dp | lunas"
        decimal jumlah_bayar
        string bukti_transfer
        datetime tanggal_bayar
        enum status_verifikasi "menunggu | diterima | ditolak"
        text catatan_admin "nullable"
    }

    USERS ||--o{ BOOKING : "member membuat"
    USERS o|--o{ PEMBAYARAN : "admin memverifikasi"
    KATEGORI_OLAHRAGA ||--o{ LAPANGAN : "memiliki"
    PROMO o|--o{ BOOKING : "digunakan pada"
    BOOKING ||--|{ DETAIL_BOOKING : "terdiri dari"
    LAPANGAN ||--o{ DETAIL_BOOKING : "dipesan pada"
    BOOKING ||--o| PEMBAYARAN : "memiliki"
    METODE_PEMBAYARAN ||--o{ PEMBAYARAN : "digunakan pada"
```

---

## 2. Pemetaan Class Diagram ke Tabel Database

| Class di UML | Tabel Database | Keterangan Pemetaan |
| :--- | :--- | :--- |
| `User`, `Admin`, `Member` | `users` | Pewarisan (*Generalization*) digabung menjadi 1 tabel dengan kolom `role` (`admin` / `member`) sesuai pola standar Laravel. |
| `KategoriOlahraga` | `kategori_olahraga` | Tabel master jenis olahraga. |
| `Lapangan` | `lapangan` | Tabel master lapangan dengan FK `kategori_id`. |
| `Promo` | `promo` | Tabel master voucher diskon. |
| `MetodePembayaran` | `metode_pembayaran` | Tabel master rekening / QRIS / e-wallet. |
| `Booking` | `booking` | Header transaksi pemesanan. |
| `DetailBooking` | `detail_booking` | Rincian slot tanggal dan jam bermain per lapangan. |
| `Pembayaran` | `pembayaran` | Data pembayaran, bukti transfer, dan status verifikasi admin. |

---

## 3. Spesifikasi Detail Kolom & Migrasi Laravel

### 1. `users`
* `id`: `bigIncrements` (PK)
* `nama`: `string(100)`
* `email`: `string(120)->unique()`
* `password`: `string()` *(bcrypt hash)*
* `no_telp`: `string(20)->nullable()`
* `foto_profil`: `string()->nullable()`
* `role`: `enum('admin', 'member')->default('member')`
* `kode_admin`: `string(30)->nullable()` *(khusus role `admin`)*
* `alamat`: `text()->nullable()` *(khusus role `member`)*
* `tanggal_daftar`: `date()->nullable()`
* `remember_token`, `timestamps`

### 2. `kategori_olahraga`
* `id`: `bigIncrements` (PK)
* `nama_kategori`: `string(80)`
* `deskripsi`: `text()->nullable()`
* `timestamps`

### 3. `lapangan`
* `id`: `bigIncrements` (PK)
* `kategori_id`: `foreignId('kategori_id')->constrained('kategori_olahraga')->cascadeOnUpdate()->restrictOnDelete()`
* `nama_lapangan`: `string(120)`
* `lokasi`: `string(120)`
* `harga_siang`: `decimal(12, 2)` *(tarif per jam pukul 07:00–17:59)*
* `harga_malam`: `decimal(12, 2)` *(tarif per jam pukul 18:00–23:00)*
* `gambar`: `string()->nullable()`
* `status_aktif`: `boolean()->default(true)`
* `timestamps`

### 4. `promo`
* `id`: `bigIncrements` (PK)
* `kode_promo`: `string(40)->unique()`
* `persen_diskon`: `unsignedTinyInteger()` *(1–100)*
* `min_transaksi`: `decimal(12, 2)->default(0)`
* `kuota`: `unsignedInteger()->default(0)`
* `berlaku_sampai`: `date()`
* `status_aktif`: `boolean()->default(true)`
* `timestamps`

### 5. `metode_pembayaran`
* `id`: `bigIncrements` (PK)
* `nama_metode`: `string(80)` *(contoh: BCA, BRI, QRIS, Dana)*
* `nomor_rekening`: `string(60)`
* `atas_nama`: `string(100)`
* `status_aktif`: `boolean()->default(true)`
* `timestamps`

### 6. `booking`
* `id`: `bigIncrements` (PK)
* `kode_booking`: `string(30)->unique()` *(format: `BK-YYYYMMDD-XXXX`)*
* `member_id`: `foreignId('member_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete()`
* `promo_id`: `foreignId('promo_id')->nullable()->constrained('promo')->cascadeOnUpdate()->nullOnDelete()`
* `tanggal_booking`: `date()`
* `total_biaya`: `decimal(12, 2)`
* `potongan_diskon`: `decimal(12, 2)->default(0)`
* `total_bayar`: `decimal(12, 2)`
* `status_booking`: `enum('menunggu_bayar', 'menunggu_verifikasi', 'terkonfirmasi', 'selesai', 'ditolak', 'dibatalkan', 'kedaluwarsa')->default('menunggu_bayar')`
* `batas_bayar`: `dateTime()` *(default `+1 hour` dari waktu checkout)*
* `timestamps`
* **Index:** `index(['member_id', 'status_booking'])`, `index(['status_booking', 'batas_bayar'])`

### 7. `detail_booking`
* `id`: `bigIncrements` (PK)
* `booking_id`: `foreignId('booking_id')->constrained('booking')->cascadeOnUpdate()->cascadeOnDelete()`
* `lapangan_id`: `foreignId('lapangan_id')->constrained('lapangan')->cascadeOnUpdate()->restrictOnDelete()`
* `tanggal_main`: `date()`
* `jam_mulai`: `time()`
* `jam_selesai`: `time()`
* `durasi_jam`: `unsignedTinyInteger()`
* `subtotal`: `decimal(12, 2)`
* `timestamps`
* **Index Anti-Bentrok:** `index(['lapangan_id', 'tanggal_main', 'jam_mulai', 'jam_selesai'], 'idx_detail_slot_check')`

### 8. `pembayaran`
* `id`: `bigIncrements` (PK)
* `booking_id`: `foreignId('booking_id')->unique()->constrained('booking')->cascadeOnUpdate()->cascadeOnDelete()`
* `metode_id`: `foreignId('metode_id')->constrained('metode_pembayaran')->cascadeOnUpdate()->restrictOnDelete()`
* `admin_id`: `foreignId('admin_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete()`
* `jenis_bayar`: `enum('dp', 'lunas')->default('lunas')`
* `jumlah_bayar`: `decimal(12, 2)`
* `bukti_transfer`: `string()`
* `tanggal_bayar`: `dateTime()`
* `status_verifikasi`: `enum('menunggu', 'diterima', 'ditolak')->default('menunggu')`
* `catatan_admin`: `text()->nullable()`
* `timestamps`

---

## 4. Aturan Integritas & Query Anti-Bentrok

Slot baru `(lapangan_id, tanggal_main, jam_mulai_baru, jam_selesai_baru)` dinyatakan **bentrok** apabila terdapat baris pada `detail_booking` yang berelasi dengan `booking` berstatus aktif (`menunggu_bayar` yang belum melewati `batas_bayar`, `menunggu_verifikasi`, `terkonfirmasi`, atau `selesai`) yang memenuhi:

```sql
detail_booking.lapangan_id = :lapangan_id
AND detail_booking.tanggal_main = :tanggal_main
AND detail_booking.jam_mulai < :jam_selesai_baru
AND detail_booking.jam_selesai > :jam_mulai_baru
```

> **Catatan Konkurensi:** Saat proses checkout, pengecekan jadwal dan penyimpanan ke `booking`, `detail_booking`, serta pengurangan `promo.kuota` wajib dibungkus dalam `DB::transaction()` agar tidak terjadi *double booking* oleh dua member di detik yang sama.
