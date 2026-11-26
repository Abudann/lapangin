<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Promo;
use App\Models\User;
use Database\Seeders\DemoBookingSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlackBoxAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private Lapangan $lapangan;

    private MetodePembayaran $metode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->admin = User::factory()->admin()->create();
        $this->member = User::factory()->create([
            'email' => 'member.blackbox@example.test',
            'password' => 'Password123!',
        ]);
        $this->lapangan = Lapangan::query()->where('slug', 'futsal-arena-a')->firstOrFail();
        $this->metode = MetodePembayaran::query()->where('status_aktif', true)->firstOrFail();
    }

    public function test_guest_redirected_from_court_detail_returns_to_court_after_login_and_blocks_open_redirect(): void
    {
        $target = route('lapangan.show', $this->lapangan->slug, false);

        $this->get(route('login', ['redirect' => $target]))
            ->assertStatus(200);

        $this->post(route('login.attempt'), [
            'email' => $this->member->email,
            'password' => 'Password123!',
        ])->assertRedirect($target);

        $this->post(route('logout'));

        // Pastikan external redirect tidak diikuti (anti open redirect)
        $this->get(route('login', ['redirect' => 'https://evil.example']))
            ->assertStatus(200);

        $this->post(route('login.attempt'), [
            'email' => $this->member->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('home'));
    }

    public function test_preview_promo_endpoint_returns_accurate_json_or_validation_error(): void
    {
        // Promo HEMAT10 valid pada 2 slot malam/siang (>= 100rb)
        $this->actingAs($this->member)
            ->postJson(route('member.booking.preview-promo'), [
                'lapangan_id' => $this->lapangan->id,
                'slots' => '17,18',
                'kode_promo' => 'HEMAT10',
            ])
            ->assertStatus(200)
            ->assertJsonPath('valid', true)
            ->assertJsonPath('promo.code', 'HEMAT10');

        // Kode tidak dikenal
        $this->actingAs($this->member)
            ->postJson(route('member.booking.preview-promo'), [
                'lapangan_id' => $this->lapangan->id,
                'slots' => [18],
                'kode_promo' => 'KODENGASAL',
            ])
            ->assertStatus(200)
            ->assertJsonPath('valid', false);

        // Total di bawah minimal transaksi (MALAMSERU butuh 250.000, 1 slot siang hanya 120.000)
        $this->actingAs($this->member)
            ->postJson(route('member.booking.preview-promo'), [
                'lapangan_id' => $this->lapangan->id,
                'slots' => [10],
                'kode_promo' => 'MALAMSERU',
            ])
            ->assertStatus(200)
            ->assertJsonPath('valid', false);

        // Slots kosong mengembalikan HTTP 422 validation error, slots non-angka mengembalikan JSON valid: false
        $this->actingAs($this->member)
            ->postJson(route('member.booking.preview-promo'), [
                'lapangan_id' => $this->lapangan->id,
                'slots' => [],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('slots');

        $this->actingAs($this->member)
            ->postJson(route('member.booking.preview-promo'), [
                'lapangan_id' => $this->lapangan->id,
                'slots' => 'abc',
            ])
            ->assertStatus(422)
            ->assertJsonPath('valid', false);
    }

    public function test_payment_upload_rejects_invalid_extension_and_oversized_file(): void
    {
        Storage::fake('public');

        $tanggal = now()->addDays(2)->toDateString();

        $this->actingAs($this->member)->post(route('member.booking.store'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'slots' => '18',
        ]);

        $booking = Booking::query()->latest('id')->firstOrFail();

        // Ekstensi .txt harus ditolak validator
        $this->actingAs($this->member)
            ->post(route('member.pembayaran.store', $booking->kode_booking), [
                'metode_id' => $this->metode->id,
                'jenis_bayar' => 'lunas',
                'bukti_transfer' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('bukti_transfer');

        // Ukuran > 2048 KB harus ditolak validator
        $this->actingAs($this->member)
            ->post(route('member.pembayaran.store', $booking->kode_booking), [
                'metode_id' => $this->metode->id,
                'jenis_bayar' => 'lunas',
                'bukti_transfer' => UploadedFile::fake()->create('terlalu-besar.pdf', 2500, 'application/pdf'),
            ])
            ->assertSessionHasErrors('bukti_transfer');

        $this->assertSame('menunggu_bayar', $booking->fresh()->status_booking);
    }

    public function test_admin_can_cancel_confirmed_booking_and_restore_promo_quota_but_cannot_cancel_completed(): void
    {
        $tanggal = now()->addDays(5)->toDateString();
        $promo = Promo::query()->where('kode_promo', 'HEMAT10')->firstOrFail();
        $initialQuota = $promo->kuota;

        $this->actingAs($this->member)->post(route('member.booking.store'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'slots' => '19',
            'kode_promo' => 'HEMAT10',
        ]);

        $booking = Booking::query()->latest('id')->firstOrFail();
        $booking->update(['status_booking' => 'terkonfirmasi']);
        $this->assertSame($initialQuota - 1, $promo->fresh()->kuota);

        // Admin membatalkan booking terkonfirmasi -> status dibatalkan & kuota promo kembali
        $this->actingAs($this->admin)
            ->patch(route('admin.booking.cancel', $booking))
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $booking->fresh()->status_booking);
        $this->assertSame($initialQuota, $promo->fresh()->kuota);

        // Booking yang sudah selesai tidak boleh dibatalkan
        $completed = Booking::create([
            'kode_booking' => 'BK-BB-SELESAI',
            'member_id' => $this->member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 150000,
            'potongan_diskon' => 0,
            'total_bayar' => 150000,
            'status_booking' => 'selesai',
            'batas_bayar' => now()->addHour(),
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.booking.cancel', $completed))
            ->assertSessionHas('error');

        $this->assertSame('selesai', $completed->fresh()->status_booking);
    }

    public function test_role_guards_on_booking_routes(): void
    {
        // Tamu tidak boleh mengakses daftar booking member
        $this->get(route('member.booking.index'))
            ->assertRedirect(route('login'));

        // Admin tidak boleh membuat booking via endpoint member
        $this->actingAs($this->admin)
            ->post(route('member.booking.store'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => now()->addDay()->toDateString(),
                'slots' => '18',
            ])
            ->assertStatus(403);
    }

    public function test_custom_error_pages_render_for_404_and_403(): void
    {
        $this->get('/halaman-tidak-ditemukan-404')
            ->assertStatus(404)
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke Beranda');

        $this->actingAs($this->member)
            ->get('/admin')
            ->assertStatus(403)
            ->assertSee('Akses ke halaman ini ditolak')
            ->assertSee('Lihat Booking Saya');
    }

    public function test_demo_booking_seeder_is_idempotent_and_creates_five_varied_bookings(): void
    {
        Storage::fake('public');

        $this->seed(UserSeeder::class);
        $this->seed(DemoBookingSeeder::class);
        $this->seed(DemoBookingSeeder::class);

        $this->assertSame(5, Booking::query()->count());

        $statuses = Booking::query()
            ->where('kode_booking', 'like', 'BK-DEMO-%')
            ->pluck('status_booking', 'kode_booking')
            ->all();

        $this->assertSame('selesai', $statuses['BK-DEMO-0001'] ?? null);
        $this->assertSame('terkonfirmasi', $statuses['BK-DEMO-0002'] ?? null);
        $this->assertSame('menunggu_verifikasi', $statuses['BK-DEMO-0003'] ?? null);
        $this->assertSame('menunggu_bayar', $statuses['BK-DEMO-0004'] ?? null);
        $this->assertSame('ditolak', $statuses['BK-DEMO-0005'] ?? null);

        Storage::disk('public')->assertExists('bukti-transfer/demo-0001.png');
        Storage::disk('public')->assertExists('bukti-transfer/demo-0002.png');
        Storage::disk('public')->assertExists('bukti-transfer/demo-0003.png');
        Storage::disk('public')->assertExists('bukti-transfer/demo-0005.png');
    }
}
