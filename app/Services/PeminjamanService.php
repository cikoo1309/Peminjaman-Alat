<?php

namespace App\Services;

use App\Enums\KondisiAlat;
use App\Enums\StatusPeminjaman;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanService
{
    /**
     * Menghitung hari terlambat dan nominal denda sesuai tarif pada konfigurasi DwiGear.
     *
     * @return array{hari_terlambat: int, denda: float}
     */
    public function hitungDenda(Carbon $tglRencana, Carbon $tglKembali): array
    {
        $rencana = $tglRencana->copy()->startOfDay();
        $kembali = $tglKembali->copy()->startOfDay();

        $hariTerlambat = $kembali->gt($rencana) ? (int) $rencana->diffInDays($kembali) : 0;
        $denda = (float) ($hariTerlambat * (int) config('dwigear.denda_per_hari', 2000));

        return [
            'hari_terlambat' => $hariTerlambat,
            'denda' => $denda,
        ];
    }

    /**
     * Mengajukan peminjaman baru (1 pengajuan dapat berisi banyak alat berbeda).
     *
     * @param  array<int, array{id_alat: int, jumlah: int}>  $items
     */
    public function ajukan(
        User $peminjam,
        array $items,
        string $tglPinjam,
        string $tglRencanaKembali,
        ?string $keperluan = null,
        ?User $actor = null
    ): Peminjaman {
        $mergedItems = [];
        foreach ($items as $item) {
            $idAlat = (int) $item['id_alat'];
            $jumlah = (int) $item['jumlah'];
            if ($jumlah <= 0) {
                continue;
            }
            $mergedItems[$idAlat] = ($mergedItems[$idAlat] ?? 0) + $jumlah;
        }

        if (empty($mergedItems)) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu alat dengan jumlah lebih dari 0.',
            ]);
        }

        if (Carbon::parse($tglRencanaKembali)->lt(Carbon::parse($tglPinjam))) {
            throw ValidationException::withMessages([
                'tgl_rencana_kembali' => 'Tanggal rencana kembali tidak boleh lebih awal dari tanggal pinjam.',
            ]);
        }

        $peminjaman = DB::transaction(function () use ($peminjam, $mergedItems, $tglPinjam, $tglRencanaKembali, $keperluan) {
            $alatList = Alat::query()
                ->whereIn('id_alat', array_keys($mergedItems))
                ->get()
                ->keyBy('id_alat');

            foreach ($mergedItems as $idAlat => $jumlah) {
                $alat = $alatList->get($idAlat);

                if (! $alat) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu alat yang dipilih tidak ditemukan.',
                    ]);
                }

                if ($alat->stok <= 0) {
                    throw ValidationException::withMessages([
                        'items' => "Alat {$alat->nama_alat} sedang habis (stok 0) dan tidak dapat dipinjam.",
                    ]);
                }

                if ($alat->kondisi === KondisiAlat::RusakBerat) {
                    throw ValidationException::withMessages([
                        'items' => "Alat {$alat->nama_alat} dalam kondisi rusak berat dan tidak dapat dipinjam.",
                    ]);
                }

                if ($jumlah > $alat->stok) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah pinjam {$alat->nama_alat} ({$jumlah}) melebihi stok tersedia ({$alat->stok}).",
                    ]);
                }
            }

            $peminjaman = Peminjaman::create([
                'kode_transaksi' => UniqueCodeGenerator::generateKodeTransaksi(),
                'id_user' => $peminjam->id_user,
                'tgl_pinjam' => $tglPinjam,
                'tgl_rencana_kembali' => $tglRencanaKembali,
                'keperluan' => $keperluan,
                'status' => StatusPeminjaman::Diajukan,
                'stok_dikurangi' => false,
            ]);

            foreach ($mergedItems as $idAlat => $jumlah) {
                $peminjaman->detail()->create([
                    'id_alat' => $idAlat,
                    'jumlah' => $jumlah,
                ]);
            }

            return $peminjaman->load(['detail.alat.kategori', 'peminjam']);
        });

        $actorUser = $actor ?? $peminjam;
        ActivityLogger::log(
            'pengajuan_peminjaman',
            "Pengajuan {$peminjaman->kode_transaksi} dibuat oleh {$peminjam->nama} ({$peminjaman->detail->count()} jenis alat, {$peminjaman->totalUnit()} unit).",
            $actorUser
        );

        return $peminjaman;
    }

    /**
     * Petugas menyetujui pengajuan: cek stok, kurangi stok, terbitkan 6 kode unik peminjaman.
     * Pada MySQL/MariaDB menggunakan Stored Procedure `sp_setujui_peminjaman` dalam transaksi atomik.
     */
    public function setujui(Peminjaman $peminjaman, User $petugas): Peminjaman
    {
        $kodePinjam = UniqueCodeGenerator::generateForColumn('kode_pinjam');

        if ($this->isMysqlFamily()) {
            try {
                DB::statement('CALL sp_setujui_peminjaman(?, ?, ?)', [
                    $peminjaman->id_peminjaman,
                    $petugas->id_user,
                    $kodePinjam,
                ]);
            } catch (QueryException $e) {
                throw ValidationException::withMessages([
                    'persetujuan' => $this->extractSqlMessage($e, 'Gagal menyetujui peminjaman. Periksa stok alat.'),
                ]);
            }

            $fresh = $peminjaman->fresh(['detail.alat', 'peminjam', 'petugas']);
            ActivityLogger::log(
                'setujui_peminjaman',
                "Petugas {$petugas->nama} menyetujui {$fresh->kode_transaksi} dan menerbitkan kode unik peminjaman.",
                $petugas
            );

            return $fresh;
        }

        $updated = DB::transaction(function () use ($peminjaman, $petugas, $kodePinjam) {
            /** @var Peminjaman $locked */
            $locked = Peminjaman::query()
                ->where('id_peminjaman', $peminjaman->id_peminjaman)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== StatusPeminjaman::Diajukan) {
                throw ValidationException::withMessages([
                    'persetujuan' => 'Hanya pengajuan berstatus diajukan yang dapat disetujui.',
                ]);
            }

            $details = $locked->detail()->orderBy('id_alat')->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'persetujuan' => 'Peminjaman tidak memiliki rincian alat.',
                ]);
            }

            foreach ($details as $detail) {
                /** @var Alat $alat */
                $alat = Alat::query()
                    ->where('id_alat', $detail->id_alat)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($alat->stok < $detail->jumlah) {
                    throw ValidationException::withMessages([
                        'persetujuan' => "Stok tidak mencukupi untuk {$alat->nama_alat} (tersedia: {$alat->stok}, diminta: {$detail->jumlah}).",
                    ]);
                }

                $alat->decrement('stok', $detail->jumlah);
            }

            $locked->update([
                'status' => StatusPeminjaman::Disetujui,
                'id_petugas' => $petugas->id_user,
                'kode_pinjam' => $kodePinjam,
                'disetujui_at' => now(),
                'stok_dikurangi' => true,
                'alasan_tolak' => null,
            ]);

            return $locked->fresh(['detail.alat', 'peminjam', 'petugas']);
        });

        ActivityLogger::log(
            'setujui_peminjaman',
            "Petugas {$petugas->nama} menyetujui {$updated->kode_transaksi} dan menerbitkan kode unik peminjaman.",
            $petugas
        );

        return $updated;
    }

    /**
     * Petugas menolak pengajuan peminjaman beserta alasan penolakan.
     */
    public function tolak(Peminjaman $peminjaman, User $petugas, string $alasan): Peminjaman
    {
        if ($peminjaman->status !== StatusPeminjaman::Diajukan) {
            throw ValidationException::withMessages([
                'persetujuan' => 'Hanya pengajuan berstatus diajukan yang dapat ditolak.',
            ]);
        }

        $peminjaman->update([
            'status' => StatusPeminjaman::Ditolak,
            'id_petugas' => $petugas->id_user,
            'alasan_tolak' => trim($alasan),
        ]);

        ActivityLogger::log(
            'tolak_peminjaman',
            "Petugas {$petugas->nama} menolak {$peminjaman->kode_transaksi}. Alasan: {$alasan}",
            $petugas
        );

        return $peminjaman->fresh(['detail.alat', 'peminjam', 'petugas']);
    }

    /**
     * Peminjam memasukkan 6 kode unik dari petugas untuk mengonfirmasi pengambilan alat.
     */
    public function redeemKodePinjam(Peminjaman $peminjaman, User $peminjam, string $kode): Peminjaman
    {
        if ((int) $peminjaman->id_user !== (int) $peminjam->id_user) {
            abort(403, 'Anda tidak berhak mengakses peminjaman ini.');
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', $kode) ?? '');

        if ($peminjaman->status !== StatusPeminjaman::Disetujui || ! $peminjaman->kode_pinjam) {
            throw ValidationException::withMessages([
                'kode_pinjam' => 'Peminjaman belum disetujui petugas atau kode sudah pernah digunakan.',
            ]);
        }

        if (strlen($normalized) !== (int) config('dwigear.kode_unik_length', 6) || ! hash_equals($peminjaman->kode_pinjam, $normalized)) {
            throw ValidationException::withMessages([
                'kode_pinjam' => 'Kode unik peminjaman tidak cocok. Periksa kembali 6 karakter dari petugas.',
            ]);
        }

        $peminjaman->update([
            'status' => StatusPeminjaman::Dipinjam,
            'redeemed_pinjam_at' => now(),
        ]);

        ActivityLogger::log(
            'redeem_kode_pinjam',
            "Peminjam {$peminjam->nama} berhasil menukarkan kode unik peminjaman untuk {$peminjaman->kode_transaksi}.",
            $peminjam
        );

        return $peminjaman->fresh(['detail.alat', 'peminjam', 'petugas']);
    }

    /**
     * Peminjam meminta pengembalian alat sehingga petugas dapat memverifikasi fisik & menerbitkan 6 kode kembali.
     */
    public function ajukanPengembalian(Peminjaman $peminjaman, User $peminjam): Peminjaman
    {
        if ((int) $peminjaman->id_user !== (int) $peminjam->id_user) {
            abort(403, 'Anda tidak berhak mengakses peminjaman ini.');
        }

        if ($peminjaman->status !== StatusPeminjaman::Dipinjam) {
            throw ValidationException::withMessages([
                'pengembalian' => 'Hanya alat yang sedang dipinjam yang dapat diajukan pengembaliannya.',
            ]);
        }

        $peminjaman->update([
            'status' => StatusPeminjaman::MenungguKembali,
            'kembali_diminta_at' => now(),
        ]);

        ActivityLogger::log(
            'ajukan_pengembalian',
            "Peminjam {$peminjam->nama} mengajukan pengembalian untuk {$peminjaman->kode_transaksi}.",
            $peminjam
        );

        return $peminjaman->fresh();
    }

    /**
     * Petugas memverifikasi fisik alat yang dikembalikan dan menerbitkan 6 kode unik pengembalian.
     */
    public function terbitkanKodeKembali(
        Peminjaman $peminjaman,
        User $petugas,
        string $kondisiKembali,
        ?string $catatan = null
    ): Peminjaman {
        if (! in_array($peminjaman->status, [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali], true)) {
            throw ValidationException::withMessages([
                'pengembalian' => 'Kode pengembalian hanya dapat diterbitkan untuk peminjaman aktif.',
            ]);
        }

        $kodeKembali = $peminjaman->kode_kembali ?: UniqueCodeGenerator::generateForColumn('kode_kembali');

        $peminjaman->update([
            'status' => StatusPeminjaman::MenungguKembali,
            'id_petugas' => $petugas->id_user,
            'kode_kembali' => $kodeKembali,
            'kembali_diminta_at' => $peminjaman->kembali_diminta_at ?? now(),
            'kondisi_kembali_petugas' => $kondisiKembali,
            'catatan_kembali_petugas' => $catatan,
            'kembali_kode_at' => now(),
        ]);

        ActivityLogger::log(
            'terbit_kode_kembali',
            "Petugas {$petugas->nama} menerbitkan 6 kode unik pengembalian untuk {$peminjaman->kode_transaksi} (kondisi: {$kondisiKembali}).",
            $petugas
        );

        return $peminjaman->fresh(['detail.alat', 'peminjam', 'petugas']);
    }

    /**
     * Peminjam memasukkan 6 kode unik pengembalian untuk menyelesaikan pengembalian, menghitung denda, dan memulihkan stok.
     * Pada MySQL/MariaDB menggunakan Stored Procedure `sp_proses_pengembalian` & Function `fn_hitung_denda`.
     */
    public function redeemKodeKembali(Peminjaman $peminjaman, User $peminjam, string $kode, ?string $tglKembali = null): Pengembalian
    {
        if ((int) $peminjaman->id_user !== (int) $peminjam->id_user) {
            abort(403, 'Anda tidak berhak mengembalikan peminjaman milik pengguna lain.');
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', $kode) ?? '');

        if ($peminjaman->status !== StatusPeminjaman::MenungguKembali || ! $peminjaman->kode_kembali) {
            throw ValidationException::withMessages([
                'kode_kembali' => 'Kode pengembalian belum diterbitkan petugas.',
            ]);
        }

        if (strlen($normalized) !== (int) config('dwigear.kode_unik_length', 6) || ! hash_equals($peminjaman->kode_kembali, $normalized)) {
            throw ValidationException::withMessages([
                'kode_kembali' => 'Kode unik pengembalian tidak cocok. Periksa kembali 6 karakter dari petugas.',
            ]);
        }

        $tanggalAktual = $tglKembali ? Carbon::parse($tglKembali) : Carbon::today();
        $kondisi = $peminjaman->kondisi_kembali_petugas?->value ?? KondisiAlat::Baik->value;
        $catatan = $peminjaman->catatan_kembali_petugas;

        return $this->prosesPengembalianAtomik(
            $peminjaman,
            $peminjaman->id_petugas ? User::find($peminjaman->id_petugas) : null,
            $tanggalAktual,
            $kondisi,
            $catatan,
            $peminjam
        );
    }

    /**
     * Menjalankan transaksi pengembalian (dipakai oleh redeem kode peminjam dan koreksi admin).
     */
    public function prosesPengembalianAtomik(
        Peminjaman $peminjaman,
        ?User $petugas,
        Carbon $tglKembali,
        string $kondisi,
        ?string $catatan,
        ?User $actor = null
    ): Pengembalian {
        if ($this->isMysqlFamily()) {
            try {
                DB::statement('CALL sp_proses_pengembalian(?, ?, ?, ?, ?)', [
                    $peminjaman->id_peminjaman,
                    $petugas?->id_user,
                    $tglKembali->toDateString(),
                    $kondisi,
                    $catatan,
                ]);
            } catch (QueryException $e) {
                throw ValidationException::withMessages([
                    'pengembalian' => $this->extractSqlMessage($e, 'Gagal memproses pengembalian alat.'),
                ]);
            }

            $pengembalian = Pengembalian::query()
                ->where('id_peminjaman', $peminjaman->id_peminjaman)
                ->firstOrFail();

            ActivityLogger::log(
                'pengembalian_alat',
                "Pengembalian {$peminjaman->kode_transaksi} selesai. Terlambat: {$pengembalian->hari_terlambat} hari, denda: Rp ".number_format((float) $pengembalian->denda, 0, ',', '.').'.',
                $actor ?? $petugas
            );

            return $pengembalian;
        }

        $pengembalian = DB::transaction(function () use ($peminjaman, $petugas, $tglKembali, $kondisi, $catatan) {
            /** @var Peminjaman $locked */
            $locked = Peminjaman::query()
                ->where('id_peminjaman', $peminjaman->id_peminjaman)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali], true)) {
                throw ValidationException::withMessages([
                    'pengembalian' => 'Status peminjaman tidak valid untuk pengembalian.',
                ]);
            }

            $hasilDenda = $this->hitungDenda($locked->tgl_rencana_kembali, $tglKembali);

            $pengembalian = Pengembalian::create([
                'id_peminjaman' => $locked->id_peminjaman,
                'id_petugas' => $petugas?->id_user,
                'tgl_kembali' => $tglKembali->toDateString(),
                'kondisi_kembali' => $kondisi,
                'hari_terlambat' => $hasilDenda['hari_terlambat'],
                'denda' => $hasilDenda['denda'],
                'catatan' => $catatan,
            ]);

            if ($locked->stok_dikurangi) {
                $details = $locked->detail()->orderBy('id_alat')->get();
                foreach ($details as $detail) {
                    Alat::query()
                        ->where('id_alat', $detail->id_alat)
                        ->lockForUpdate()
                        ->increment('stok', $detail->jumlah);
                }
            }

            $locked->update([
                'status' => StatusPeminjaman::Dikembalikan,
                'redeemed_kembali_at' => now(),
                'stok_dikurangi' => false,
            ]);

            return $pengembalian;
        });

        ActivityLogger::log(
            'pengembalian_alat',
            "Pengembalian {$peminjaman->kode_transaksi} selesai. Terlambat: {$pengembalian->hari_terlambat} hari, denda: Rp ".number_format((float) $pengembalian->denda, 0, ',', '.').'.',
            $actor ?? $petugas
        );

        return $pengembalian;
    }

    /**
     * Apakah status peminjaman mengharuskan stok dalam keadaan terpotong.
     */
    public function statusMemotongStok(StatusPeminjaman $status): bool
    {
        return in_array($status, [
            StatusPeminjaman::Disetujui,
            StatusPeminjaman::Dipinjam,
            StatusPeminjaman::MenungguKembali,
        ], true);
    }

    private function isMysqlFamily(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function extractSqlMessage(QueryException $e, string $fallback): string
    {
        $info = $e->errorInfo[2] ?? '';

        return $info !== '' ? $info : $fallback;
    }
}
