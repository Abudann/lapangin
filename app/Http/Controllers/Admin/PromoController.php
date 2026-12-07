<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD master Kode Promo di panel Admin (persentase diskon, minimal transaksi, kuota, dan masa berlaku).
 */
class PromoController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $promos = Promo::query()
            ->when($q !== '', fn ($query) => $query->where('kode_promo', 'like', "%{$q}%"))
            ->orderByDesc('status_aktif')
            ->orderBy('berlaku_sampai')
            ->paginate(10)
            ->withQueryString();

        return view('admin.promo.index', [
            'promos' => $promos,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.promo.create', [
            'promo' => new Promo([
                'status_aktif' => true,
                'berlaku_sampai' => now()->addDays(30)->toDateString(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        Promo::create($data);

        return redirect()
            ->route('admin.promo.index')
            ->with('success', 'Promo berhasil ditambahkan.');
    }

    public function edit(Promo $promo): View
    {
        return view('admin.promo.edit', [
            'promo' => $promo,
        ]);
    }

    public function update(Request $request, Promo $promo): RedirectResponse
    {
        $data = $this->validateData($request, $promo->id);

        $promo->update($data);

        return redirect()
            ->route('admin.promo.index')
            ->with('success', 'Promo berhasil diperbarui.');
    }

    /**
     * Menghapus promo — ditolak jika sudah pernah terpakai di booking agar riwayat diskon tetap utuh.
     */
    public function destroy(Promo $promo): RedirectResponse
    {
        if ($promo->bookings()->exists()) {
            return back()->with('error', 'Promo tidak dapat dihapus karena sudah pernah dipakai pada transaksi booking. Nonaktifkan statusnya jika tidak berlaku.');
        }

        $promo->delete();

        return redirect()
            ->route('admin.promo.index')
            ->with('success', 'Promo berhasil dihapus.');
    }

    /**
     * Menormalkan kode promo ke huruf besar lalu memvalidasi keunikan, persen (1–100), kuota, dan tanggal berlaku.
     */
    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'kode_promo' => strtoupper(trim((string) $request->input('kode_promo'))),
        ]);

        $validated = $request->validate([
            'kode_promo' => [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                Rule::unique('promo', 'kode_promo')->ignore($ignoreId),
            ],
            'persen_diskon' => ['required', 'integer', 'min:1', 'max:100'],
            'min_transaksi' => ['required', 'numeric', 'min:0'],
            'kuota' => ['required', 'integer', 'min:0'],
            'berlaku_sampai' => ['required', 'date'],
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif');

        return $validated;
    }
}
