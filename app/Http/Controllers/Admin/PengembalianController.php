<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KondisiAlat;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Services\ActivityLogger;
use App\Services\PeminjamanService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PengembalianController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $pengembalian = Pengembalian::query()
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
            ->paginate((int) config('dwigear.pagination_per_page', 10))
            ->withQueryString();

        return view('admin.pengembalian.index', compact('pengembalian', 'search'));
    }

    public function create(): View
    {
        $aktif = Peminjaman::query()
            ->with(['peminjam:id_user,nama,kelas_unit', 'detail.alat:id_alat,nama_alat'])
            ->whereIn('status', [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali])
            ->whereDoesntHave('pengembalian')
            ->orderBy('tgl_rencana_kembali')
            ->get();

        return view('admin.pengembalian.form', [
            'pengembalian' => new Pengembalian([
                'tgl_kembali' => now()->toDateString(),
                'kondisi_kembali' => KondisiAlat::Baik,
            ]),
            'peminjamanAktif' => $aktif,
            'kondisiList' => KondisiAlat::cases(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'id_peminjaman' => ['required', 'exists:peminjaman,id_peminjaman', Rule::unique('pengembalian', 'id_peminjaman')],
            'tgl_kembali' => ['required', 'date'],
            'kondisi_kembali' => ['required', Rule::enum(KondisiAlat::class)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $peminjaman = Peminjaman::findOrFail($validated['id_peminjaman']);
        $service->prosesPengembalianAtomik(
            $peminjaman,
            $request->user(),
            Carbon::parse($validated['tgl_kembali']),
            $validated['kondisi_kembali'],
            $validated['catatan'] ?? null,
            $request->user()
        );

        return redirect()->route('admin.pengembalian.index')
            ->with('success', "Pengembalian untuk {$peminjaman->kode_transaksi} berhasil dicatat dan stok dipulihkan.");
    }

    public function edit(Pengembalian $pengembalian): View
    {
        $pengembalian->load(['peminjaman.peminjam', 'peminjaman.detail.alat']);

        return view('admin.pengembalian.form', [
            'pengembalian' => $pengembalian,
            'peminjamanAktif' => collect([$pengembalian->peminjaman]),
            'kondisiList' => KondisiAlat::cases(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Pengembalian $pengembalian, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'tgl_kembali' => ['required', 'date'],
            'kondisi_kembali' => ['required', Rule::enum(KondisiAlat::class)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $peminjaman = $pengembalian->peminjaman;
        $hasil = $service->hitungDenda($peminjaman->tgl_rencana_kembali, Carbon::parse($validated['tgl_kembali']));

        $pengembalian->update([
            'tgl_kembali' => $validated['tgl_kembali'],
            'kondisi_kembali' => $validated['kondisi_kembali'],
            'hari_terlambat' => $hasil['hari_terlambat'],
            'denda' => $hasil['denda'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

        ActivityLogger::log('ubah_pengembalian', "Admin memperbarui catatan pengembalian {$peminjaman->kode_transaksi} (denda: Rp ".number_format($hasil['denda'], 0, ',', '.').').');

        return redirect()->route('admin.pengembalian.index')
            ->with('success', 'Catatan pengembalian berhasil diperbarui.');
    }

    public function destroy(Pengembalian $pengembalian): RedirectResponse
    {
        $kode = $pengembalian->peminjaman->kode_transaksi;

        DB::transaction(function () use ($pengembalian) {
            /** @var Peminjaman $peminjaman */
            $peminjaman = Peminjaman::query()
                ->where('id_peminjaman', $pengembalian->id_peminjaman)
                ->lockForUpdate()
                ->firstOrFail();

            // Saat catatan pengembalian dihapus, status kembali ke dipinjam sehingga stok dikurangi lagi agar konsisten
            foreach ($peminjaman->detail as $detail) {
                /** @var Alat $alat */
                $alat = Alat::query()
                    ->where('id_alat', $detail->id_alat)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($alat->stok < $detail->jumlah) {
                    throw ValidationException::withMessages([
                        'pengembalian' => "Tidak dapat membatalkan pengembalian karena stok {$alat->nama_alat} saat ini ({$alat->stok}) lebih kecil dari jumlah pinjam ({$detail->jumlah}).",
                    ]);
                }

                $alat->decrement('stok', $detail->jumlah);
            }

            $pengembalian->delete();

            $peminjaman->update([
                'status' => StatusPeminjaman::Dipinjam,
                'stok_dikurangi' => true,
                'redeemed_kembali_at' => null,
            ]);
        });

        ActivityLogger::log('hapus_pengembalian', "Admin menghapus catatan pengembalian {$kode} dan mengembalikan status ke dipinjam.");

        return redirect()->route('admin.pengembalian.index')
            ->with('success', "Catatan pengembalian {$kode} berhasil dihapus.");
    }
}
