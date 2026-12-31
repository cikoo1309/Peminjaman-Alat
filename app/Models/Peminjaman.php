<?php

namespace App\Models;

use App\Enums\KondisiAlat;
use App\Enums\StatusPeminjaman;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'kode_transaksi',
    'id_user',
    'id_petugas',
    'tgl_pinjam',
    'tgl_rencana_kembali',
    'keperluan',
    'status',
    'alasan_tolak',
    'kode_pinjam',
    'disetujui_at',
    'redeemed_pinjam_at',
    'kode_kembali',
    'kembali_diminta_at',
    'kondisi_kembali_petugas',
    'catatan_kembali_petugas',
    'kembali_kode_at',
    'redeemed_kembali_at',
    'stok_dikurangi',
])]
class Peminjaman extends Model
{
    use HasFactory;

    protected $table = 'peminjaman';

    protected $primaryKey = 'id_peminjaman';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_pinjam' => 'date',
            'tgl_rencana_kembali' => 'date',
            'status' => StatusPeminjaman::class,
            'kondisi_kembali_petugas' => KondisiAlat::class,
            'disetujui_at' => 'datetime',
            'redeemed_pinjam_at' => 'datetime',
            'kembali_diminta_at' => 'datetime',
            'kembali_kode_at' => 'datetime',
            'redeemed_kembali_at' => 'datetime',
            'stok_dikurangi' => 'boolean',
        ];
    }

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas', 'id_user');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function totalUnit(): int
    {
        if ($this->relationLoaded('detail')) {
            return (int) $this->detail->sum('jumlah');
        }

        return (int) $this->detail()->sum('jumlah');
    }

    public function hariTerlambatSaatIni(): int
    {
        if (in_array($this->status, [StatusPeminjaman::Dikembalikan, StatusPeminjaman::Ditolak, StatusPeminjaman::Diajukan], true)) {
            return $this->pengembalian?->hari_terlambat ?? 0;
        }

        $today = Carbon::today();

        if ($today->lte($this->tgl_rencana_kembali)) {
            return 0;
        }

        return (int) $this->tgl_rencana_kembali->diffInDays($today);
    }

    public function estimasiDendaSaatIni(): float
    {
        if ($this->pengembalian) {
            return (float) $this->pengembalian->denda;
        }

        return (float) ($this->hariTerlambatSaatIni() * (int) config('dwigear.denda_per_hari', 2000));
    }

    public function isTerlambat(): bool
    {
        return in_array($this->status, [StatusPeminjaman::Dipinjam, StatusPeminjaman::MenungguKembali], true)
            && $this->hariTerlambatSaatIni() > 0;
    }
}
