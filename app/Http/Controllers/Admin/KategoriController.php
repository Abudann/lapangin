<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriOlahraga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * CRUD master Kategori Olahraga di panel Admin (Futsal, Badminton, Basket, dsb.).
 */
class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $kategoris = KategoriOlahraga::query()
            ->withCount('lapangan')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama_kategori', 'like', "%{$q}%")
                        ->orWhere('deskripsi', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama_kategori')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kategori.index', [
            'kategoris' => $kategoris,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.kategori.create', [
            'kategori' => new KategoriOlahraga(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ]);

        $data['slug'] = $this->uniqueSlug($data['nama_kategori']);

        KategoriOlahraga::create($data);

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori olahraga berhasil ditambahkan.');
    }

    public function edit(KategoriOlahraga $kategori): View
    {
        return view('admin.kategori.edit', [
            'kategori' => $kategori,
        ]);
    }

    public function update(Request $request, KategoriOlahraga $kategori): RedirectResponse
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ]);

        $data['slug'] = $this->uniqueSlug($data['nama_kategori'], $kategori->id);

        $kategori->update($data);

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori olahraga berhasil diperbarui.');
    }

    /**
     * Menghapus kategori — ditolak otomatis jika masih memiliki lapangan terdaftar (jaga integritas relasi).
     */
    public function destroy(KategoriOlahraga $kategori): RedirectResponse
    {
        if ($kategori->lapangan()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih memiliki data lapangan.');
        }

        $kategori->delete();

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori olahraga berhasil dihapus.');
    }

    /**
     * Membuat slug URL unik dari nama kategori (tambah akhiran -2, -3, dst. jika bentrok).
     */
    private function uniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'kategori';
        $slug = $base;
        $counter = 2;

        while (
            KategoriOlahraga::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
