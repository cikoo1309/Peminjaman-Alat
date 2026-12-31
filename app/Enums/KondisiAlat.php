<?php

namespace App\Enums;

enum KondisiAlat: string
{
    case Baik = 'baik';
    case RusakRingan = 'rusak_ringan';
    case RusakBerat = 'rusak_berat';

    public function label(): string
    {
        return match ($this) {
            self::Baik => 'Baik',
            self::RusakRingan => 'Rusak Ringan',
            self::RusakBerat => 'Rusak Berat',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Baik => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::RusakRingan => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::RusakBerat => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
