<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlatController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $idKategori = (string) $request->query('kategori', '');

        $alatList = Alat::query()
            ->with('kategori:id_kategori,nama_kategori')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama_alat', 'like', "%{$search}%")
                        ->orWhere('kode_alat', 'like', "%{$search}%")
                        ->orWhere('spesifikasi', 'like', "%{$search}%");
                });
            })
            ->when($idKategori !== '', fn ($q) => $q->where('id_kategori', (int) $idKategori))
            ->orderByDesc('stok')
            ->orderBy('nama_alat')
            ->paginate(12)
            ->withQueryString();

        $keranjang = (array) $request->session()->get('dwigear_cart', []);

        return view('peminjam.alat.index', [
            'alatList' => $alatList,
            'kategoriList' => Kategori::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']),
            'filters' => compact('search', 'idKategori'),
            'keranjang' => $keranjang,
            'keranjangCount' => count($keranjang),
            'keranjangTotalUnit' => array_sum(array_map('intval', $keranjang)),
        ]);
    }
}
