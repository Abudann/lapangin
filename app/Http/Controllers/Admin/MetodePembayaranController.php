<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetodePembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CRUD master Metode Pembayaran di panel Admin (rekening bank & e-wallet tujuan transfer member).
 */
class MetodePembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $metodes = MetodePembayaran::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama_metode', 'like', "%{$q}%")
                        ->orWhere('nomor_rekening', 'like', "%{$q}%")
                        ->orWhere('atas_nama', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama_metode')
            ->paginate(10)
            ->withQueryString();

        return view('admin.metode-pembayaran.index', [
            'metodes' => $metodes,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.metode-pembayaran.create', [
            'metode' => new MetodePembayaran(['status_aktif' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        MetodePembayaran::create($data);

        return redirect()
            ->route('admin.metode-pembayaran.index')
            ->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function edit(MetodePembayaran $metode_pembayaran): View
    {
        return view('admin.metode-pembayaran.edit', [
            'metode' => $metode_pembayaran,
        ]);
    }

    public function update(Request $request, MetodePembayaran $metode_pembayaran): RedirectResponse
    {
        $data = $this->validateData($request);

        $metode_pembayaran->update($data);

        return redirect()
            ->route('admin.metode-pembayaran.index')
            ->with('success', 'Metode pembayaran berhasil diperbarui.');
    }

    /**
     * Menghapus metode pembayaran — ditolak jika sudah tercatat pada riwayat pembayaran (cukup nonaktifkan).
     */
    public function destroy(MetodePembayaran $metode_pembayaran): RedirectResponse
    {
        if ($metode_pembayaran->pembayaran()->exists()) {
            return back()->with('error', 'Metode pembayaran tidak dapat dihapus karena sudah digunakan pada transaksi. Nonaktifkan statusnya jika tidak dipakai.');
        }

        $metode_pembayaran->delete();

        return redirect()
            ->route('admin.metode-pembayaran.index')
            ->with('success', 'Metode pembayaran berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'nama_metode' => ['required', 'string', 'max:80'],
            'nomor_rekening' => ['required', 'string', 'max:60'],
            'atas_nama' => ['required', 'string', 'max:100'],
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif');

        return $validated;
    }
}
