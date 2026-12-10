<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Moderasi ulasan & rating lapangan di panel Admin (melihat daftar ulasan dan menghapus ulasan tidak pantas).
 */
class UlasanController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $rating = $request->query('rating');
        $lapanganId = $request->query('lapangan_id');

        $ulasans = Ulasan::query()
            ->with(['lapangan.kategori', 'member', 'booking'])
            ->when($rating !== null && $rating !== '' && in_array((int) $rating, [1, 2, 3, 4, 5], true), fn ($query) => $query->where('rating', (int) $rating))
            ->when($lapanganId !== null && $lapanganId !== '', fn ($query) => $query->where('lapangan_id', (int) $lapanganId))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('komentar', 'like', "%{$q}%")
                        ->orWhereHas('member', fn ($m) => $m->where('nama', 'like', "%{$q}%"))
                        ->orWhereHas('booking', fn ($b) => $b->where('kode_booking', 'like', "%{$q}%"))
                        ->orWhereHas('lapangan', fn ($l) => $l->where('nama_lapangan', 'like', "%{$q}%"));
                });
            })
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        $lapangans = Lapangan::query()->orderBy('nama_lapangan')->get(['id', 'nama_lapangan']);
        $avgRating = Ulasan::query()->avg('rating');
        $totalUlasan = Ulasan::query()->count();

        return view('admin.ulasan.index', [
            'ulasans' => $ulasans,
            'lapangans' => $lapangans,
            'q' => $q,
            'rating' => $rating,
            'lapanganId' => $lapanganId,
            'avgRating' => $avgRating !== null ? round((float) $avgRating, 1) : null,
            'totalUlasan' => $totalUlasan,
        ]);
    }

    public function destroy(Ulasan $ulasan): RedirectResponse
    {
        $kode = $ulasan->booking?->kode_booking ?? "#{$ulasan->booking_id}";
        $ulasan->delete();

        return back()->with('success', "Ulasan untuk booking {$kode} berhasil dihapus.");
    }
}
