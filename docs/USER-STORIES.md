# User Stories & Acceptance Criteria — LapangIn

Dokumen ini menjabarkan kebutuhan dari sudut pandang masing-masing aktor (**Pengunjung**, **Member**, dan **Admin**) beserta **Acceptance Criteria** yang terukur. Setiap poin dapat langsung digunakan sebagai acuan pembuatan **Spesifikasi Use Case** serta **Skenario Pengujian Black Box** pada mata kuliah PSBO.

---

## 1. Pengunjung (*Guest*)

### US-01: Menjelajahi Beranda & Katalog Lapangan
**Sebagai** Pengunjung, **saya ingin** melihat daftar lapangan berdasarkan kategori olahraga, lokasi, dan tarif, **sehingga** saya bisa menemukan lapangan yang sesuai sebelum mendaftar.
* **Acceptance Criteria:**
  * Halaman utama menampilkan lapangan yang berstatus `status_aktif = true`.
  * Pengguna dapat memfilter katalog berdasarkan `kategori_id` atau kata kunci nama/lokasi.
  * Setiap kartu lapangan menampilkan foto, kategori, lokasi, tarif siang, dan tarif malam secara jelas.

### US-02: Mengecek Ketersediaan Slot Jam Lapangan
**Sebagai** Pengunjung, **saya ingin** memilih tanggal tertentu pada halaman detail lapangan dan melihat jam mana yang kosong atau sudah terisi, **sehingga** saya mengetahui ketersediaan lapangan sebelum login atau memesan.
* **Acceptance Criteria:**
  * Sistem menampilkan slot jam operasional `07:00` sampai `23:00` per 1 jam untuk tanggal terpilih.
  * Slot yang sudah masuk ke `detail_booking` dengan status booking aktif ditandai sebagai **Terbooked** dan tidak dapat diklik.
  * Slot pada hari ini yang jam mulainya sudah lewat ditandai sebagai **Lewat**.
  * Jika Pengunjung menekan tombol *Lanjut Pembayaran* tanpa login, sistem mengarahkan ke halaman login lalu mengembalikan pengguna ke halaman detail lapangan tersebut.

### US-03: Registrasi Akun Member
**Sebagai** Pengunjung, **saya ingin** mendaftar sebagai Member menggunakan nama, email, no telepon, dan password, **sehingga** saya dapat melakukan reservasi lapangan.
* **Acceptance Criteria:**
  * Email harus unik (menampilkan pesan error jika email sudah terdaftar).
  * Password minimal 8 karakter dengan konfirmasi password.
  * Akun baru otomatis tersimpan dengan `role = 'member'` dan `tanggal_daftar = hari ini`.

### US-04: Melacak Status Booking via Kode Booking
**Sebagai** Pengunjung atau Member, **saya ingin** mengecek status pemesanan memakai kode booking, **sehingga** saya bisa memantau status verifikasi dengan cepat.
* **Acceptance Criteria:**
  * Halaman `/lacak` menerima input `kode_booking` (misal `BK-20261119-0001`).
  * Jika ditemukan, sistem menampilkan status booking, nama lapangan, jadwal slot, dan status verifikasi tanpa mengekspos data sensitif akun lain.
  * Jika tidak ditemukan, tampilkan pesan bahwa kode booking tidak valid.

---

## 2. Member (*Pelanggan Terdaftar*)

### US-05: Login, Edit Profil, & Ganti Password
**Sebagai** Member, **saya ingin** masuk ke akun saya, memperbarui data diri/foto profil, dan mengganti password, **sehingga** informasi kontak saya selalu akurat.
* **Acceptance Criteria:**
  * Login memvalidasi email dan password; jika salah, tampilkan pesan error tanpa membocorkan apakah email terdaftar atau tidak.
  * Halaman profil memungkinkan update `nama`, `no_telp`, `alamat`, dan `foto_profil` (maks. 2 MB).
  * Ganti password wajib memverifikasi password lama sebelum menyimpan password baru.

### US-06: Memilih Multi-Slot & Menerapkan Kode Promo
**Sebagai** Member, **saya ingin** memilih beberapa slot jam dalam satu transaksi dan memasukkan kode promo jika punya, **sehingga** biaya sewa dihitung otomatis dengan potongan diskon.
* **Acceptance Criteria:**
  * Member dapat memilih 1 atau lebih slot kosong pada tanggal yang sama.
  * Slot `< 18:00` otomatis dihitung menggunakan `harga_siang`, sedangkan `>= 18:00` menggunakan `harga_malam`.
  * Jika kode promo dimasukkan, sistem memvalidasi: promo aktif, belum melewati `berlaku_sampai`, `kuota > 0`, dan `total_biaya >= min_transaksi`.
  * Jika salah satu syarat promo tidak terpenuhi, sistem menolak promo dengan pesan spesifik sesuai penyebabnya.

