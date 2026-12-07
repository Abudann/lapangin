<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * CRUD master Lapangan di panel Admin (tarif siang/malam, status aktif/perawatan, fasilitas, dan foto).
 */
class LapanganController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori_id', '');
        $status = $request->query('status', '');

        $lapangans = Lapangan::query()
            ->with('kategori')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama_lapangan', 'like', "%{$q}%")
                        ->orWhere('lokasi', 'like', "%{$q}%");
                });
            })
            ->when($kategoriId !== '', fn ($query) => $query->where('kategori_id', $kategoriId))
            ->when($status === 'aktif', fn ($query) => $query->where('status_aktif', true))
            ->when($status === 'perawatan', fn ($query) => $query->where('status_aktif', false))
            ->orderBy('nama_lapangan')
            ->paginate(10)
            ->withQueryString();

        $kategoris = KategoriOlahraga::query()->orderBy('nama_kategori')->get();

        return view('admin.lapangan.index', [
            'lapangans' => $lapangans,
            'kategoris' => $kategoris,
            'q' => $q,
            'kategoriId' => $kategoriId,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.lapangan.create', [
            'lapangan' => new Lapangan(['status_aktif' => true]),
            'kategoris' => KategoriOlahraga::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['slug'] = $this->uniqueSlug($data['nama_lapangan']);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('lapangan', 'public');
        }

        Lapangan::create($data);

        return redirect()
            ->route('admin.lapangan.index')
            ->with('success', 'Data lapangan berhasil ditambahkan.');
    }

    public function edit(Lapangan $lapangan): View
    {
        return view('admin.lapangan.edit', [
            'lapangan' => $lapangan,
            'kategoris' => KategoriOlahraga::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, Lapangan $lapangan): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['slug'] = $this->uniqueSlug($data['nama_lapangan'], $lapangan->id);

        if ($request->hasFile('gambar')) {
            if ($lapangan->gambar && Storage::disk('public')->exists($lapangan->gambar)) {
                Storage::disk('public')->delete($lapangan->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('lapangan', 'public');
        } elseif ($request->boolean('hapus_gambar')) {
            if ($lapangan->gambar && Storage::disk('public')->exists($lapangan->gambar)) {
                Storage::disk('public')->delete($lapangan->gambar);
            }
            $data['gambar'] = null;
        } else {
            unset($data['gambar']);
        }

        $lapangan->update($data);

        return redirect()
            ->route('admin.lapangan.index')
            ->with('success', 'Data lapangan berhasil diperbarui.');
    }

    /**
     * Menghapus lapangan beserta fotonya — ditolak jika sudah pernah dipakai transaksi booking.
     */
    public function destroy(Lapangan $lapangan): RedirectResponse
    {
        if ($lapangan->detailBookings()->exists()) {
            return back()->with('error', 'Lapangan tidak dapat dihapus karena sudah tercatat dalam transaksi booking. Nonaktifkan status lapangan jika tidak digunakan.');
        }

        if ($lapangan->gambar && Storage::disk('public')->exists($lapangan->gambar)) {
            Storage::disk('public')->delete($lapangan->gambar);
        }

        $lapangan->delete();

        return redirect()
            ->route('admin.lapangan.index')
            ->with('success', 'Data lapangan berhasil dihapus.');
    }

    /**
     * Validasi form lapangan + ubah input fasilitas pisah koma menjadi array JSON.
     */
    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'kategori_id' => ['required', 'exists:kategori_olahraga,id'],
            'nama_lapangan' => ['required', 'string', 'max:120'],
            'lokasi' => ['required', 'string', 'max:120'],
            'permukaan' => ['nullable', 'string', 'max:80'],
            'ukuran' => ['nullable', 'string', 'max:40'],
            'kapasitas' => ['nullable', 'string', 'max:40'],
            'fasilitas_text' => ['nullable', 'string', 'max:500'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'harga_siang' => ['required', 'numeric', 'min:0'],
            'harga_malam' => ['required', 'numeric', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $fasilitasRaw = trim((string) ($validated['fasilitas_text'] ?? ''));
        $fasilitas = $fasilitasRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $fasilitasRaw))))
            : null;

        unset($validated['fasilitas_text']);
        $validated['fasilitas'] = $fasilitas;
        $validated['status_aktif'] = $request->boolean('status_aktif');

        return $validated;
    }

    /**
     * Menghasilkan slug URL unik (dipakai di /lapangan/{slug}) agar tidak bentrok antar lapangan.
     */
    private function uniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'lapangan';
        $slug = $base;
        $counter = 2;

        while (
            Lapangan::query()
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
