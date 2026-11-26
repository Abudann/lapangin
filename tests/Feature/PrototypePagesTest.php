<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrototypePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_public_and_guest_auth_pages_render(): void
    {
        $routes = [
            '/',
            '/lapangan',
            '/lapangan?kategori=futsal',
            '/lapangan/futsal-arena-a',
            '/lapangan/basket-half-court',
            '/lacak',
            '/login',
            '/register',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }

    public function test_admin_dashboard_renders_for_authenticated_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200);
    }

    public function test_unknown_lapangan_returns_not_found(): void
    {
        $this->get('/lapangan/tidak-ada')->assertStatus(404);
    }

    public function test_slots_endpoint_returns_json_availability(): void
    {
        $tanggal = now()->toDateString();

        $this->getJson("/lapangan/futsal-arena-a/slots?tanggal={$tanggal}")
            ->assertStatus(200)
            ->assertJsonStructure([
                'lapangan_id',
                'tanggal',
                'booked_hours',
                'open_hour',
                'close_hour',
                'night_from',
            ])
            ->assertJsonPath('tanggal', $tanggal);
    }

    public function test_public_lacak_search_renders_gracefully_when_not_found(): void
    {
        $this->get('/lacak?kode=BK-99999999-XXXX')
            ->assertStatus(200)
            ->assertSee('Kode booking tidak ditemukan');
    }
}
