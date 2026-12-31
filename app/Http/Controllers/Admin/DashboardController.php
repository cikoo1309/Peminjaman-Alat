<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_user' => User::query()->count(),
            'total_alat' => Alat::query()->count(),
            'total_stok' => (int) Alat::query()->sum('stok'),
            'total_kategori' => Kategori::query()->count(),
            'total_peminjaman' => Peminjaman::query()->count(),
            'total_denda' => (float) Pengembalian::query()->sum('denda'),
        ];

        // Rekap jumlah jenis & total stok per kategori (GROUP BY)
        $rekapKategori = DB::table('kategori as k')
            ->leftJoin('alat as a', 'a.id_kategori', '=', 'k.id_kategori')
            ->select(
                'k.id_kategori',
                'k.nama_kategori',
                DB::raw('COUNT(a.id_alat) as jumlah_jenis'),
                DB::raw('COALESCE(SUM(a.stok), 0) as total_stok')
            )
            ->groupBy('k.id_kategori', 'k.nama_kategori')
            ->orderBy('k.nama_kategori')
            ->get();

        // Rekap transaksi per status (GROUP BY)
        $rekapStatus = DB::table('peminjaman')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $logTerbaru = LogAktivitas::query()
            ->with('user:id_user,nama,role')
            ->orderByDesc('waktu')
            ->orderByDesc('id_log')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'rekapKategori', 'rekapStatus', 'logTerbaru'));
    }
}
