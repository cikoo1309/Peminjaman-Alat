<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\KondisiAlat;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengembalianController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'aktif');
        $search = trim((string) $request->query('q', ''));
        $filterTerlambat = $request->boolean('terlambat');

        $aktifQuery = Peminjaman::query()
            ->with(['peminjam:id_user,nama,kelas_unit,kontak', 'detail.alat:id_alat,nama_alat,kode_alat'])
            ->whereIn('status', [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali])
            ->when($filterTerlambat, fn ($q) => $q->whereDate('tgl_rencana_kembali', '<', today()->toDateString()))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('kode_kembali', 'like', "%{$search}%")
                        ->orWhereHas('peminjam', fn ($u) => $u->where('nama', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE status WHEN 'menunggu_kembali' THEN 1 ELSE 2 END")
            ->orderBy('tgl_rencana_kembali')
            ->paginate((int) config('dwigear.pagination_per_page', 10), ['*'], 'aktif_page')
            ->withQueryString();

        $riwayat = Pengembalian::query()
            ->with([
                'peminjaman.peminjam:id_user,nama,kelas_unit',
                'peminjaman.detail.alat:id_alat,nama_alat,kode_alat',
                'petugas:id_user,nama',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('peminjaman', function ($p) use ($search) {
                    $p->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhereHas('peminjam', fn ($u) => $u->where('nama', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tgl_kembali')
            ->orderByDesc('id_pengembalian')
            ->paginate((int) config('dwigear.pagination_per_page', 10), ['*'], 'riwayat_page')
            ->withQueryString();

        $jumlahTerlambat = Peminjaman::query()
            ->whereIn('status', [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali])
            ->whereDate('tgl_rencana_kembali', '<', today()->toDateString())
            ->count();

        $jumlahMenungguKode = Peminjaman::query()
            ->where('status', StatusPeminjaman::MenungguKembali)
            ->whereNull('kode_kembali')
            ->count();

        return view('petugas.pengembalian.index', [
            'aktifList' => $aktifQuery,
            'riwayatList' => $riwayat,
            'kondisiList' => KondisiAlat::cases(),
            'tab' => in_array($tab, ['aktif', 'riwayat'], true) ? $tab : 'aktif',
            'search' => $search,
            'filterTerlambat' => $filterTerlambat,
            'jumlahTerlambat' => $jumlahTerlambat,
            'jumlahMenungguKode' => $jumlahMenungguKode,
        ]);
    }

    public function terbitkanKode(Request $request, Peminjaman $peminjaman, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'kondisi_kembali' => ['required', Rule::enum(KondisiAlat::class)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $hasil = $service->terbitkanKodeKembali(
            $peminjaman,
            $request->user(),
            $validated['kondisi_kembali'],
            $validated['catatan'] ?? null
        );

        return redirect()->route('petugas.pengembalian.index', ['tab' => 'aktif'])
            ->with('success', "Kode unik pengembalian untuk {$hasil->kode_transaksi}: {$hasil->kode_kembali}. Berikan 6 kode tersebut kepada peminjam untuk menyelesaikan pengembalian.");
    }
}
