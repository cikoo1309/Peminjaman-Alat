<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPeminjaman;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\PeminjamanService;
use App\Services\UniqueCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $peminjaman = Peminjaman::query()
            ->with(['peminjam:id_user,nama,kelas_unit', 'petugas:id_user,nama', 'detail.alat:id_alat,nama_alat,kode_alat', 'pengembalian'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('kode_pinjam', 'like', "%{$search}%")
                        ->orWhere('kode_kembali', 'like', "%{$search}%")
                        ->orWhereHas('peminjam', fn ($u) => $u->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate((int) config('dwigear.pagination_per_page', 10))
            ->withQueryString();

        return view('admin.peminjaman.index', [
            'peminjamanList' => $peminjaman,
            'statusList' => StatusPeminjaman::cases(),
            'filters' => compact('search', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.peminjaman.form', [
            'peminjaman' => new Peminjaman([
                'tgl_pinjam' => now()->toDateString(),
                'tgl_rencana_kembali' => now()->addDays(2)->toDateString(),
                'status' => StatusPeminjaman::Diajukan,
            ]),
            'peminjamList' => User::query()->where('role', UserRole::Peminjam)->where('status', 'aktif')->orderBy('nama')->get(['id_user', 'nama', 'kelas_unit']),
            'alatList' => Alat::query()->with('kategori:id_kategori,nama_kategori')->orderBy('nama_alat')->get(),
            'statusList' => StatusPeminjaman::cases(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'id_user' => ['required', 'exists:users,id_user'],
            'tgl_pinjam' => ['required', 'date'],
            'tgl_rencana_kembali' => ['required', 'date', 'after_or_equal:tgl_pinjam'],
            'keperluan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_alat' => ['required', 'exists:alat,id_alat'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $peminjam = User::findOrFail($validated['id_user']);
        $peminjaman = $service->ajukan(
            $peminjam,
            $validated['items'],
            $validated['tgl_pinjam'],
            $validated['tgl_rencana_kembali'],
            $validated['keperluan'] ?? null,
            $request->user()
        );

        return redirect()->route('admin.peminjaman.show', $peminjaman)
            ->with('success', "Transaksi {$peminjaman->kode_transaksi} berhasil ditambahkan.");
    }

    public function show(Peminjaman $peminjaman): View
    {
        $peminjaman->load(['peminjam', 'petugas', 'detail.alat.kategori', 'pengembalian.petugas']);

        return view('admin.peminjaman.show', compact('peminjaman'));
    }

    public function edit(Peminjaman $peminjaman): View
    {
        $peminjaman->load('detail.alat');

        return view('admin.peminjaman.form', [
            'peminjaman' => $peminjaman,
            'peminjamList' => User::query()->where('role', UserRole::Peminjam)->orderBy('nama')->get(['id_user', 'nama', 'kelas_unit']),
            'alatList' => Alat::query()->with('kategori:id_kategori,nama_kategori')->orderBy('nama_alat')->get(),
            'statusList' => StatusPeminjaman::cases(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Peminjaman $peminjaman, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'id_user' => ['required', 'exists:users,id_user'],
            'tgl_pinjam' => ['required', 'date'],
            'tgl_rencana_kembali' => ['required', 'date', 'after_or_equal:tgl_pinjam'],
            'keperluan' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::enum(StatusPeminjaman::class)],
            'alasan_tolak' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_alat' => ['required', 'exists:alat,id_alat'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $newItems = [];
        foreach ($validated['items'] as $row) {
            $idAlat = (int) $row['id_alat'];
            $newItems[$idAlat] = ($newItems[$idAlat] ?? 0) + (int) $row['jumlah'];
        }

        $targetStatus = StatusPeminjaman::from($validated['status']);

        DB::transaction(function () use ($peminjaman, $validated, $newItems, $targetStatus, $service, $request) {
            /** @var Peminjaman $locked */
            $locked = Peminjaman::query()
                ->where('id_peminjaman', $peminjaman->id_peminjaman)
                ->lockForUpdate()
                ->firstOrFail();

            // Jika stok sebelumnya sedang dikurangi, kembalikan dulu agar rekonsiliasi 100% akurat
            if ($locked->stok_dikurangi) {
                foreach ($locked->detail as $oldDetail) {
                    Alat::query()
                        ->where('id_alat', $oldDetail->id_alat)
                        ->lockForUpdate()
                        ->increment('stok', $oldDetail->jumlah);
                }
            }

            $locked->detail()->delete();
            foreach ($newItems as $idAlat => $jumlah) {
                $locked->detail()->create([
                    'id_alat' => $idAlat,
                    'jumlah' => $jumlah,
                ]);
            }

            $shouldDeduct = $service->statusMemotongStok($targetStatus);
            if ($shouldDeduct) {
                foreach ($newItems as $idAlat => $jumlah) {
                    /** @var Alat $alat */
                    $alat = Alat::query()
                        ->where('id_alat', $idAlat)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($alat->stok < $jumlah) {
                        throw ValidationException::withMessages([
                            'items' => "Stok {$alat->nama_alat} tidak mencukupi (tersedia: {$alat->stok}, diminta: {$jumlah}).",
                        ]);
                    }

                    $alat->decrement('stok', $jumlah);
                }
            }

            $updates = [
                'id_user' => (int) $validated['id_user'],
                'tgl_pinjam' => $validated['tgl_pinjam'],
                'tgl_rencana_kembali' => $validated['tgl_rencana_kembali'],
                'keperluan' => $validated['keperluan'] ?? null,
                'status' => $targetStatus,
                'alasan_tolak' => $targetStatus === StatusPeminjaman::Ditolak ? ($validated['alasan_tolak'] ?? null) : null,
                'stok_dikurangi' => $shouldDeduct,
            ];

            if ($shouldDeduct && ! $locked->kode_pinjam) {
                $updates['kode_pinjam'] = UniqueCodeGenerator::generateForColumn('kode_pinjam');
                $updates['disetujui_at'] = now();
                $updates['id_petugas'] = $locked->id_petugas ?? $request->user()->id_user;
            }

            $locked->update($updates);
        });

        ActivityLogger::log('ubah_peminjaman', "Admin mengoreksi data peminjaman {$peminjaman->kode_transaksi} (status: {$targetStatus->value}).");

        return redirect()->route('admin.peminjaman.show', $peminjaman)
            ->with('success', "Data peminjaman {$peminjaman->kode_transaksi} berhasil diperbarui dan stok telah disinkronkan.");
    }

    public function destroy(Peminjaman $peminjaman): RedirectResponse
    {
        if ($peminjaman->pengembalian()->exists()) {
            return back()->with('error', 'Peminjaman yang sudah memiliki catatan pengembalian tidak boleh dihapus. Hapus catatan pengembalian terlebih dahulu bila diperlukan.');
        }

        $kode = $peminjaman->kode_transaksi;

        DB::transaction(function () use ($peminjaman) {
            /** @var Peminjaman $locked */
            $locked = Peminjaman::query()
                ->where('id_peminjaman', $peminjaman->id_peminjaman)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->stok_dikurangi) {
                foreach ($locked->detail as $detail) {
                    Alat::query()
                        ->where('id_alat', $detail->id_alat)
                        ->lockForUpdate()
                        ->increment('stok', $detail->jumlah);
                }
            }

            $locked->detail()->delete();
            $locked->delete();
        });

        ActivityLogger::log('hapus_peminjaman', "Admin menghapus data peminjaman {$kode}.");

        return redirect()->route('admin.peminjaman.index')
            ->with('success', "Data peminjaman {$kode} berhasil dihapus.");
    }
}
