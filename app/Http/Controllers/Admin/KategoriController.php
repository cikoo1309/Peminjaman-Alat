<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $kategori = Kategori::query()
            ->withCount('alat')
            ->when($search !== '', fn ($q) => $q->where('nama_kategori', 'like', "%{$search}%"))
            ->orderBy('nama_kategori')
            ->paginate((int) config('dwigear.pagination_per_page', 10))
            ->withQueryString();

        return view('admin.kategori.index', compact('kategori', 'search'));
    }

    public function create(): View
    {
        return view('admin.kategori.form', [
            'kategori' => new Kategori,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:80', Rule::unique('kategori', 'nama_kategori')],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ]);

        $kategori = Kategori::create($validated);

        ActivityLogger::log('tambah_kategori', "Menambahkan kategori baru: {$kategori->nama_kategori}.");

        return redirect()->route('admin.kategori.index')
            ->with('success', "Kategori {$kategori->nama_kategori} berhasil ditambahkan.");
    }

    public function edit(Kategori $kategori): View
    {
        return view('admin.kategori.form', [
            'kategori' => $kategori,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:80',
                Rule::unique('kategori', 'nama_kategori')->ignore($kategori->id_kategori, 'id_kategori'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ]);

        $kategori->update($validated);

        ActivityLogger::log('ubah_kategori', "Memperbarui kategori: {$kategori->nama_kategori}.");

        return redirect()->route('admin.kategori.index')
            ->with('success', "Kategori {$kategori->nama_kategori} berhasil diperbarui.");
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->alat()->exists()) {
            return back()->with('error', "Kategori {$kategori->nama_kategori} masih digunakan oleh alat sehingga tidak boleh dihapus.");
        }

        $nama = $kategori->nama_kategori;
        $kategori->delete();

        ActivityLogger::log('hapus_kategori', "Menghapus kategori: {$nama}.");

        return redirect()->route('admin.kategori.index')
            ->with('success', "Kategori {$nama} berhasil dihapus.");
    }
}
