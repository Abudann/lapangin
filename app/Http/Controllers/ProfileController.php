<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Pengaturan profil dan ganti password untuk akun yang sedang login (member maupun admin).
 */
class ProfileController extends Controller
{
    /**
     * Menampilkan halaman profil (resources/views/profile/edit.blade.php).
     * Satu view dipakai bersama; layout otomatis menyesuaikan role (sidebar admin vs navbar member).
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'layout' => $user->isAdmin() ? 'layouts.admin' : 'layouts.app',
        ]);
    }

    /**
     * Memperbarui biodata dan foto profil (JPG/PNG maks 2 MB) sekaligus menghapus avatar lama.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        if ($request->hasFile('foto_profil')) {
            // Hapus file avatar lama agar storage tidak menumpuk file tak terpakai
            if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }

            $data['foto_profil'] = $request->file('foto_profil')->store('avatars', 'public');
        } else {
            unset($data['foto_profil']);
        }

        $user->update($data);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Informasi profil berhasil diperbarui.');
    }

    /**
     * Mengubah password akun setelah memastikan password lama benar dan password baru berbeda.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Password akun berhasil diperbarui.');
    }
}
