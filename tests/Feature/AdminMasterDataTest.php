<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_cannot_access_any_admin_master_routes(): void
    {
        $member = User::factory()->member()->create();

        $routes = [
            '/admin/kategori',
            '/admin/lapangan',
            '/admin/metode-pembayaran',
            '/admin/promo',
            '/admin/users',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($member)->get($uri)->assertStatus(403);
        }

        $this->actingAs($member)
            ->post('/admin/kategori', ['nama_kategori' => 'Tenis'])
            ->assertStatus(403);
    }

    public function test_kategori_crud_and_relational_delete_protection(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/kategori', [
                'nama_kategori' => 'Tenis Meja',
                'deskripsi' => 'Meja standar turnamen.',
            ])
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('success');

        $kategori = KategoriOlahraga::where('nama_kategori', 'Tenis Meja')->firstOrFail();
        $this->assertSame('tenis-meja', $kategori->slug);

        $this->actingAs($admin)
            ->put("/admin/kategori/{$kategori->id}", [
                'nama_kategori' => 'Tenis Meja Indoor',
                'deskripsi' => 'Ruangan ber-AC.',
            ])
            ->assertRedirect(route('admin.kategori.index'));

        $kategori->refresh();
        $this->assertSame('tenis-meja-indoor', $kategori->slug);

        $lapangan = Lapangan::create([
            'kategori_id' => $kategori->id,
            'nama_lapangan' => 'Meja 1',
            'slug' => 'meja-1',
            'lokasi' => 'Hall Selatan',
            'harga_siang' => 40000,
            'harga_malam' => 50000,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/kategori/{$kategori->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('kategori_olahraga', ['id' => $kategori->id]);

        $lapangan->delete();

        $this->actingAs($admin)
            ->delete("/admin/kategori/{$kategori->id}")
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('kategori_olahraga', ['id' => $kategori->id]);
    }

    public function test_lapangan_crud_image_upload_and_frontend_visibility(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        $kategori = KategoriOlahraga::create([
            'nama_kategori' => 'Futsal',
            'slug' => 'futsal',
        ]);

        $img1 = UploadedFile::fake()->image('court1.jpg', 800, 450);

        $this->actingAs($admin)
            ->post('/admin/lapangan', [
                'kategori_id' => $kategori->id,
                'nama_lapangan' => 'Futsal Arena Baru',
                'lokasi' => 'Lantai 2',
                'permukaan' => 'Vinyl Pro',
                'ukuran' => '25 x 15 m',
                'kapasitas' => '10 pemain',
                'fasilitas_text' => 'AC, Ruang Ganti, Bola',
                'deskripsi' => 'Lapangan baru.',
                'harga_siang' => 130000,
                'harga_malam' => 165000,
                'gambar' => $img1,
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('admin.lapangan.index'))
            ->assertSessionHas('success');

        $lapangan = Lapangan::where('nama_lapangan', 'Futsal Arena Baru')->firstOrFail();
        $firstImg = $lapangan->gambar;
        $this->assertNotNull($firstImg);
        $this->assertSame(['AC', 'Ruang Ganti', 'Bola'], $lapangan->fasilitas);
        Storage::disk('public')->assertExists($firstImg);

        // Integrasi Front-End: tampil di katalog & detail
        $this->get('/lapangan')->assertStatus(200)->assertSee('Futsal Arena Baru');
        $this->get("/lapangan/{$lapangan->slug}")->assertStatus(200)->assertSee('Vinyl Pro');

        // Ganti foto saat update -> foto lama terhapus
        $img2 = UploadedFile::fake()->image('court2.png', 800, 450);
        $this->actingAs($admin)
            ->put("/admin/lapangan/{$lapangan->id}", [
                'kategori_id' => $kategori->id,
                'nama_lapangan' => 'Futsal Arena Baru',
                'lokasi' => 'Lantai 2',
                'harga_siang' => 140000,
                'harga_malam' => 170000,
                'gambar' => $img2,
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('admin.lapangan.index'));

        $lapangan->refresh();
        Storage::disk('public')->assertMissing($firstImg);
        Storage::disk('public')->assertExists($lapangan->gambar);

        // Proteksi hapus jika sudah ada DetailBooking
        $booking = Booking::create([
            'kode_booking' => 'BK-TEST-001',
            'member_id' => $member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 140000,
            'potongan_diskon' => 0,
            'total_bayar' => 140000,
            'status_booking' => 'terkonfirmasi',
            'batas_bayar' => now()->addHour(),
        ]);
        DetailBooking::create([
            'booking_id' => $booking->id,
            'lapangan_id' => $lapangan->id,
            'tanggal_main' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'durasi_jam' => 2,
            'subtotal' => 280000,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/lapangan/{$lapangan->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('lapangan', ['id' => $lapangan->id]);

        // Hapus transaksi -> lapangan bisa dihapus dan foto ikut terhapus
        $booking->delete();
        $imgToDelete = $lapangan->gambar;

        $this->actingAs($admin)
            ->delete("/admin/lapangan/{$lapangan->id}")
            ->assertRedirect(route('admin.lapangan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('lapangan', ['id' => $lapangan->id]);
        Storage::disk('public')->assertMissing($imgToDelete);
    }

    public function test_slots_endpoint_reflects_only_active_bookings(): void
    {
        $member = User::factory()->member()->create();
        $kategori = KategoriOlahraga::create(['nama_kategori' => 'Padel', 'slug' => 'padel']);
        $lapangan = Lapangan::create([
            'kategori_id' => $kategori->id,
            'nama_lapangan' => 'Padel 1',
            'slug' => 'padel-1',
            'lokasi' => 'Rooftop',
            'harga_siang' => 200000,
            'harga_malam' => 250000,
            'status_aktif' => true,
        ]);

        $tanggal = now()->addDays(2)->toDateString();

        // 1. Terkonfirmasi 10:00-12:00 (jam 10, 11 harus muncul)
        $b1 = Booking::create([
            'kode_booking' => 'BK-SLOT-1',
            'member_id' => $member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 400000,
            'potongan_diskon' => 0,
            'total_bayar' => 400000,
            'status_booking' => 'terkonfirmasi',
            'batas_bayar' => now()->addHour(),
        ]);
        DetailBooking::create([
            'booking_id' => $b1->id,
            'lapangan_id' => $lapangan->id,
            'tanggal_main' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'durasi_jam' => 2,
            'subtotal' => 400000,
        ]);

        // 2. Menunggu bayar belum expired 18:00-19:00 (jam 18 harus muncul)
        $b2 = Booking::create([
            'kode_booking' => 'BK-SLOT-2',
            'member_id' => $member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 250000,
            'potongan_diskon' => 0,
            'total_bayar' => 250000,
            'status_booking' => 'menunggu_bayar',
            'batas_bayar' => now()->addMinutes(30),
        ]);
        DetailBooking::create([
            'booking_id' => $b2->id,
            'lapangan_id' => $lapangan->id,
            'tanggal_main' => $tanggal,
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'durasi_jam' => 1,
            'subtotal' => 250000,
        ]);

        // 3. Dibatalkan & Menunggu bayar expired (jam 14 & 20 TIDAK boleh muncul)
        $b3 = Booking::create([
            'kode_booking' => 'BK-SLOT-3',
            'member_id' => $member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 200000,
            'potongan_diskon' => 0,
            'total_bayar' => 200000,
            'status_booking' => 'dibatalkan',
            'batas_bayar' => now()->addHour(),
        ]);
        DetailBooking::create([
            'booking_id' => $b3->id,
            'lapangan_id' => $lapangan->id,
            'tanggal_main' => $tanggal,
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '15:00:00',
            'durasi_jam' => 1,
            'subtotal' => 200000,
        ]);

        $b4 = Booking::create([
            'kode_booking' => 'BK-SLOT-4',
            'member_id' => $member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 250000,
            'potongan_diskon' => 0,
            'total_bayar' => 250000,
            'status_booking' => 'menunggu_bayar',
            'batas_bayar' => now()->subMinutes(10),
        ]);
        DetailBooking::create([
            'booking_id' => $b4->id,
            'lapangan_id' => $lapangan->id,
            'tanggal_main' => $tanggal,
            'jam_mulai' => '20:00:00',
            'jam_selesai' => '21:00:00',
            'durasi_jam' => 1,
            'subtotal' => 250000,
        ]);

        $this->getJson("/lapangan/{$lapangan->slug}/slots?tanggal={$tanggal}")
            ->assertStatus(200)
            ->assertExactJson([
                'lapangan_id' => $lapangan->id,
                'tanggal' => $tanggal,
                'booked_hours' => [10, 11, 18],
                'open_hour' => 7,
                'close_hour' => 23,
                'night_from' => 18,
            ]);
    }

    public function test_metode_pembayaran_crud_and_delete_protection(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->post('/admin/metode-pembayaran', [
                'nama_metode' => 'Transfer Mandiri',
                'nomor_rekening' => '1122334455',
                'atas_nama' => 'LapangIn Arena',
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('admin.metode-pembayaran.index'))
            ->assertSessionHas('success');

        $metode = MetodePembayaran::where('nama_metode', 'Transfer Mandiri')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/metode-pembayaran/{$metode->id}", [
                'nama_metode' => 'Mandiri VA',
                'nomor_rekening' => '1122334455',
                'atas_nama' => 'LapangIn Official',
            ])
            ->assertRedirect(route('admin.metode-pembayaran.index'));

        $metode->refresh();
        $this->assertSame('Mandiri VA', $metode->nama_metode);
        $this->assertFalse($metode->status_aktif);

        $booking = Booking::create([
            'kode_booking' => 'BK-MTP-01',
            'member_id' => $member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 100000,
            'potongan_diskon' => 0,
            'total_bayar' => 100000,
            'status_booking' => 'menunggu_verifikasi',
            'batas_bayar' => now()->addHour(),
        ]);
        Pembayaran::create([
            'booking_id' => $booking->id,
            'metode_id' => $metode->id,
            'jenis_bayar' => 'lunas',
            'jumlah_bayar' => 100000,
            'bukti_transfer' => 'bukti/test.jpg',
            'tanggal_bayar' => now(),
            'status_verifikasi' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/metode-pembayaran/{$metode->id}")
            ->assertSessionHas('error');

        $booking->delete();

        $this->actingAs($admin)
            ->delete("/admin/metode-pembayaran/{$metode->id}")
            ->assertRedirect(route('admin.metode-pembayaran.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('metode_pembayaran', ['id' => $metode->id]);
    }

    public function test_promo_crud_uppercases_code_and_protects_used_promo(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->post('/admin/promo', [
                'kode_promo' => '  weekend20 ',
                'persen_diskon' => 20,
                'min_transaksi' => 150000,
                'kuota' => 25,
                'berlaku_sampai' => now()->addDays(14)->toDateString(),
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('admin.promo.index'))
            ->assertSessionHas('success');

        $promo = Promo::where('kode_promo', 'WEEKEND20')->firstOrFail();
        $this->assertSame(20, $promo->persen_diskon);

        $this->actingAs($admin)
            ->put("/admin/promo/{$promo->id}", [
                'kode_promo' => 'weekend25',
                'persen_diskon' => 25,
                'min_transaksi' => 200000,
                'kuota' => 30,
                'berlaku_sampai' => now()->addDays(20)->toDateString(),
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('admin.promo.index'));

        $promo->refresh();
        $this->assertSame('WEEKEND25', $promo->kode_promo);

        $booking = Booking::create([
            'kode_booking' => 'BK-PRM-01',
            'member_id' => $member->id,
            'promo_id' => $promo->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 200000,
            'potongan_diskon' => 50000,
            'total_bayar' => 150000,
            'status_booking' => 'terkonfirmasi',
            'batas_bayar' => now()->addHour(),
        ]);

        $this->actingAs($admin)
            ->delete("/admin/promo/{$promo->id}")
            ->assertSessionHas('error');

        $booking->delete();

        $this->actingAs($admin)
            ->delete("/admin/promo/{$promo->id}")
            ->assertRedirect(route('admin.promo.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('promo', ['id' => $promo->id]);
    }

    public function test_admin_users_crud_protects_self_and_optional_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/users', [
                'nama' => 'Operator Baru',
                'email' => 'operator@lapangin.test',
                'no_telp' => '081234567000',
                'role' => 'admin',
                'kode_admin' => 'ADM-002',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $operator = User::where('email', 'operator@lapangin.test')->firstOrFail();

        // Update tanpa mengubah password
        $this->actingAs($admin)
            ->put("/admin/users/{$operator->id}", [
                'nama' => 'Operator Senior',
                'email' => 'operator@lapangin.test',
                'no_telp' => '081234567000',
                'role' => 'member',
                'kode_admin' => 'ADM-002',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $operator->refresh();
        $this->assertSame('Operator Senior', $operator->nama);
        $this->assertSame('member', $operator->role);
        $this->assertNull($operator->kode_admin);
        $this->assertTrue(Hash::check('rahasia123', $operator->password));

        // Cegah admin menurunkan peran diri sendiri atau menghapus diri sendiri
        $this->actingAs($admin)
            ->from("/admin/users/{$admin->id}/edit")
            ->put("/admin/users/{$admin->id}", [
                'nama' => $admin->nama,
                'email' => $admin->email,
                'role' => 'member',
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Hapus user lain yang belum punya transaksi
        $this->actingAs($admin)
            ->delete("/admin/users/{$operator->id}")
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $operator->id]);
    }
}
