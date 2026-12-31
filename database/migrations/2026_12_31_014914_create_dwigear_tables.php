<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->string('nama_kategori', 80)->unique();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('alat', function (Blueprint $table) {
            $table->id('id_alat');
            $table->foreignId('id_kategori')
                ->constrained('kategori', 'id_kategori')
                ->restrictOnDelete();
            $table->string('kode_alat', 30)->unique();
            $table->string('nama_alat', 120)->index();
            $table->text('spesifikasi')->nullable();
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->unsignedInteger('stok')->default(0);
            $table->string('foto')->nullable();
            $table->timestamps();
        });

        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id('id_peminjaman');
            $table->string('kode_transaksi', 30)->unique();
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->foreignId('id_petugas')
                ->nullable()
                ->constrained('users', 'id_user')
                ->nullOnDelete();
            $table->date('tgl_pinjam')->index();
            $table->date('tgl_rencana_kembali')->index();
            $table->text('keperluan')->nullable();
            $table->enum('status', [
                'diajukan',
                'disetujui',
                'dipinjam',
                'menunggu_kembali',
                'dikembalikan',
                'ditolak',
            ])->default('diajukan')->index();
            $table->text('alasan_tolak')->nullable();

            // 6 kode unik persetujuan & serah terima peminjaman
            $table->char('kode_pinjam', 6)->nullable()->unique();
            $table->timestamp('disetujui_at')->nullable();
            $table->timestamp('redeemed_pinjam_at')->nullable();

            // 6 kode unik verifikasi & pengembalian alat
            $table->char('kode_kembali', 6)->nullable()->unique();
            $table->timestamp('kembali_diminta_at')->nullable();
            $table->enum('kondisi_kembali_petugas', ['baik', 'rusak_ringan', 'rusak_berat'])->nullable();
            $table->text('catatan_kembali_petugas')->nullable();
            $table->timestamp('kembali_kode_at')->nullable();
            $table->timestamp('redeemed_kembali_at')->nullable();

            // Penanda konsistensi stok untuk koreksi/hapus oleh Admin
            $table->boolean('stok_dikurangi')->default(false);
            $table->timestamps();
        });

        Schema::create('detail_peminjaman', function (Blueprint $table) {
            $table->id('id_detail');
            $table->foreignId('id_peminjaman')
                ->constrained('peminjaman', 'id_peminjaman')
                ->cascadeOnDelete();
            $table->foreignId('id_alat')
                ->constrained('alat', 'id_alat')
                ->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->timestamps();

            $table->unique(['id_peminjaman', 'id_alat']);
        });

        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id('id_pengembalian');
            $table->foreignId('id_peminjaman')
                ->unique()
                ->constrained('peminjaman', 'id_peminjaman')
                ->restrictOnDelete();
            $table->foreignId('id_petugas')
                ->nullable()
                ->constrained('users', 'id_user')
                ->nullOnDelete();
            $table->date('tgl_kembali')->index();
            $table->enum('kondisi_kembali', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->unsignedInteger('hari_terlambat')->default(0);
            $table->decimal('denda', 12, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id('id_log');
            $table->foreignId('id_user')
                ->nullable()
                ->constrained('users', 'id_user')
                ->nullOnDelete();
            $table->string('aksi', 60)->index();
            $table->text('keterangan');
            $table->timestamp('waktu')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('detail_peminjaman');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('alat');
        Schema::dropIfExists('kategori');
    }
};
