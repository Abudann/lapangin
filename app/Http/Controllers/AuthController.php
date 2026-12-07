<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Mengelola autentikasi akun: login, registrasi member baru, dan logout.
 */
class AuthController extends Controller
{
    /**
     * Menampilkan halaman login (resources/views/auth/login.blade.php).
     */
    public function showLogin(Request $request): View
    {
        // Izinkan redirect balik ke path internal saja (diawali '/' bukan '//') untuk mencegah open redirect
        $redirect = $request->query('redirect');
        if (is_string($redirect) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            $request->session()->put('url.intended', $redirect);
        }

        return view('auth.login');
    }

    /**
     * Memverifikasi kredensial email & password (Bcrypt) lalu mengarahkan sesuai role.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ]);
        }

        // Regenerasi ID sesi setelah login berhasil untuk mencegah serangan session fixation
        $request->session()->regenerate();

        $target = $request->user()->isAdmin()
            ? route('admin.dashboard')
            : route('home');

        return redirect()->intended($target);
    }

    /**
     * Menampilkan form registrasi akun member (resources/views/auth/register.blade.php).
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Mendaftarkan pengguna baru — role selalu dikunci 'member' di server (tidak bisa diubah dari form).
     */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'no_telp' => ['required', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Password otomatis di-hash (Bcrypt) oleh cast 'hashed' pada model User
        $user = User::create([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'no_telp' => $data['no_telp'],
            'alamat' => $data['alamat'] ?? null,
            'password' => $data['password'],
            'role' => 'member',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('home')
            ->with('success', 'Akun member berhasil dibuat. Selamat datang di LapangIn.');
    }

    /**
     * Mengakhiri sesi login sekaligus mereset session & CSRF token.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('info', 'Anda telah keluar dari akun.');
    }
}
