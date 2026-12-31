<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today()->toDateString();

        $stats = [
            'menunggu_persetujuan' => Peminjaman::query()->where('status', StatusPeminjaman::Diajukan)->count(),
            'menunggu_redeem_pinjam' => Peminjaman::query()->where('status', StatusPeminjaman::Disetujui)->count(),
            'sedang_dipinjam' => Peminjaman::query()->whereIn('status', [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali])->count(),
            'terlambat' => Peminjaman::query()
                ->whereIn('status', [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali])
                ->whereDate('tgl_rencana_kembali', '<', $today)
                ->count(),
            'menunggu_kode_kembali' => Peminjaman::query()
                ->where('status', StatusPeminjaman::MenungguKembali)
                ->whereNull('kode_kembali')
                ->count(),
            'total_denda_bulan_ini' => (float) Pengembalian::query()
                ->whereMonth('tgl_kembali', now()->month)
                ->whereYear('tgl_kembali', now()->year)
                ->sum('denda'),
        ];

        $antrianPengajuan = Peminjaman::query()
            ->with(['peminjam:id_user,nama,kelas_unit', 'detail.alat:id_alat,nama_alat,kode_alat,stok'])
            ->where('status', StatusPeminjaman::Diajukan)
            ->orderBy('created_at')
            ->limit(5)
            ->get();

        $kodeAktif = Peminjaman::query()
            ->with(['peminjam:id_user,nama,kelas_unit', 'detail.alat:id_alat,nama_alat'])
            ->where('status', StatusPeminjaman::Disetujui)
            ->orderByDesc('disetujui_at')
            ->limit(5)
            ->get();

        return view('petugas.dashboard', compact('stats', 'antrianPengajuan', 'kodeAktif'));
    }
}
