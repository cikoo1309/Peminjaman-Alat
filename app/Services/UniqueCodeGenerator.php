<?php

namespace App\Services;

use App\Models\Peminjaman;

class UniqueCodeGenerator
{
    /**
     * Menghasilkan kode unik 6 karakter alfanumerik kapital tanpa karakter ambigu (0/O, 1/I).
     */
    public static function generateForColumn(string $column): string
    {
        $length = (int) config('dwigear.kode_unik_length', 6);
        $alphabet = (string) config('dwigear.kode_unik_alphabet', 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789');
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, $maxIndex)];
            }

            $exists = Peminjaman::query()
                ->where($column, $code)
                ->exists();

            if (! $exists) {
                return $code;
            }
        }

        throw new \RuntimeException('Gagal menghasilkan kode unik 6 karakter. Silakan coba lagi.');
    }

    public static function generateKodeTransaksi(): string
    {
        $prefix = 'DG-'.now()->format('Ymd').'-';

        $latest = Peminjaman::query()
            ->where('kode_transaksi', 'like', $prefix.'%')
            ->orderByDesc('id_peminjaman')
            ->value('kode_transaksi');

        $nextNumber = 1;
        if ($latest) {
            $lastPart = (int) substr($latest, strlen($prefix));
            $nextNumber = $lastPart + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
