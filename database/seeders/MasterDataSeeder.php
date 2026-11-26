<?php

namespace Database\Seeders;

use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Promo;
use App\Support\DemoData;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $deskripsiKategori = [
            'futsal' => 'Lapangan futsal indoor berstandar latihan dan turnamen.',
            'badminton' => 'Lapangan bulu tangkis karpet BWF dengan pencahayaan non-silau.',
            'mini-soccer' => 'Lapangan mini soccer outdoor untuk pertandingan 7v7.',
            'padel' => 'Court padel berdinding kaca panoramik dengan perlengkapan sewa.',
            'basket' => 'Lapangan basket lantai parket dengan ring hidrolik.',
        ];

        $kategoriIds = [];
        foreach (DemoData::kategori() as $kat) {
            $model = KategoriOlahraga::updateOrCreate(
                ['slug' => $kat['slug']],
                [
                    'nama_kategori' => $kat['nama'],
                    'deskripsi' => $deskripsiKategori[$kat['slug']] ?? null,
                ]
            );
            $kategoriIds[$kat['slug']] = $model->id;
        }

        foreach (DemoData::lapangan() as $lap) {
            Lapangan::updateOrCreate(
                ['slug' => $lap['slug']],
                [
                    'kategori_id' => $kategoriIds[$lap['kategori']],
                    'nama_lapangan' => $lap['nama'],
                    'lokasi' => $lap['lokasi'],
                    'permukaan' => $lap['permukaan'],
                    'ukuran' => $lap['ukuran'],
                    'kapasitas' => $lap['kapasitas'],
                    'fasilitas' => $lap['fasilitas'],
                    'deskripsi' => $lap['deskripsi'],
                    'harga_siang' => $lap['harga_siang'],
                    'harga_malam' => $lap['harga_malam'],
                    'status_aktif' => $lap['status_aktif'],
                ]
            );
        }

        $metodes = [
            ['nama_metode' => 'Transfer BCA', 'nomor_rekening' => '1234567890', 'atas_nama' => 'LapangIn Sport Arena'],
            ['nama_metode' => 'Transfer BRI', 'nomor_rekening' => '098765432100', 'atas_nama' => 'LapangIn Sport Arena'],
            ['nama_metode' => 'QRIS LapangIn', 'nomor_rekening' => 'ID102030405060', 'atas_nama' => 'LapangIn Arena Official'],
        ];
        foreach ($metodes as $metode) {
            MetodePembayaran::updateOrCreate(
                ['nama_metode' => $metode['nama_metode']],
                [
                    'nomor_rekening' => $metode['nomor_rekening'],
                    'atas_nama' => $metode['atas_nama'],
                    'status_aktif' => true,
                ]
            );
        }

        $promos = [
            [
                'kode_promo' => 'HEMAT10',
                'persen_diskon' => 10,
                'min_transaksi' => 100000,
                'kuota' => 50,
            ],
            [
                'kode_promo' => 'MALAMSERU',
                'persen_diskon' => 15,
                'min_transaksi' => 250000,
                'kuota' => 50,
            ],
        ];
        foreach ($promos as $promo) {
            Promo::updateOrCreate(
                ['kode_promo' => $promo['kode_promo']],
                [
                    'persen_diskon' => $promo['persen_diskon'],
                    'min_transaksi' => $promo['min_transaksi'],
                    'kuota' => $promo['kuota'],
                    'berlaku_sampai' => now()->addDays(60)->toDateString(),
                    'status_aktif' => true,
                ]
            );
        }
    }
}
