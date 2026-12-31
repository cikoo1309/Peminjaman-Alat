<?php

namespace App\Enums;

enum StatusPeminjaman: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Dipinjam = 'dipinjam';
    case MenungguKembali = 'menunggu_kembali';
    case Dikembalikan = 'dikembalikan';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Disetujui (Menunggu Redeem)',
            self::Dipinjam => 'Sedang Dipinjam',
            self::MenungguKembali => 'Menunggu Kode Kembali',
            self::Dikembalikan => 'Dikembalikan',
            self::Ditolak => 'Ditolak',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Menunggu Redeem',
            self::Dipinjam => 'Dipinjam',
            self::MenungguKembali => 'Verifikasi Kembali',
            self::Dikembalikan => 'Dikembalikan',
            self::Ditolak => 'Ditolak',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Diajukan => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Disetujui => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Dipinjam => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::MenungguKembali => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::Dikembalikan => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Ditolak => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
