<?php

namespace App\Http\Controllers\Peminjam;

use App\Enums\KondisiAlat;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_alat' => ['required', 'exists:alat,id_alat'],
            'jumlah' => ['nullable', 'integer', 'min:1'],
        ]);

        $alat = Alat::findOrFail($validated['id_alat']);

        if ($alat->stok <= 0 || $alat->kondisi === KondisiAlat::RusakBerat) {
            return back()->with('error', "Alat {$alat->nama_alat} sedang tidak tersedia untuk dipinjam.");
        }

        $cart = (array) $request->session()->get('dwigear_cart', []);
        $id = (int) $alat->id_alat;
        $tambah = (int) ($validated['jumlah'] ?? 1);
        $qtyBaru = (int) ($cart[$id] ?? 0) + $tambah;

        if ($qtyBaru > $alat->stok) {
            return back()->with('error', "Jumlah {$alat->nama_alat} di keranjang tidak boleh melebihi stok tersedia ({$alat->stok}).");
        }

        $cart[$id] = $qtyBaru;
        $request->session()->put('dwigear_cart', $cart);

        return back()->with('success', "{$alat->nama_alat} ditambahkan ke pengajuan ({$qtyBaru} unit).");
    }

    public function update(Request $request, Alat $alat): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $qty = (int) $validated['jumlah'];
        if ($qty > $alat->stok) {
            return back()->with('error', "Jumlah {$alat->nama_alat} tidak boleh melebihi stok tersedia ({$alat->stok}).");
        }

        $cart = (array) $request->session()->get('dwigear_cart', []);
        $cart[(int) $alat->id_alat] = $qty;
        $request->session()->put('dwigear_cart', $cart);

        return back()->with('success', "Jumlah {$alat->nama_alat} diperbarui menjadi {$qty} unit.");
    }

    public function destroy(Request $request, Alat $alat): RedirectResponse
    {
        $cart = (array) $request->session()->get('dwigear_cart', []);
        unset($cart[(int) $alat->id_alat]);
        $request->session()->put('dwigear_cart', $cart);

        return back()->with('success', "{$alat->nama_alat} dihapus dari keranjang pengajuan.");
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget('dwigear_cart');

        return back()->with('success', 'Keranjang pengajuan berhasil dikosongkan.');
    }
}
