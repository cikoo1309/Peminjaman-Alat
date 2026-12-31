<?php

use App\Enums\KondisiAlat;
use App\Enums\StatusPeminjaman;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\PeminjamanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('login gagal dengan password salah dan tidak membuat sesi', function () {
    $user = User::factory()->peminjam()->create([
        'username' => 'siswa1',
        'password' => Hash::make('rahasia123'),
    ]);

    $response = $this->from(route('login'))->post(route('login.attempt'), [
        'username' => 'siswa1',
        'password' => 'salah-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('username');
    $this->assertGuest();
    expect($user->exists)->toBeTrue();
});

test('login gagal jika akun berstatus nonaktif', function () {
    User::factory()->peminjam()->nonaktif()->create([
        'username' => 'nonaktif1',
        'password' => Hash::make('password'),
    ]);

    $this->from(route('login'))
        ->post(route('login.attempt'), [
            'username' => 'nonaktif1',
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('login berhasil mengarahkan sesuai role dan mencatat log login serta logout', function () {
    $admin = User::factory()->admin()->create([
        'username' => 'admin_test',
        'password' => Hash::make('password'),
    ]);

    $this->post(route('login.attempt'), [
        'username' => 'admin_test',
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
    expect(LogAktivitas::where('id_user', $admin->id_user)->where('aksi', 'login')->exists())->toBeTrue();

    // Header anti back-button aktif pada halaman terlindungi
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
    expect(LogAktivitas::where('id_user', $admin->id_user)->where('aksi', 'logout')->exists())->toBeTrue();
});

test('pembatasan privilege mencegah akses silang antar role dan antar peminjam', function () {
    $petugas = User::factory()->petugas()->create();
    $peminjamA = User::factory()->peminjam()->create();
    $peminjamB = User::factory()->peminjam()->create();
    $alat = Alat::factory()->create(['stok' => 5]);

    $pinjamA = app(PeminjamanService::class)->ajukan(
        $peminjamA,
        [['id_alat' => $alat->id_alat, 'jumlah' => 1]],
        now()->toDateString(),
        now()->addDays(2)->toDateString()
    );

    $this->actingAs($peminjamA)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($peminjamA)->get(route('petugas.persetujuan.index'))->assertForbidden();
    $this->actingAs($petugas)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($peminjamB)->get(route('peminjam.peminjaman.show', $pinjamA))->assertForbidden();
});

test('admin dapat mengelola alat dan kategori yang dipakai tidak boleh dihapus', function () {
    $admin = User::factory()->admin()->create();
    $kategori = Kategori::factory()->create(['nama_kategori' => 'Monitor']);

    $this->actingAs($admin)->post(route('admin.alat.store'), [
        'id_kategori' => $kategori->id_kategori,
        'kode_alat' => 'DG-MN-999',
        'nama_alat' => 'Monitor Test 24 inch',
        'spesifikasi' => 'IPS Full HD',
        'kondisi' => KondisiAlat::Baik->value,
        'stok' => 10,
    ])->assertRedirect(route('admin.alat.index'));

    $this->assertDatabaseHas('alat', [
        'kode_alat' => 'DG-MN-999',
        'stok' => 10,
    ]);

    // Kategori masih dipakai alat sehingga ditolak dihapus
    $this->actingAs($admin)
        ->delete(route('admin.kategori.destroy', $kategori))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('kategori', ['id_kategori' => $kategori->id_kategori]);
});

test('alur lengkap multi-alat dengan 6 kode unik peminjaman dan pengembalian tepat waktu', function () {
    $petugas = User::factory()->petugas()->create();
    $peminjam = User::factory()->peminjam()->create();
    $kategori = Kategori::factory()->create();

    $items = collect(['PC', 'Monitor', 'Keyboard', 'Mouse', 'Headset'])->map(
        fn (string $nama, int $i) => Alat::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'kode_alat' => "DG-T-00{$i}",
            'nama_alat' => $nama,
            'stok' => 5,
        ])
    );

    // 1. Peminjam mencampur 5 barang sekaligus dalam 1 pengajuan
    $payloadItems = $items->map(fn (Alat $a) => ['id_alat' => $a->id_alat, 'jumlah' => 1])->all();

    $this->actingAs($peminjam)->post(route('peminjam.peminjaman.store'), [
        'tgl_pinjam' => now()->toDateString(),
        'tgl_rencana_kembali' => now()->addDays(2)->toDateString(),
        'keperluan' => 'Setup workstation praktikum',
        'items' => $payloadItems,
    ])->assertRedirect();

    $peminjaman = Peminjaman::with('detail')->firstOrFail();
    expect($peminjaman->status)->toBe(StatusPeminjaman::Diajukan)
        ->and($peminjaman->detail)->toHaveCount(5)
        ->and($peminjaman->kode_pinjam)->toBeNull()
        ->and($peminjaman->kode_kembali)->toBeNull();

    // Stok belum berkurang sebelum disetujui
    foreach ($items as $alat) {
        expect($alat->fresh()->stok)->toBe(5);
    }

    // 2. Petugas menyetujui -> stok berkurang & 6 kode unik peminjaman terbit
    $this->actingAs($petugas)
        ->post(route('petugas.persetujuan.setujui', $peminjaman))
        ->assertRedirect(route('petugas.persetujuan.index', ['tab' => 'disetujui']));

    $peminjaman->refresh();
    expect($peminjaman->status)->toBe(StatusPeminjaman::Disetujui)
        ->and($peminjaman->kode_pinjam)->toHaveLength(6)
        ->and($peminjaman->stok_dikurangi)->toBeTrue();

    foreach ($items as $alat) {
        expect($alat->fresh()->stok)->toBe(4);
    }

    // 3. Peminjam redeem dengan kode SALAH -> gagal
    $this->actingAs($peminjam)
        ->from(route('peminjam.peminjaman.show', $peminjaman))
        ->post(route('peminjam.peminjaman.redeem-pinjam', $peminjaman), [
            'kode_pinjam' => 'ZZZZZZ',
        ])
        ->assertSessionHasErrors('kode_pinjam');

    expect($peminjaman->fresh()->status)->toBe(StatusPeminjaman::Disetujui);

    // 4. Peminjam redeem dengan kode BENAR (case-insensitive) -> status dipinjam
    $this->actingAs($peminjam)
        ->post(route('peminjam.peminjaman.redeem-pinjam', $peminjaman), [
            'kode_pinjam' => strtolower($peminjaman->kode_pinjam),
        ])
        ->assertRedirect(route('peminjam.peminjaman.show', $peminjaman));

    expect($peminjaman->fresh()->status)->toBe(StatusPeminjaman::Dipinjam);

    // 5. Peminjam mengajukan pengembalian -> status menunggu_kembali, kode_kembali masih kosong
    $this->actingAs($peminjam)
        ->post(route('peminjam.peminjaman.ajukan-kembali', $peminjaman))
        ->assertRedirect(route('peminjam.peminjaman.show', $peminjaman));

    expect($peminjaman->fresh()->status)->toBe(StatusPeminjaman::MenungguKembali)
        ->and($peminjaman->fresh()->kode_kembali)->toBeNull();

    // 6. Petugas memverifikasi fisik & menerbitkan 6 kode unik pengembalian
    $this->actingAs($petugas)
        ->post(route('petugas.pengembalian.kode', $peminjaman), [
            'kondisi_kembali' => KondisiAlat::Baik->value,
            'catatan' => 'Semua 5 alat lengkap',
        ])
        ->assertRedirect(route('petugas.pengembalian.index', ['tab' => 'aktif']));

    $peminjaman->refresh();
    expect($peminjaman->kode_kembali)->toHaveLength(6);

    // 7. Peminjam redeem kode kembali BENAR -> status dikembalikan, stok pulih, denda 0
    $this->actingAs($peminjam)
        ->post(route('peminjam.peminjaman.redeem-kembali', $peminjaman), [
            'kode_kembali' => $peminjaman->kode_kembali,
        ])
        ->assertRedirect(route('peminjam.peminjaman.show', $peminjaman));

    $peminjaman->refresh();
    expect($peminjaman->status)->toBe(StatusPeminjaman::Dikembalikan)
        ->and($peminjaman->stok_dikurangi)->toBeFalse()
        ->and($peminjaman->pengembalian)->not->toBeNull()
        ->and((float) $peminjaman->pengembalian->denda)->toBe(0.0);

    foreach ($items as $alat) {
        expect($alat->fresh()->stok)->toBe(5);
    }
});

test('pengembalian terlambat menghitung denda sesuai tarif dan memulihkan stok', function () {
    $petugas = User::factory()->petugas()->create();
    $peminjam = User::factory()->peminjam()->create();
    $alat = Alat::factory()->create(['stok' => 4]);

    $service = app(PeminjamanService::class);
    $pinjam = $service->ajukan(
        $peminjam,
        [['id_alat' => $alat->id_alat, 'jumlah' => 2]],
        now()->subDays(5)->toDateString(),
        now()->subDays(3)->toDateString()
    );
    $pinjam = $service->setujui($pinjam, $petugas);
    $pinjam = $service->redeemKodePinjam($pinjam, $peminjam, $pinjam->kode_pinjam);
    $pinjam = $service->ajukanPengembalian($pinjam, $peminjam);
    $pinjam = $service->terbitkanKodeKembali($pinjam, $petugas, KondisiAlat::Baik->value, 'Terlambat 3 hari');

    $this->actingAs($peminjam)
        ->post(route('peminjam.peminjaman.redeem-kembali', $pinjam), [
            'kode_kembali' => $pinjam->kode_kembali,
        ])
        ->assertRedirect(route('peminjam.peminjaman.show', $pinjam));

    $pengembalian = $pinjam->fresh()->pengembalian;
    expect($pengembalian->hari_terlambat)->toBe(3)
        ->and((float) $pengembalian->denda)->toBe(6000.0)
        ->and($alat->fresh()->stok)->toBe(4);
});

test('validasi menolak stok nol, jumlah melebihi stok, dan tanggal kembali lebih awal', function () {
    $peminjam = User::factory()->peminjam()->create();
    $stokKosong = Alat::factory()->create(['stok' => 0]);
    $stokSedikit = Alat::factory()->create(['stok' => 2]);

    $this->actingAs($peminjam)->post(route('peminjam.peminjaman.store'), [
        'tgl_pinjam' => now()->toDateString(),
        'tgl_rencana_kembali' => now()->addDay()->toDateString(),
        'items' => [['id_alat' => $stokKosong->id_alat, 'jumlah' => 1]],
    ])->assertSessionHasErrors('items');

    $this->actingAs($peminjam)->post(route('peminjam.peminjaman.store'), [
        'tgl_pinjam' => now()->toDateString(),
        'tgl_rencana_kembali' => now()->addDay()->toDateString(),
        'items' => [['id_alat' => $stokSedikit->id_alat, 'jumlah' => 5]],
    ])->assertSessionHasErrors('items');

    $this->actingAs($peminjam)->post(route('peminjam.peminjaman.store'), [
        'tgl_pinjam' => now()->addDays(3)->toDateString(),
        'tgl_rencana_kembali' => now()->toDateString(),
        'items' => [['id_alat' => $stokSedikit->id_alat, 'jumlah' => 1]],
    ])->assertSessionHasErrors('tgl_rencana_kembali');
});

test('petugas dapat menolak pengajuan beserta alasan tanpa mengurangi stok', function () {
    $petugas = User::factory()->petugas()->create();
    $peminjam = User::factory()->peminjam()->create();
    $alat = Alat::factory()->create(['stok' => 3]);

    $pinjam = app(PeminjamanService::class)->ajukan(
        $peminjam,
        [['id_alat' => $alat->id_alat, 'jumlah' => 2]],
        now()->toDateString(),
        now()->addDay()->toDateString()
    );

    $this->actingAs($petugas)
        ->post(route('petugas.persetujuan.tolak', $pinjam), [
            'alasan_tolak' => 'Alat sedang dipakai ujian praktikum.',
        ])
        ->assertRedirect(route('petugas.persetujuan.index', ['tab' => 'ditolak']));

    expect($pinjam->fresh()->status)->toBe(StatusPeminjaman::Ditolak)
        ->and($pinjam->fresh()->alasan_tolak)->toBe('Alat sedang dipakai ujian praktikum.')
        ->and($alat->fresh()->stok)->toBe(3);
});

test('halaman laporan petugas menampilkan filter periode dan total denda', function () {
    $petugas = User::factory()->petugas()->create();

    $this->actingAs($petugas)
        ->get(route('petugas.laporan.index', [
            'dari' => now()->startOfMonth()->toDateString(),
            'sampai' => now()->endOfMonth()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('SMK TI Dwiguna')
        ->assertSee('Total Denda');
});

test('admin menjaga konsistensi stok saat koreksi dan hapus peminjaman serta mencegah hapus user berriwayat', function () {
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $peminjam = User::factory()->peminjam()->create();
    $alat = Alat::factory()->create(['stok' => 10]);

    $pinjam = app(PeminjamanService::class)->ajukan(
        $peminjam,
        [['id_alat' => $alat->id_alat, 'jumlah' => 3]],
        now()->toDateString(),
        now()->addDays(2)->toDateString()
    );
    app(PeminjamanService::class)->setujui($pinjam, $petugas);
    expect($alat->fresh()->stok)->toBe(7);

    // Admin tidak boleh menghapus user yang punya riwayat peminjaman
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $peminjam))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('users', ['id_user' => $peminjam->id_user]);

    // Admin mengoreksi jumlah pinjam dari 3 menjadi 5 -> stok jadi 5
    $this->actingAs($admin)
        ->put(route('admin.peminjaman.update', $pinjam), [
            'id_user' => $peminjam->id_user,
            'tgl_pinjam' => $pinjam->tgl_pinjam->toDateString(),
            'tgl_rencana_kembali' => $pinjam->tgl_rencana_kembali->toDateString(),
            'status' => StatusPeminjaman::Disetujui->value,
            'items' => [['id_alat' => $alat->id_alat, 'jumlah' => 5]],
        ])
        ->assertRedirect(route('admin.peminjaman.show', $pinjam));

    expect($alat->fresh()->stok)->toBe(5);

    // Admin menghapus peminjaman -> stok kembali ke 10
    $this->actingAs($admin)
        ->delete(route('admin.peminjaman.destroy', $pinjam))
        ->assertRedirect(route('admin.peminjaman.index'));

    expect($alat->fresh()->stok)->toBe(10);
});

test('semua halaman utama admin petugas dan peminjam dapat dirender tanpa error', function () {
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $peminjam = User::factory()->peminjam()->create();
    $alat = Alat::factory()->create(['stok' => 5]);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.kategori.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.alat.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.peminjaman.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.pengembalian.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.log-aktivitas.index'))->assertOk();

    $this->actingAs($petugas)->get(route('petugas.dashboard'))->assertOk();
    $this->actingAs($petugas)->get(route('petugas.persetujuan.index'))->assertOk();
    $this->actingAs($petugas)->get(route('petugas.pengembalian.index'))->assertOk();
    $this->actingAs($petugas)->get(route('petugas.laporan.index'))->assertOk();

    $this->actingAs($peminjam)->get(route('peminjam.dashboard'))->assertOk();
    $this->actingAs($peminjam)->get(route('peminjam.alat.index'))->assertOk();
    $this->actingAs($peminjam)->post(route('peminjam.keranjang.store'), [
        'id_alat' => $alat->id_alat,
        'jumlah' => 2,
    ])->assertRedirect();
    $this->actingAs($peminjam)->get(route('peminjam.peminjaman.create'))->assertOk()->assertSee($alat->nama_alat);
    $this->actingAs($peminjam)->get(route('peminjam.peminjaman.index'))->assertOk();
});
