<?php

namespace App\Models;

use App\Enums\KondisiAlat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['id_kategori', 'kode_alat', 'nama_alat', 'spesifikasi', 'kondisi', 'stok', 'foto'])]
class Alat extends Model
{
    use HasFactory;

    protected $table = 'alat';

    protected $primaryKey = 'id_alat';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kondisi' => KondisiAlat::class,
            'stok' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function detailPeminjaman(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class, 'id_alat', 'id_alat');
    }

    public function fotoUrl(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        return Storage::disk('public')->url($this->foto);
    }

    public function tersedia(): bool
    {
        return $this->stok > 0 && $this->kondisi !== KondisiAlat::RusakBerat;
    }
}
