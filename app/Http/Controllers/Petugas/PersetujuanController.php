<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'diajukan');
        $search = trim((string) $request->query('q', ''));

        $allowedTabs = ['diajukan', 'disetujui', 'ditolak', 'semua'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'diajukan';
        }

        $peminjaman = Peminjaman::query()
            ->with(['peminjam:id_user,nama,kelas_unit,kontak', 'petugas:id_user,nama', 'detail.alat.kategori'])
            ->when($tab !== 'semua', fn ($q) => $q->where('status', $tab))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('kode_pinjam', 'like', "%{$search}%")
                        ->orWhereHas('peminjam', fn ($u) => $u->where('nama', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE status WHEN 'diajukan' THEN 1 WHEN 'disetujui' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate((int) config('dwigear.pagination_per_page', 10))
            ->withQueryString();

        $counts = [
            'diajukan' => Peminjaman::query()->where('status', StatusPeminjaman::Diajukan)->count(),
            'disetujui' => Peminjaman::query()->where('status', StatusPeminjaman::Disetujui)->count(),
            'ditolak' => Peminjaman::query()->where('status', StatusPeminjaman::Ditolak)->count(),
        ];

        return view('petugas.persetujuan.index', compact('peminjaman', 'tab', 'search', 'counts'));
    }

    public function setujui(Request $request, Peminjaman $peminjaman, PeminjamanService $service): RedirectResponse
    {
        $hasil = $service->setujui($peminjaman, $request->user());

        return redirect()->route('petugas.persetujuan.index', ['tab' => 'disetujui'])
            ->with('success', "Pengajuan {$hasil->kode_transaksi} disetujui! Kode unik peminjaman: {$hasil->kode_pinjam}. Berikan 6 kode tersebut kepada peminjam.");
    }

    public function tolak(Request $request, Peminjaman $peminjaman, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_tolak' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_tolak.required' => 'Alasan penolakan wajib diisi agar peminjam mengetahui sebabnya.',
        ]);

        $service->tolak($peminjaman, $request->user(), $validated['alasan_tolak']);

        return redirect()->route('petugas.persetujuan.index', ['tab' => 'ditolak'])
            ->with('success', "Pengajuan {$peminjaman->kode_transaksi} telah ditolak.");
    }
}
