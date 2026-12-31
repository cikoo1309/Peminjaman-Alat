<?php

namespace App\Http\Controllers\Peminjam;

use App\Enums\KondisiAlat;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Services\ActivityLogger;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');

        $peminjamanList = Peminjaman::query()
            ->with(['detail.alat:id_alat,nama_alat,kode_alat', 'petugas:id_user,nama', 'pengembalian'])
            ->where('id_user', $request->user()->id_user)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate((int) config('dwigear.pagination_per_page', 10))
            ->withQueryString();

        return view('peminjam.peminjaman.index', [
            'peminjamanList' => $peminjamanList,
            'statusList' => StatusPeminjaman::cases(),
            'filterStatus' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $cart = (array) $request->session()->get('dwigear_cart', []);
        $cartItems = collect();

        if (! empty($cart)) {
            $alatInCart = Alat::query()
                ->with('kategori:id_kategori,nama_kategori')
                ->whereIn('id_alat', array_keys($cart))
                ->get()
                ->keyBy('id_alat');

            foreach ($cart as $idAlat => $qty) {
                $alat = $alatInCart->get((int) $idAlat);
                if ($alat) {
                    $cartItems->push([
                        'alat' => $alat,
                        'jumlah' => min((int) $qty, max(1, $alat->stok)),
                    ]);
                }
            }
        }

        $alatTersedia = Alat::query()
            ->with('kategori:id_kategori,nama_kategori')
            ->where('stok', '>', 0)
            ->where('kondisi', '!=', KondisiAlat::RusakBerat)
            ->orderBy('nama_alat')
            ->get();

        return view('peminjam.peminjaman.create', [
            'cartItems' => $cartItems,
            'alatTersedia' => $alatTersedia,
        ]);
    }

    public function store(Request $request, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'tgl_pinjam' => ['required', 'date'],
            'tgl_rencana_kembali' => ['required', 'date', 'after_or_equal:tgl_pinjam'],
            'keperluan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_alat' => ['required', 'exists:alat,id_alat'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Pilih minimal satu alat IT untuk diajukan.',
            'tgl_rencana_kembali.after_or_equal' => 'Tanggal rencana kembali tidak boleh lebih awal dari tanggal pinjam.',
        ]);

        $peminjaman = $service->ajukan(
            $request->user(),
            $validated['items'],
            $validated['tgl_pinjam'],
            $validated['tgl_rencana_kembali'],
            $validated['keperluan'] ?? null
        );

        $request->session()->forget('dwigear_cart');

        return redirect()->route('peminjam.peminjaman.show', $peminjaman)
            ->with('success', "Pengajuan {$peminjaman->kode_transaksi} berhasil dikirim! Silakan tunggu petugas menyetujui dan memberikan 6 kode unik peminjaman.");
    }

    public function show(Request $request, Peminjaman $peminjaman): View
    {
        if ((int) $peminjaman->id_user !== (int) $request->user()->id_user) {
            abort(403, 'Anda tidak berhak melihat transaksi peminjaman milik pengguna lain.');
        }

        $peminjaman->load(['detail.alat.kategori', 'petugas:id_user,nama', 'pengembalian.petugas:id_user,nama']);

        return view('peminjam.peminjaman.show', compact('peminjaman'));
    }

    public function destroy(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        if ((int) $peminjaman->id_user !== (int) $request->user()->id_user) {
            abort(403, 'Anda tidak berhak membatalkan peminjaman ini.');
        }

        if ($peminjaman->status !== StatusPeminjaman::Diajukan) {
            return back()->with('error', 'Hanya pengajuan berstatus diajukan yang dapat dibatalkan.');
        }

        $kode = $peminjaman->kode_transaksi;
        $peminjaman->detail()->delete();
        $peminjaman->delete();

        ActivityLogger::log('batal_pengajuan', "Peminjam {$request->user()->nama} membatalkan pengajuan {$kode}.");

        return redirect()->route('peminjam.peminjaman.index')
            ->with('success', "Pengajuan {$kode} berhasil dibatalkan.");
    }

    public function redeemPinjam(Request $request, Peminjaman $peminjaman, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'kode_pinjam' => ['required', 'string', 'size:6'],
        ], [
            'kode_pinjam.required' => 'Masukkan 6 karakter kode unik peminjaman.',
            'kode_pinjam.size' => 'Kode unik peminjaman harus terdiri dari tepat 6 karakter.',
        ]);

        $service->redeemKodePinjam($peminjaman, $request->user(), $validated['kode_pinjam']);

        return redirect()->route('peminjam.peminjaman.show', $peminjaman)
            ->with('success', 'Kode unik valid! Serah terima alat berhasil dikonfirmasi, status kini Sedang Dipinjam.');
    }

    public function ajukanKembali(Request $request, Peminjaman $peminjaman, PeminjamanService $service): RedirectResponse
    {
        $service->ajukanPengembalian($peminjaman, $request->user());

        return redirect()->route('peminjam.peminjaman.show', $peminjaman)
            ->with('success', 'Permintaan pengembalian dikirim. Serahkan alat ke petugas untuk mendapatkan 6 kode unik pengembalian.');
    }

    public function redeemKembali(Request $request, Peminjaman $peminjaman, PeminjamanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'kode_kembali' => ['required', 'string', 'size:6'],
        ], [
            'kode_kembali.required' => 'Masukkan 6 karakter kode unik pengembalian.',
            'kode_kembali.size' => 'Kode unik pengembalian harus terdiri dari tepat 6 karakter.',
        ]);

        $pengembalian = $service->redeemKodeKembali($peminjaman, $request->user(), $validated['kode_kembali']);

        $pesan = 'Pengembalian selesai! Stok alat telah dipulihkan.';
        if ($pengembalian->hari_terlambat > 0) {
            $pesan .= ' Keterlambatan '.$pengembalian->hari_terlambat.' hari, denda Rp '.number_format((float) $pengembalian->denda, 0, ',', '.').'.';
        }

        return redirect()->route('peminjam.peminjaman.show', $peminjaman)
            ->with('success', $pesan);
    }
}
