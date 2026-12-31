<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $dari = (string) $request->query('dari', now()->startOfMonth()->toDateString());
        $sampai = (string) $request->query('sampai', now()->endOfMonth()->toDateString());
        $status = (string) $request->query('status', '');
        $idKategori = (string) $request->query('kategori', '');

        $query = Peminjaman::query()
            ->with([
                'peminjam:id_user,nama,kelas_unit',
                'petugas:id_user,nama',
                'detail.alat.kategori',
                'pengembalian',
            ])
            ->whereDate('tgl_pinjam', '>=', $dari)
            ->whereDate('tgl_pinjam', '<=', $sampai)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($idKategori !== '', function ($q) use ($idKategori) {
                $q->whereHas('detail.alat', fn ($a) => $a->where('id_kategori', (int) $idKategori));
            })
            ->orderByDesc('tgl_pinjam')
            ->orderByDesc('id_peminjaman');

        $transaksi = $query->get();

        $ringkasan = [
            'total_transaksi' => $transaksi->count(),
            'total_unit' => $transaksi->sum(fn (Peminjaman $p) => $p->totalUnit()),
            'total_dikembalikan' => $transaksi->where('status', StatusPeminjaman::Dikembalikan)->count(),
            'total_denda' => (float) $transaksi->sum(fn (Peminjaman $p) => (float) ($p->pengembalian?->denda ?? 0)),
        ];

        // Rekap per status pada periode terpilih (GROUP BY)
        $rekapStatus = DB::table('peminjaman')
            ->select('status', DB::raw('COUNT(*) as jumlah'))
            ->whereDate('tgl_pinjam', '>=', $dari)
            ->whereDate('tgl_pinjam', '<=', $sampai)
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return view('petugas.laporan.index', [
            'transaksi' => $transaksi,
            'ringkasan' => $ringkasan,
            'rekapStatus' => $rekapStatus,
            'kategoriList' => Kategori::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']),
            'statusList' => StatusPeminjaman::cases(),
            'filters' => compact('dari', 'sampai', 'status', 'idKategori'),
        ]);
    }
}