### US-07: Checkout Anti-Bentrok & Batas Waktu Bayar
**Sebagai** Member, **saya ingin** sistem mengunci slot yang saya pesan saat checkout, **sehingga** jadwal tersebut tidak direbut oleh pengguna lain selama masa pembayaran.
* **Acceptance Criteria:**
  * Saat tombol checkout diproses, sistem melakukan pengecekan ulang anti-bentrok di dalam transaksi database (`DB::transaction`).
  * Jika slot baru saja dibooking oleh orang lain, transaksi dibatalkan dan user diberi peringatan untuk memilih slot lain.
  * Jika berhasil, tersimpan 1 data `booking` (`status_booking = 'menunggu_bayar'`, `batas_bayar = +1 jam`) beserta rincian `detail_booking`, dan kuota promo (jika dipakai) berkurang 1.
  * Jika `batas_bayar` terlewat sebelum bukti diunggah, status otomatis berubah menjadi `kedaluwarsa` dan slot terbuka kembali.

### US-08: Mengunggah Bukti Pembayaran & Mencetak Bukti Booking PDF
**Sebagai** Member, **saya ingin** memilih metode transfer, memilih pembayaran DP atau Lunas, mengunggah bukti transfer, dan mencetak struk PDF, **sehingga** saya memiliki bukti sah saat datang ke arena olahraga.
* **Acceptance Criteria:**
  * Member memilih `metode_id`, `jenis_bayar` (`dp` 50% atau `lunas` 100%), dan mengunggah file bukti (`jpg/jpeg/png/pdf`, maks 2 MB).
  * Setelah diunggah, status `booking` berubah menjadi `menunggu_verifikasi` dan `pembayaran.status_verifikasi` menjadi `menunggu`.
  * Jika bukti ditolak admin, member dapat melihat `catatan_admin` dan mengunggah ulang bukti baru selama belum lewat masa berlaku.
  * Setelah status menjadi `terkonfirmasi` atau `selesai`, tombol **Cetak Bukti Booking PDF** aktif dan mengunduh file PDF resmi.

---

## 3. Admin (*Pengelola Arena*)

### US-09: Mengelola Data Master (CRUD)
**Sebagai** Admin, **saya ingin** menambah, melihat, mengubah, dan menghapus/menonaktifkan data Kategori Olahraga, Lapangan, Promo, Metode Pembayaran, dan Pengguna, **sehingga** informasi di halaman depan selalu mutakhir.
* **Acceptance Criteria:**
  * Setiap modul master mendukung Create, Read, Update, dan Delete (dengan proteksi relasi jika data sudah dipakai di transaksi aktif, misal menonaktifkan `status_aktif` alih-alih menghapus paksa).
  * CRUD Lapangan mendukung upload & penggantian gambar cover serta pengaturan `harga_siang` dan `harga_malam`.
  * Hanya pengguna dengan `role = 'admin'` yang dapat mengakses rute `/admin/*`.

### US-10: Memverifikasi Pembayaran Member
**Sebagai** Admin, **saya ingin** meninjau bukti transfer yang masuk dan menyetujui atau menolaknya beserta catatan, **sehingga** hanya booking yang sudah dibayar valid yang dikonfirmasi.
* **Acceptance Criteria:**
  * Dashboard menampilkan jumlah pembayaran berstatus `menunggu` pada badge sidebar.
  * Admin dapat membuka pratinjau file bukti transfer langsung dari antrean verifikasi.
  * Aksi **Terima** mengubah `pembayaran.status_verifikasi = 'diterima'`, mencatat `admin_id`, dan mengubah `booking.status_booking = 'terkonfirmasi'`.
  * Aksi **Tolak** mewajibkan `catatan_admin` alasan penolakan dan mengubah `pembayaran.status_verifikasi = 'ditolak'`.

### US-11: Menyelesaikan Transaksi & Mengekspor Laporan PDF / Excel
**Sebagai** Admin, **saya ingin** menandai booking yang sudah selesai dimainkan dan mencetak rekap laporan pendapatan ke PDF maupun Excel, **sehingga** pembukuan arena olahraga tertib.
* **Acceptance Criteria:**
  * Admin dapat mengubah booking `terkonfirmasi` menjadi `selesai` setelah jadwal main berlalu.
  * Halaman Laporan menyediakan filter rentang tanggal (`tanggal_awal`–`tanggal_akhir`) dan filter status booking.
  * Tombol **Export PDF** menghasilkan rekap terformat rapi (`barryvdh/laravel-dompdf`) dan **Export Excel** mengunduh file `.xlsx` (`maatwebsite/excel`) dengan total pendapatan akurat.
