<?php

namespace App\Models;

use App\Enums\KondisiAlat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id_peminjaman',
    'id_petugas',
    'tgl_kembali',
    'kondisi_kembali',
    'hari_terlambat',
    'denda',
    'catatan',
])]
class Pengembalian extends Model
{
    use HasFactory;

    protected $table = 'pengembalian';

    protected $primaryKey = 'id_pengembalian';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_kembali' => 'date',
            'kondisi_kembali' => KondisiAlat::class,
            'hari_terlambat' => 'integer',
            'denda' => 'decimal:2',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas', 'id_user');
    }
}
