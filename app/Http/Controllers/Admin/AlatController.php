<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KondisiAlat;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlatController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $idKategori = (string) $request->query('kategori', '');
        $kondisi = (string) $request->query('kondisi', '');

        $alat = Alat::query()
            ->with('kategori:id_kategori,nama_kategori')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama_alat', 'like', "%{$search}%")
                        ->orWhere('kode_alat', 'like', "%{$search}%")
                        ->orWhere('spesifikasi', 'like', "%{$search}%");
                });
            })
            ->when($idKategori !== '', fn ($q) => $q->where('id_kategori', (int) $idKategori))
            ->when($kondisi !== '', fn ($q) => $q->where('kondisi', $kondisi))
            ->orderBy('nama_alat')
            ->paginate((int) config('dwigear.pagination_per_page', 10))
            ->withQueryString();

        return view('admin.alat.index', [
            'alatList' => $alat,
            'kategoriList' => Kategori::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']),
            'kondisiList' => KondisiAlat::cases(),
            'filters' => compact('search', 'idKategori', 'kondisi'),
        ]);
    }

    public function create(): View
    {
        return view('admin.alat.form', [
            'alat' => new Alat(['kondisi' => KondisiAlat::Baik, 'stok' => 1]),
            'kategoriList' => Kategori::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']),
            'kondisiList' => KondisiAlat::cases(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'kode_alat' => ['required', 'string', 'max:30', Rule::unique('alat', 'kode_alat')],
            'nama_alat' => ['required', 'string', 'max:120'],
            'spesifikasi' => ['nullable', 'string', 'max:1000'],
            'kondisi' => ['required', Rule::enum(KondisiAlat::class)],
            'stok' => ['required', 'integer', 'min:0', 'max:9999'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('alat', 'public');
        }

        $alat = Alat::create($validated);

        ActivityLogger::log('tambah_alat', "Menambahkan alat baru: {$alat->kode_alat} - {$alat->nama_alat} (stok: {$alat->stok}).");

        return redirect()->route('admin.alat.index')
            ->with('success', "Alat {$alat->nama_alat} berhasil ditambahkan.");
    }

    public function edit(Alat $alat): View
    {
        return view('admin.alat.form', [
            'alat' => $alat,
            'kategoriList' => Kategori::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']),
            'kondisiList' => KondisiAlat::cases(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Alat $alat): RedirectResponse
    {
        $validated = $request->validate([
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'kode_alat' => [
                'required',
                'string',
                'max:30',
                Rule::unique('alat', 'kode_alat')->ignore($alat->id_alat, 'id_alat'),
            ],
            'nama_alat' => ['required', 'string', 'max:120'],
            'spesifikasi' => ['nullable', 'string', 'max:1000'],
            'kondisi' => ['required', Rule::enum(KondisiAlat::class)],
            'stok' => ['required', 'integer', 'min:0', 'max:9999'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            if ($alat->foto) {
                Storage::disk('public')->delete($alat->foto);
            }
            $validated['foto'] = $request->file('foto')->store('alat', 'public');
        }

        $alat->update($validated);

        ActivityLogger::log('ubah_alat', "Memperbarui alat: {$alat->kode_alat} - {$alat->nama_alat} (stok: {$alat->stok}).");

        return redirect()->route('admin.alat.index')
            ->with('success', "Data alat {$alat->nama_alat} berhasil diperbarui.");
    }

    public function destroy(Alat $alat): RedirectResponse
    {
        if ($alat->detailPeminjaman()->exists()) {
            return back()->with('error', "Alat {$alat->nama_alat} sudah memiliki riwayat peminjaman sehingga tidak dapat dihapus.");
        }

        if ($alat->foto) {
            Storage::disk('public')->delete($alat->foto);
        }

        $nama = $alat->nama_alat;
        $alat->delete();

        ActivityLogger::log('hapus_alat', "Menghapus alat: {$nama}.");

        return redirect()->route('admin.alat.index')
            ->with('success', "Alat {$nama} berhasil dihapus.");
    }
}
