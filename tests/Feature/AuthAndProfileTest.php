<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_register_and_is_logged_in(): void
    {
        $response = $this->post('/register', [
            'nama' => 'Salsa Ramadhani',
            'email' => 'salsa@lapangin.test',
            'no_telp' => '081234567899',
            'alamat' => 'Jl. Pemuda No. 10',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'salsa@lapangin.test')->firstOrFail();
        $this->assertSame('member', $user->role);
        $this->assertNotNull($user->tanggal_daftar);
    }

    public function test_admin_and_member_login_redirect_by_role_and_invalid_login_fails(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => 'rahasia123',
        ]);
        $member = User::factory()->member()->create([
            'password' => 'rahasia123',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $member->email,
                'password' => 'password-salah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $member->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($member);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_routes_enforce_authentication_and_admin_role(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/profil')->assertRedirect(route('login'));

        $member = User::factory()->member()->create();
        $this->actingAs($member)->get('/admin')->assertStatus(403);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertStatus(200);
        $this->actingAs($admin)->get('/profil')->assertStatus(200);
    }

    public function test_user_can_update_profile_and_upload_avatar_with_validation(): void
    {
        Storage::fake('public');

        $member = User::factory()->member()->create();

        $this->actingAs($member)->get('/profil')->assertStatus(200);

        $badFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($member)
            ->from('/profil')
            ->put('/profil', [
                'nama' => 'Nama Baru',
                'no_telp' => '081200011122',
                'alamat' => 'Alamat Baru',
                'foto_profil' => $badFile,
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors('foto_profil');

        $firstAvatar = UploadedFile::fake()->image('avatar1.jpg', 200, 200);
        $this->actingAs($member)
            ->put('/profil', [
                'nama' => 'Budi Santoso',
                'no_telp' => '081200011122',
                'alamat' => 'Jl. Baru No. 5',
                'foto_profil' => $firstAvatar,
            ])
            ->assertRedirect('/profil')
            ->assertSessionHas('success');

        $member->refresh();
        $firstPath = $member->foto_profil;
        $this->assertSame('Budi Santoso', $member->nama);
        $this->assertSame('081200011122', $member->no_telp);
        $this->assertSame('Jl. Baru No. 5', $member->alamat);
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $secondAvatar = UploadedFile::fake()->image('avatar2.png', 200, 200);
        $this->actingAs($member)
            ->put('/profil', [
                'nama' => 'Budi Santoso',
                'no_telp' => '081200011122',
                'alamat' => 'Jl. Baru No. 5',
                'foto_profil' => $secondAvatar,
            ])
            ->assertRedirect('/profil');

        $member->refresh();
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($member->foto_profil);
    }

    public function test_user_can_change_password_only_with_correct_current_password(): void
    {
        $user = User::factory()->member()->create([
            'password' => 'passwordlama123',
        ]);

        $this->actingAs($user)
            ->from('/profil')
            ->put('/profil/password', [
                'current_password' => 'salahbanget',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('passwordlama123', $user->password));

        $this->actingAs($user)
            ->put('/profil/password', [
                'current_password' => 'passwordlama123',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('passwordbaru123', $user->password));
    }
}
