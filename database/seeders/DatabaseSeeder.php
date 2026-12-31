<?php

namespace Database\Seeders;

use App\Enums\KondisiAlat;
use App\Enums\StatusPeminjaman;
use App\Enums\UserRole;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal aplikasi DwiGear - SMK TI Dwiguna.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $admin = User::create([
            'nama' => 'Administrator IT',
            'username' => 'admin',
            'password' => $password,
            'role' => UserRole::Admin,
            'kelas_unit' => 'Tim Sarpras IT',
            'kontak' => '081200001001',
            'status' => 'aktif',
        ]);

        $petugas = User::create([
            'nama' => 'Raka Pratama',
            'username' => 'petugas',
            'password' => $password,
            'role' => UserRole::Petugas,
            'kelas_unit' => 'Laboran Lab RPL',
            'kontak' => '081200001002',
            'status' => 'aktif',
        ]);

        $budi = User::create([
            'nama' => 'Budi Santoso',
            'username' => 'budi',
            'password' => $password,
            'role' => UserRole::Peminjam,
            'kelas_unit' => 'XII RPL 1',
            'kontak' => '081200002001',
            'status' => 'aktif',
        ]);

        $siti = User::create([
            'nama' => 'Siti Rahma',
            'username' => 'siti',
            'password' => $password,
            'role' => UserRole::Peminjam,
            'kelas_unit' => 'XI TKJ 2',
            'kontak' => '081200002002',
            'status' => 'aktif',
        ]);

        $katPc = Kategori::create([
            'nama_kategori' => 'Unit PC & Workstation',
            'deskripsi' => 'Komputer desktop dan mini PC untuk praktikum pemrograman maupun desain.',
        ]);
        $katMonitor = Kategori::create([
            'nama_kategori' => 'Monitor & Display',
            'deskripsi' => 'Layar monitor eksternal dan perlengkapan tampilan presentasi.',
        ]);
        $katPeriferal = Kategori::create([
            'nama_kategori' => 'Periferal Input',
            'deskripsi' => 'Keyboard, mouse, dan perangkat input kerja laboratorium.',
        ]);
        $katAudio = Kategori::create([
            'nama_kategori' => 'Audio & Multimedia',
            'deskripsi' => 'Headset, mikrofon, dan perangkat penunjang multimedia.',
        ]);
        $katKabel = Kategori::create([
            'nama_kategori' => 'Kabel & Jaringan',
            'deskripsi' => 'Kabel HDMI, LAN tester, crimping tool, dan adapter.',
        ]);

        $pc1 = Alat::create([
            'id_kategori' => $katPc->id_kategori,
            'kode_alat' => 'DG-PC-001',
            'nama_alat' => 'PC Desktop Lenovo ThinkCentre i5',
            'spesifikasi' => 'Intel Core i5-12400, RAM 16GB DDR4, SSD 512GB',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 12,
        ]);
        $pc2 = Alat::create([
            'id_kategori' => $katPc->id_kategori,
            'kode_alat' => 'DG-PC-002',
            'nama_alat' => 'PC Workstation Dell OptiPlex i7',
            'spesifikasi' => 'Intel Core i7-12700, RAM 32GB, SSD 1TB',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 5,
        ]);
        $mon1 = Alat::create([
            'id_kategori' => $katMonitor->id_kategori,
            'kode_alat' => 'DG-MN-001',
            'nama_alat' => 'Monitor LG 24MK600 24" IPS',
            'spesifikasi' => 'Full HD 1080p, 75Hz, HDMI & VGA',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 10,
        ]);
        $mon2 = Alat::create([
            'id_kategori' => $katMonitor->id_kategori,
            'kode_alat' => 'DG-MN-002',
            'nama_alat' => 'Monitor Dell P2422H 24" Pivot',
            'spesifikasi' => 'Full HD IPS, DisplayPort / HDMI / USB Hub',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 6,
        ]);
        $kb1 = Alat::create([
            'id_kategori' => $katPeriferal->id_kategori,
            'kode_alat' => 'DG-KB-001',
            'nama_alat' => 'Keyboard Mechanical Keychron C1',
            'spesifikasi' => 'TKL 87 Keys, USB-C, Switch Brown',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 15,
        ]);
        $kb2 = Alat::create([
            'id_kategori' => $katPeriferal->id_kategori,
            'kode_alat' => 'DG-KB-002',
            'nama_alat' => 'Keyboard Logitech K120 USB',
            'spesifikasi' => 'Full-size layout, tahan percikan air',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 20,
        ]);
        $ms1 = Alat::create([
            'id_kategori' => $katPeriferal->id_kategori,
            'kode_alat' => 'DG-MS-001',
            'nama_alat' => 'Mouse Logitech G102 Lightsync',
            'spesifikasi' => '8000 DPI, 6 tombol programmable, USB',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 18,
        ]);
        $ms2 = Alat::create([
            'id_kategori' => $katPeriferal->id_kategori,
            'kode_alat' => 'DG-MS-002',
            'nama_alat' => 'Mouse Wireless Logitech M185',
            'spesifikasi' => '2.4GHz Nano Receiver, baterai AA',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 0,
        ]);
        $hs1 = Alat::create([
            'id_kategori' => $katAudio->id_kategori,
            'kode_alat' => 'DG-HS-001',
            'nama_alat' => 'Headset HyperX Cloud Stinger',
            'spesifikasi' => 'Stereo driver 50mm, mic noise-cancelling, jack 3.5mm',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 14,
        ]);
        $hs2 = Alat::create([
            'id_kategori' => $katAudio->id_kategori,
            'kode_alat' => 'DG-HS-002',
            'nama_alat' => 'Headset Logitech H111 Stereo',
            'spesifikasi' => 'Mic putar 180°, ringan untuk lab bahasa/ujian',
            'kondisi' => KondisiAlat::RusakRingan,
            'stok' => 9,
        ]);
        $cb1 = Alat::create([
            'id_kategori' => $katKabel->id_kategori,
            'kode_alat' => 'DG-CB-001',
            'nama_alat' => 'Kabel HDMI 2.0 High Speed 3m',
            'spesifikasi' => 'Braided cable, mendukung 4K 60Hz',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 25,
        ]);
        Alat::create([
            'id_kategori' => $katKabel->id_kategori,
            'kode_alat' => 'DG-NT-001',
            'nama_alat' => 'LAN Cable Tester RJ45/RJ11',
            'spesifikasi' => 'Penguji koneksi kabel UTP Cat5e/Cat6',
            'kondisi' => KondisiAlat::Baik,
            'stok' => 8,
        ]);

        // Contoh 1: Pengajuan menunggu persetujuan petugas (multi-alat: 5 barang sekaligus!)
        $p1 = Peminjaman::create([
            'kode_transaksi' => 'DG-'.now()->format('Ymd').'-0001',
            'id_user' => $budi->id_user,
            'tgl_pinjam' => now()->toDateString(),
            'tgl_rencana_kembali' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Setup workstation lengkap untuk latihan lomba LKS Web Technologies.',
            'status' => StatusPeminjaman::Diajukan,
            'stok_dikurangi' => false,
        ]);
        $p1->detail()->createMany([
            ['id_alat' => $pc1->id_alat, 'jumlah' => 1],
            ['id_alat' => $mon1->id_alat, 'jumlah' => 1],
            ['id_alat' => $kb1->id_alat, 'jumlah' => 1],
            ['id_alat' => $ms1->id_alat, 'jumlah' => 1],
            ['id_alat' => $hs1->id_alat, 'jumlah' => 1],
        ]);

        // Contoh 2: Sudah disetujui petugas, menunggu redeem 6 kode unik oleh peminjam
        $p2 = Peminjaman::create([
            'kode_transaksi' => 'DG-'.now()->format('Ymd').'-0002',
            'id_user' => $siti->id_user,
            'id_petugas' => $petugas->id_user,
            'tgl_pinjam' => now()->toDateString(),
            'tgl_rencana_kembali' => now()->addDays(1)->toDateString(),
            'keperluan' => 'Presentasi proyek jaringan di ruang aula.',
            'status' => StatusPeminjaman::Disetujui,
            'kode_pinjam' => 'DG7K2P',
            'disetujui_at' => now()->subMinutes(15),
            'stok_dikurangi' => true,
        ]);
        $p2->detail()->createMany([
            ['id_alat' => $mon2->id_alat, 'jumlah' => 1],
            ['id_alat' => $cb1->id_alat, 'jumlah' => 1],
        ]);
        $mon2->decrement('stok', 1);
        $cb1->decrement('stok', 1);

        // Contoh 3: Sedang dipinjam dan TERLAMBAT (untuk demo penanda terlambat & estimasi denda)
        $p3 = Peminjaman::create([
            'kode_transaksi' => 'DG-'.now()->subDays(5)->format('Ymd').'-0001',
            'id_user' => $budi->id_user,
            'id_petugas' => $petugas->id_user,
            'tgl_pinjam' => now()->subDays(5)->toDateString(),
            'tgl_rencana_kembali' => now()->subDays(2)->toDateString(),
            'keperluan' => 'Uji coba audio & editing video dokumentasi sekolah.',
            'status' => StatusPeminjaman::Dipinjam,
            'kode_pinjam' => 'R4T8WN',
            'disetujui_at' => now()->subDays(5),
            'redeemed_pinjam_at' => now()->subDays(5)->addMinutes(10),
            'stok_dikurangi' => true,
        ]);
        $p3->detail()->createMany([
            ['id_alat' => $hs2->id_alat, 'jumlah' => 2],
            ['id_alat' => $ms1->id_alat, 'jumlah' => 1],
        ]);
        $hs2->decrement('stok', 2);
        $ms1->decrement('stok', 1);

        // Contoh 4: Sudah dikembalikan tepat waktu / terlambat dengan riwayat pengembalian
        $p4 = Peminjaman::create([
            'kode_transaksi' => 'DG-'.now()->subDays(7)->format('Ymd').'-0001',
            'id_user' => $siti->id_user,
            'id_petugas' => $petugas->id_user,
            'tgl_pinjam' => now()->subDays(7)->toDateString(),
            'tgl_rencana_kembali' => now()->subDays(5)->toDateString(),
            'keperluan' => 'Praktikum kelas XI TKJ 2.',
            'status' => StatusPeminjaman::Dikembalikan,
            'kode_pinjam' => 'K9M3VX',
            'disetujui_at' => now()->subDays(7),
            'redeemed_pinjam_at' => now()->subDays(7)->addMinutes(5),
            'kode_kembali' => 'P2Q5YZ',
            'kembali_diminta_at' => now()->subDays(3),
            'kondisi_kembali_petugas' => KondisiAlat::Baik,
            'catatan_kembali_petugas' => 'Semua unit lengkap dan berfungsi normal.',
            'kembali_kode_at' => now()->subDays(3)->addMinutes(5),
            'redeemed_kembali_at' => now()->subDays(3)->addMinutes(8),
            'stok_dikurangi' => false,
        ]);
        $p4->detail()->createMany([
            ['id_alat' => $pc2->id_alat, 'jumlah' => 1],
            ['id_alat' => $kb2->id_alat, 'jumlah' => 1],
        ]);
        Pengembalian::create([
            'id_peminjaman' => $p4->id_peminjaman,
            'id_petugas' => $petugas->id_user,
            'tgl_kembali' => now()->subDays(3)->toDateString(),
            'kondisi_kembali' => KondisiAlat::Baik,
            'hari_terlambat' => 2,
            'denda' => 4000,
            'catatan' => 'Terlambat 2 hari, semua alat lengkap dan baik.',
        ]);

        LogAktivitas::create([
            'id_user' => $admin->id_user,
            'aksi' => 'seed_data',
            'keterangan' => 'Inisialisasi data master DwiGear SMK TI Dwiguna selesai.',
            'waktu' => now()->subDays(7),
        ]);
        LogAktivitas::create([
            'id_user' => $budi->id_user,
            'aksi' => 'pengajuan_peminjaman',
            'keterangan' => "Pengajuan {$p1->kode_transaksi} dibuat oleh {$budi->nama} (5 jenis alat, 5 unit).",
            'waktu' => now()->subMinutes(20),
        ]);
        LogAktivitas::create([
            'id_user' => $petugas->id_user,
            'aksi' => 'setujui_peminjaman',
            'keterangan' => "Petugas {$petugas->nama} menyetujui {$p2->kode_transaksi} dan menerbitkan kode unik peminjaman.",
            'waktu' => now()->subMinutes(15),
        ]);
    }
}
