<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogAktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $aksi = trim((string) $request->query('aksi', ''));

        $logs = LogAktivitas::query()
            ->with('user:id_user,nama,username,role')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('keterangan', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($aksi !== '', fn ($q) => $q->where('aksi', $aksi))
            ->orderByDesc('waktu')
            ->orderByDesc('id_log')
            ->paginate(15)
            ->withQueryString();

        $daftarAksi = LogAktivitas::query()
            ->select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        return view('admin.log-aktivitas.index', [
            'logs' => $logs,
            'daftarAksi' => $daftarAksi,
            'filters' => compact('search', 'aksi'),
        ]);
    }
}
