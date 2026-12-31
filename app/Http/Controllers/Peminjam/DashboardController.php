<?php

namespace App\Http\Controllers\Peminjam;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $baseQuery = Peminjaman::query()->where('id_user', $user->id_user);

        $stats = [
            'diajukan' => (clone $baseQuery)->where('status', StatusPeminjaman::Diajukan)->count(),
            'perlu_redeem_pinjam' => (clone $baseQuery)->where('status', StatusPeminjaman::Disetujui)->count(),
            'sedang_dipinjam' => (clone $baseQuery)->whereIn('status', [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali])->count(),
            'terlambat' => (clone $baseQuery)
                ->whereIn('status', [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali])
                ->whereDate('tgl_rencana_kembali', '<', today()->toDateString())
                ->count(),
            'selesai' => (clone $baseQuery)->where('status', StatusPeminjaman::Dikembalikan)->count(),
        ];

        $peminjamanAktif = (clone $baseQuery)
            ->with(['detail.alat:id_alat,nama_alat,kode_alat', 'pengembalian'])
            ->whereIn('status', [
                StatusPeminjaman::Diajukan,
                StatusPeminjaman::Disetujui,
                StatusPeminjaman::Dipinjam,
                StatusPeminjaman::MenungguKembali,
            ])
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        $keranjangCount = count((array) $request->session()->get('dwigear_cart', []));

        return view('peminjam.dashboard', compact('stats', 'peminjamanAktif', 'keranjangCount'));
    }
}
