<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Data dummy untuk prototipe UI Fase 0.
 *
 * Seluruh method di kelas ini akan digantikan query Eloquent
 * (Lapangan, KategoriOlahraga, DetailBooking, Pembayaran) pada Fase 1–3.
 * Bentuk array sengaja dibuat mirip kolom tabel di docs/DATABASE.md.
 */
class DemoData
{
    public const OPEN_HOUR = 7;

    public const CLOSE_HOUR = 23;

    public const NIGHT_FROM = 18;

    public static function kategori(): array
    {
        return [
            ['slug' => 'futsal', 'nama' => 'Futsal'],
            ['slug' => 'badminton', 'nama' => 'Badminton'],
            ['slug' => 'mini-soccer', 'nama' => 'Mini Soccer'],
            ['slug' => 'padel', 'nama' => 'Padel'],
            ['slug' => 'basket', 'nama' => 'Basket'],
        ];
    }

    public static function lapangan(): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'futsal-arena-a',
                'nama' => 'Futsal Arena A',
                'kategori' => 'futsal',
                'kategori_nama' => 'Futsal',
                'lokasi' => 'Gedung Utama, Lt. 1',
                'harga_siang' => 120000,
                'harga_malam' => 150000,
                'permukaan' => 'Vinyl interlock',
                'ukuran' => '25 × 15 m',
                'kapasitas' => '10 pemain',
                'fasilitas' => ['Ruang ganti', 'Shower', 'Rompi tim', 'Bola futsal'],
                'status_aktif' => true,
                'deskripsi' => 'Lapangan indoor utama dengan lantai vinyl interlock yang empuk di lutut, pencahayaan LED merata tanpa silau, dan tribun kecil untuk penonton.',
            ],
            [
                'id' => 2,
                'slug' => 'futsal-arena-b',
                'nama' => 'Futsal Arena B',
                'kategori' => 'futsal',
                'kategori_nama' => 'Futsal',
                'lokasi' => 'Gedung Utama, Lt. 1',
                'harga_siang' => 100000,
                'harga_malam' => 135000,
                'permukaan' => 'Rumput sintetis',
                'ukuran' => '24 × 14 m',
                'kapasitas' => '10 pemain',
                'fasilitas' => ['Ruang ganti', 'Rompi tim', 'Bola futsal'],
                'status_aktif' => true,
                'deskripsi' => 'Rumput sintetis generasi baru dengan butiran karet halus. Pilihan hemat untuk latihan rutin dan sparing antar kantor.',
            ],
            [
                'id' => 3,
                'slug' => 'badminton-court-1',
                'nama' => 'Badminton Court 1',
                'kategori' => 'badminton',
                'kategori_nama' => 'Badminton',
                'lokasi' => 'Hall Timur',
                'harga_siang' => 55000,
                'harga_malam' => 70000,
                'permukaan' => 'Karpet BWF',
                'ukuran' => '13,4 × 6,1 m',
                'kapasitas' => '4 pemain',
                'fasilitas' => ['Net standar', 'Kursi wasit', 'Loker'],
                'status_aktif' => true,
                'deskripsi' => 'Karpet standar BWF di atas lantai kayu, plafon tinggi 9 meter dan lampu samping supaya kok tetap terlihat jelas saat smash.',
            ],
            [
                'id' => 4,
                'slug' => 'badminton-court-2',
                'nama' => 'Badminton Court 2',
                'kategori' => 'badminton',
                'kategori_nama' => 'Badminton',
                'lokasi' => 'Hall Timur',
                'harga_siang' => 55000,
                'harga_malam' => 70000,
                'permukaan' => 'Karpet BWF',
                'ukuran' => '13,4 × 6,1 m',
                'kapasitas' => '4 pemain',
                'fasilitas' => ['Net standar', 'Loker'],
                'status_aktif' => true,
                'deskripsi' => 'Bersebelahan dengan Court 1, cocok dipesan berdua untuk turnamen kecil atau klub yang latihan bareng.',
            ],
            [
                'id' => 5,
                'slug' => 'mini-soccer-barat',
                'nama' => 'Mini Soccer Barat',
                'kategori' => 'mini-soccer',
                'kategori_nama' => 'Mini Soccer',
                'lokasi' => 'Area Outdoor Barat',
                'harga_siang' => 350000,
                'harga_malam' => 450000,
                'permukaan' => 'Rumput sintetis 50 mm',
                'ukuran' => '50 × 30 m',
                'kapasitas' => '14 pemain',
                'fasilitas' => ['Lampu sorot', 'Bench pemain', 'Ruang ganti', 'Parkir luas'],
                'status_aktif' => true,
                'deskripsi' => 'Lapangan outdoor 7 lawan 7 dengan empat tiang lampu sorot. Favorit untuk main malam setelah jam kantor.',
            ],
            [
                'id' => 6,
                'slug' => 'padel-rooftop',
                'nama' => 'Padel Rooftop',
                'kategori' => 'padel',
                'kategori_nama' => 'Padel',
                'lokasi' => 'Rooftop Gedung Utama',
                'harga_siang' => 250000,
                'harga_malam' => 300000,
                'permukaan' => 'Rumput sintetis pasir',
                'ukuran' => '20 × 10 m',
                'kapasitas' => '4 pemain',
                'fasilitas' => ['Dinding kaca', 'Sewa raket', 'Bola padel'],
                'status_aktif' => true,
                'deskripsi' => 'Satu-satunya court padel di area ini, dikelilingi dinding kaca panoramik dengan pemandangan kota saat sore.',
            ],
            [
                'id' => 7,
                'slug' => 'basket-half-court',
                'nama' => 'Basket Half Court',
                'kategori' => 'basket',
                'kategori_nama' => 'Basket',
                'lokasi' => 'Hall Barat',
                'harga_siang' => 90000,
                'harga_malam' => 120000,
                'permukaan' => 'Parket kayu',
                'ukuran' => '15 × 14 m',
                'kapasitas' => '10 pemain',
                'fasilitas' => ['Ring hidrolik', 'Papan skor'],
                'status_aktif' => false,
                'deskripsi' => 'Sedang dalam perawatan pelapisan ulang lantai parket. Dibuka kembali setelah pengerjaan selesai.',
            ],
        ];
    }

    public static function findLapangan(string $slug): ?array
    {
        return collect(self::lapangan())->firstWhere('slug', $slug);
    }

    /**
     * Tujuh hari ke depan untuk strip pemilih tanggal.
     */
    public static function days(int $count = 7): array
    {
        $today = Carbon::now()->startOfDay();

        return collect(range(0, $count - 1))->map(function (int $offset) use ($today) {
            $date = $today->copy()->addDays($offset)->locale('id');

            return [
                'date' => $date->toDateString(),
                'weekday' => $offset === 0 ? 'Hari ini' : ($offset === 1 ? 'Besok' : $date->translatedFormat('l')),
                'day' => $date->format('d'),
                'month' => $date->translatedFormat('M'),
                'long' => $date->translatedFormat('l, d F Y'),
                'isToday' => $offset === 0,
            ];
        })->all();
    }

    /**
     * Jam mulai yang sudah terisi per tanggal, dibuat deterministik
     * supaya tampilan konsisten setiap kali halaman dimuat.
     *
     * @return array<string, int[]>
     */
    public static function bookedSlots(int $lapanganId, array $days): array
    {
        $result = [];

        foreach ($days as $day) {
            $hours = [];
            for ($h = self::OPEN_HOUR; $h < self::CLOSE_HOUR; $h++) {
                $density = $h >= self::NIGHT_FROM ? 58 : ($h >= 15 ? 34 : 18);
                if (crc32("{$lapanganId}|{$day['date']}|{$h}") % 100 < $density) {
                    $hours[] = $h;
                }
            }
            $result[$day['date']] = $hours;
        }

        return $result;
    }

    /**
     * Promo dummy. Validasi sebenarnya (kuota, tanggal, status) ada di PromoService (Fase 3).
     */
    public static function promos(): array
    {
        return [
            'HEMAT10' => ['persen' => 10, 'min' => 100000, 'keterangan' => 'Diskon 10% min. transaksi Rp100.000'],
            'MALAMSERU' => ['persen' => 15, 'min' => 250000, 'keterangan' => 'Diskon 15% min. transaksi Rp250.000'],
        ];
    }

    public static function adminKpi(): array
    {
        return [
            ['label' => 'Booking hari ini', 'value' => '18', 'meta' => '+4 dari kemarin', 'trend' => 'up'],
            ['label' => 'Perlu verifikasi', 'value' => '5', 'meta' => '2 lewat 30 menit', 'trend' => 'warn'],
            ['label' => 'Pendapatan November', 'value' => 'Rp 24,8 jt', 'meta' => '62% dari target', 'trend' => 'flat'],
            ['label' => 'Okupansi jam malam', 'value' => '81%', 'meta' => '18:00 – 23:00', 'trend' => 'up'],
        ];
    }

    public static function verificationQueue(): array
    {
        return [
            ['kode' => 'BK-20261119-0042', 'member' => 'Rizky Pratama', 'lapangan' => 'Futsal Arena A', 'jadwal' => 'Hari ini · 19:00–21:00', 'jenis' => 'Lunas', 'nominal' => 270000, 'masuk' => '6 menit lalu'],
            ['kode' => 'BK-20261119-0041', 'member' => 'Nadia Putri', 'lapangan' => 'Padel Rooftop', 'jadwal' => 'Besok · 16:00–17:00', 'jenis' => 'DP 50%', 'nominal' => 125000, 'masuk' => '14 menit lalu'],
            ['kode' => 'BK-20261119-0039', 'member' => 'Komunitas Smash', 'lapangan' => 'Badminton Court 1', 'jadwal' => 'Hari ini · 20:00–22:00', 'jenis' => 'Lunas', 'nominal' => 140000, 'masuk' => '33 menit lalu'],
            ['kode' => 'BK-20261119-0037', 'member' => 'Dimas Aditya', 'lapangan' => 'Mini Soccer Barat', 'jadwal' => 'Sab · 19:00–20:00', 'jenis' => 'DP 50%', 'nominal' => 225000, 'masuk' => '41 menit lalu'],
            ['kode' => 'BK-20261119-0036', 'member' => 'Salsa Ramadhani', 'lapangan' => 'Futsal Arena B', 'jadwal' => 'Hari ini · 18:00–19:00', 'jenis' => 'Lunas', 'nominal' => 135000, 'masuk' => '52 menit lalu'],
        ];
    }

    public static function recentBookings(): array
    {
        return [
            ['kode' => 'BK-20261119-0042', 'member' => 'Rizky Pratama', 'lapangan' => 'Futsal Arena A', 'total' => 270000, 'status' => 'menunggu_verifikasi'],
            ['kode' => 'BK-20261119-0040', 'member' => 'Fajar Nugroho', 'lapangan' => 'Badminton Court 2', 'total' => 55000, 'status' => 'menunggu_bayar'],
            ['kode' => 'BK-20261119-0038', 'member' => 'Tim Garuda FC', 'lapangan' => 'Mini Soccer Barat', 'total' => 900000, 'status' => 'terkonfirmasi'],
            ['kode' => 'BK-20261118-0035', 'member' => 'Ayu Lestari', 'lapangan' => 'Padel Rooftop', 'total' => 250000, 'status' => 'selesai'],
            ['kode' => 'BK-20261118-0033', 'member' => 'Bima Saputra', 'lapangan' => 'Futsal Arena B', 'total' => 100000, 'status' => 'kedaluwarsa'],
            ['kode' => 'BK-20261118-0031', 'member' => 'Hendra Wijaya', 'lapangan' => 'Badminton Court 1', 'total' => 70000, 'status' => 'ditolak'],
        ];
    }
}
