<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(string $aksi, string $keterangan, ?User $user = null): LogAktivitas
    {
        $actorId = $user?->id_user ?? Auth::id();

        return LogAktivitas::create([
            'id_user' => $actorId,
            'aksi' => $aksi,
            'keterangan' => $keterangan,
            'waktu' => now(),
        ]);
    }
}
