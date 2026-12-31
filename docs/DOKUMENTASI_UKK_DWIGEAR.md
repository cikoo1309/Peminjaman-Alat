# Dokumentasi UKK RPL 2025/2026 — DwiGear (SMK TI Dwiguna)

**Kode Soal:** KM25.4.1.1  
**Nama Aplikasi:** DwiGear — Sistem Peminjaman Alat IT  
**Instansi:** SMK TI Dwiguna  
**Teknologi:** Laravel 13 (PHP 8.4), MySQL 8.0+, Tailwind CSS v4, Pest PHP  
**Tarif Denda Keterlambatan:** **Rp 2.000 / hari** (konfigurasi di `config/dwigear.php` & `fn_hitung_denda`)

---

## 1. Deskripsi Program

DwiGear adalah aplikasi web manajemen peminjaman alat laboratorium IT di SMK TI Dwiguna (PC, Monitor, Keyboard, Mouse, Headset, Kabel HDMI, LAN Tester, dll.) dengan **3 level pengguna**:

1. **Admin**: Mengelola data master (User, Kategori, Alat IT), koreksi data peminjaman & pengembalian, serta memantau Log Aktivitas sistem.
2. **Petugas**: Meninjau pengajuan peminjaman (termasuk banyak alat sekaligus), menyetujui/menolak pengajuan, menerbitkan & membagikan **6 kode unik peminjaman**, memverifikasi fisik alat yang dikembalikan, menerbitkan **6 kode unik pengembalian**, memantau keterlambatan, dan mencetak laporan periode (`window.print()`).
3. **Peminjam**: Melihat katalog alat IT (pencarian & filter kategori), menambahkan banyak barang berbeda ke **Keranjang Pengajuan**, mengirim 1 pengajuan gabungan, melakukan **Redeem 6 Kode Unik Peminjaman**, mengajukan pengembalian, dan melakukan **Redeem 6 Kode Unik Pengembalian**.

### Akun Demo Default
Password seluruh akun demo: `password`

| Role | Username | Nama | Kelas / Unit |
|---|---|---|---|
| Admin | `admin` | Administrator IT | Tim Sarpras IT |
| Petugas | `petugas` | Raka Pratama | Laboran Lab RPL |
| Peminjam | `budi` | Budi Santoso | XII RPL 1 |
| Peminjam | `siti` | Siti Rahma | XI TKJ 2 |

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ PEMINJAMAN : "mengajukan (id_user)"
    USERS ||--o{ PEMINJAMAN : "memproses (id_petugas)"
    USERS ||--o{ LOG_AKTIVITAS : "mencatat (id_user)"
    KATEGORI ||--o{ ALAT : "memiliki (id_kategori)"
    PEMINJAMAN ||--|{ DETAIL_PEMINJAMAN : "berisi (id_peminjaman)"
    ALAT ||--o{ DETAIL_PEMINJAMAN : "dipinjam (id_alat)"
    PEMINJAMAN ||--o| PENGEMBALIAN : "memiliki (id_peminjaman)"
    USERS ||--o{ PENGEMBALIAN : "memverifikasi (id_petugas)"

    USERS {
        bigint id_user PK
        varchar nama
        varchar username UK
        varchar password
        enum role "admin, petugas, peminjam"
        varchar kelas_unit
        varchar kontak
        enum status "aktif, nonaktif"
    }
    KATEGORI {
        bigint id_kategori PK
        varchar nama_kategori UK
        text deskripsi
    }
    ALAT {
        bigint id_alat PK
        bigint id_kategori FK
        varchar kode_alat UK
        varchar nama_alat
        text spesifikasi
        enum kondisi "baik, rusak_ringan, rusak_berat"
        int stok
        varchar foto
    }
    PEMINJAMAN {
        bigint id_peminjaman PK
        varchar kode_transaksi UK
        bigint id_user FK
        bigint id_petugas FK
        date tgl_pinjam
        date tgl_rencana_kembali
        text keperluan
        enum status "diajukan, disetujui, dipinjam, menunggu_kembali, dikembalikan, ditolak"
        text alasan_tolak
        char6 kode_pinjam UK
        char6 kode_kembali UK
        tinyint stok_dikurangi
    }
    DETAIL_PEMINJAMAN {
        bigint id_detail PK
        bigint id_peminjaman FK
        bigint id_alat FK
        int jumlah
    }
    PENGEMBALIAN {
        bigint id_pengembalian PK
        bigint id_peminjaman FK, UK
        bigint id_petugas FK
        date tgl_kembali
        enum kondisi_kembali "baik, rusak_ringan, rusak_berat"
        int hari_terlambat
        decimal denda
        text catatan
    }
    LOG_AKTIVITAS {
        bigint id_log PK
        bigint id_user FK
        varchar aksi
        text keterangan
        timestamp waktu
    }
```

> **Catatan Konsistensi Stok:**  
> Pengurangan dan penambahan stok hanya dilakukan oleh **Stored Procedure** (`sp_setujui_peminjaman` dan `sp_proses_pengembalian`) dalam transaksi atomik. **Trigger** hanya memvalidasi `stok >= 0` dan mencatat audit log ke `log_aktivitas`, sehingga stok tidak pernah terpotong atau bertambah dua kali.

---

## 3. Flowchart Proses Wajib

### 3.1 Login
```mermaid
flowchart TD
    A["Input Username & Password"] --> B["Cari user berdasarkan username"]
    B --> C{"User ada & password cocok & status aktif?"}
    C -- Tidak --> D["Tampilkan notifikasi gagal & kembali ke /login"]
    C -- Ya --> E["Regenerate session & simpan autentikasi"]
    E --> F["Catat log login ke log_aktivitas"]
    F --> G{"Cek Role"}
    G -- Admin --> H["/admin/dashboard"]
    G -- Petugas --> I["/petugas/dashboard"]
    G -- Peminjam --> J["/peminjam/dashboard"]
```

### 3.2 Peminjaman Multi-Alat & 6 Kode Unik
```mermaid
flowchart TD
    A["Peminjam pilih beberapa alat (keranjang)"] --> B["Input qty, tgl_pinjam, tgl_rencana_kembali"]
    B --> C{"Validasi: stok > 0, qty <= stok, tgl_kembali >= tgl_pinjam?"}
    C -- Tidak --> D["Tolak input & tampilkan error"]
    C -- Ya --> E["Simpan peminjaman (status: diajukan) + detail_peminjaman"]
    E --> F["Tampil 6 kotak kode unik KOSONG di laman peminjam"]
    F --> G{"Keputusan Petugas"}
    G -- Tolak --> H["Simpan alasan_tolak, status: ditolak (stok tetap)"]
    G -- Setujui --> I["CALL sp_setujui_peminjaman (START TRANSACTION)"]
    I --> J{"Stok semua item mencukupi?"}
    J -- Tidak --> K["ROLLBACK & tampilkan pesan stok kurang"]
    J -- Ya --> L["Kurangi stok, terbitkan 6 kode_pinjam, status: disetujui, COMMIT"]
    L --> M["Kode unik tampil di laman Petugas"]
    M --> N["Peminjam redeem 6 kode_pinjam"]
    N --> O{"Kode cocok?"}
    O -- Tidak --> P["Tolak redeem, status tetap disetujui"]
    O -- Ya --> Q["Status berubah: dipinjam"]
```

### 3.3 Pengembalian, 6 Kode Unik & Denda
```mermaid
flowchart TD
    A["Peminjam klik Ajukan Pengembalian"] --> B["Status: menunggu_kembali (6 kotak kode kembali kosong)"]
    B --> C["Petugas periksa fisik & pilih kondisi kembali"]
    C --> D["Terbitkan 6 kode_kembali di laman Petugas"]
    D --> E["Peminjam redeem 6 kode_kembali"]
    E --> F{"Kode cocok?"}
    F -- Tidak --> G["Tolak redeem & tampilkan error"]
    F -- Ya --> H["CALL sp_proses_pengembalian (START TRANSACTION)"]
    H --> I["Hitung hari_terlambat & denda = fn_hitung_denda()"]
    I --> J["Insert pengembalian, pulihkan stok alat, status: dikembalikan, COMMIT"]
```

---

## 4. Dokumentasi Function, Stored Procedure, Trigger & Service

| Nama Modul | Jenis | Input | Proses | Output |
|---|---|---|---|---|
| `fn_hitung_denda` | MySQL Function | `p_tgl_rencana DATE`, `p_tgl_kembali DATE` | `GREATEST(0, DATEDIFF(kembali, rencana)) * 2000` | `DECIMAL(12,2)` nominal denda |
| `sp_setujui_peminjaman` | Stored Procedure | `p_id_peminjaman`, `p_id_petugas`, `p_kode_pinjam CHAR(6)` | Transaksi atomik (`FOR UPDATE`), validasi stok setiap item di `detail_peminjaman`, kurangi stok `alat`, simpan `kode_pinjam`, ubah status `'disetujui'` | `COMMIT` atau `ROLLBACK` + error SQLSTATE `'45000'` |
| `sp_proses_pengembalian` | Stored Procedure | `p_id_peminjaman`, `p_id_petugas`, `p_tgl_kembali`, `p_kondisi`, `p_catatan` | Transaksi atomik, hitung keterlambatan & `fn_hitung_denda`, insert `pengembalian`, kembalikan stok seluruh item, ubah status `'dikembalikan'` | `COMMIT` atau `ROLLBACK` + error SQLSTATE `'45000'` |
| `trg_alat_cek_stok_bi` / `_bu` | Trigger MySQL | Baris `alat` baru/ubah | Menolak operasi jika `NEW.stok < 0` | Error SQLSTATE `'45000'` |
| `trg_peminjaman_log_status` | Trigger MySQL | Baris `peminjaman` setelah `UPDATE` | Bila `OLD.status <> NEW.status`, otomatis catat perubahan status ke `log_aktivitas` | Row baru di `log_aktivitas` |
| `trg_pengembalian_log_insert` | Trigger MySQL | Baris `pengembalian` setelah `INSERT` | Otomatis catat ringkasan pengembalian + hari terlambat + denda ke `log_aktivitas` | Row baru di `log_aktivitas` |
| `UniqueCodeGenerator::generateForColumn` | PHP Service | Nama kolom (`kode_pinjam` / `kode_kembali`) | Generate 6 karakter alfanumerik kapital (`ABCDEFGHJKLMNPQRSTUVWXYZ23456789`) tanpa karakter ambigu (`0/O`, `1/I`) dan pastikan unik di DB | String 6 karakter |
| `PeminjamanService::ajukan` | PHP Service | `User`, array `items`, tanggal pinjam/rencana, keperluan | Menggabungkan duplikat item, validasi stok/kondisi/tanggal, simpan header + `detail_peminjaman` dalam transaksi | Model `Peminjaman` |

---

## 5. Hasil Pengujian (Automated Pest Test Suite)

Semua skenario uji telah diuji otomatis menggunakan Pest PHP (`tests/Feature/DwiGearWorkflowTest.php` & `tests/Feature/ExampleTest.php`).  
Hasil eksekusi terakhir: **14 test passed, 127 assertions (0 gagal)**.

| No | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Redirect tamu | `GET /` tanpa login | Redirect ke `/login` | Redirect ke `/login` | LULUS |
| 2 | Login salah | `username: siswa1`, password salah | Gagal, kembali ke login dengan error | Sesuai harapan | LULUS |
| 3 | Login akun nonaktif | Akun `status = 'nonaktif'` | Ditolak login | Sesuai harapan | LULUS |
| 4 | Login & Logout + Log + Anti Back | `admin_test` login lalu logout | Redirect sesuai role, header `no-store`, log tersimpan | Sesuai harapan | LULUS |
| 5 | Cek Privilege | Peminjam buka `/admin/dashboard` & transaksi user lain; Petugas buka `/admin/users` | Akses ditolak (HTTP 403) | HTTP 403 pada semua kasus | LULUS |
| 6 | Admin CRUD Alat & Proteksi Kategori | Tambah `DG-MN-999` lalu hapus kategori terpakai | Alat tersimpan; kategori ditolak dihapus | Sesuai harapan | LULUS |
| 7 | Pengajuan Multi-Alat (5 barang) | 1 PC, 1 Monitor, 1 Keyboard, 1 Mouse, 1 Headset | 1 transaksi, 5 detail, status `diajukan`, stok belum berkurang, kode kosong | Sesuai harapan | LULUS |
| 8 | Validasi Peminjaman | Stok 0, qty > stok, tgl kembali < tgl pinjam | Ketiga input ditolak dengan pesan error | Sesuai harapan | LULUS |
| 9 | Persetujuan Petugas + 6 Kode | Petugas setujui pengajuan 5 barang | Stok tiap barang berkurang 1, `kode_pinjam` 6 karakter terbit | Sesuai harapan | LULUS |
| 10 | Redeem Kode Pinjam Salah | Input `ZZZZZZ` | Ditolak, status tetap `disetujui` | Sesuai harapan | LULUS |
| 11 | Redeem Kode Pinjam Benar | Input 6 kode (case-insensitive) | Status menjadi `dipinjam` | Sesuai harapan | LULUS |
| 12 | Pengembalian Tepat Waktu + 6 Kode | Ajukan kembali → petugas terbitkan kode → redeem | Status `dikembalikan`, stok pulih ke 5, denda Rp 0 | Sesuai harapan | LULUS |
| 13 | Pengembalian Terlambat 3 Hari | Jatuh tempo H-3, kembali hari ini | `hari_terlambat = 3`, `denda = 6000`, stok pulih | Sesuai harapan | LULUS |
| 14 | Tolak Pengajuan & Laporan & Koreksi Admin | Tolak dengan alasan; akses laporan; edit & hapus peminjaman | Stok tetap konsisten & laporan tampil | Sesuai harapan | LULUS |

*(Tambahkan screenshot browser manual pada lampiran laporan pengumpulan UKK jika diminta penguji.)*

---

## 6. Catatan Debugging

| No | Error / Kendala yang Ditemui | Penyebab | Solusi |
|---|---|---|---|
| 1 | `php artisan test` gagal dengan `Cannot open bootstrap script .../vendor/autoload.php` di environment sandbox | Pembatasan `is_readable()` pada path OneDrive di Windows sandbox | Menjalankan test di luar sandbox (`php artisan test --compact`) -> seluruh 14 test lulus |
| 2 | `mysql.exe` tidak terhubung saat inisialisasi (`ERROR 2003`) | Layanan MySQL Laragon belum dijalankan | Menyediakan migrasi MySQL kondisional (`mysql`/`mariadb`) sekaligus file standalone `database/dwigear_ukk.sql` siap impor di phpMyAdmin/Laragon, dan fallback transaksi ekuivalen di `PeminjamanService` untuk testing SQLite |
| 3 | `pint --dirty` gagal | Proyek belum diinisialisasi sebagai repositori Git | Menjalankan `php vendor/bin/pint app database routes tests --format agent` secara eksplisit |

---

## 7. Laporan Evaluasi Singkat

### a. Fitur yang Sudah Berjalan Baik
- Autentikasi 3 role (Admin, Petugas, Peminjam) dengan bcrypt, rate limiting, proteksi anti back-button (`Cache-Control: no-store`), dan pencatatan log login/logout.
- Pembatasan privilege ketat di sisi server (`RoleMiddleware` + pemeriksaan kepemilikan transaksi peminjam).
- Keranjang multi-alat sehingga peminjam bisa menggabungkan banyak perangkat (PC, Monitor, Keyboard, Mouse, Headset, dll.) dalam satu pengajuan, namun petugas tetap dapat memeriksa rincian tiap barang.
- Verifikasi **6 kode unik peminjaman** dan **6 kode unik pengembalian** dengan input 6 kotak interaktif (auto-advance, backspace, paste).
- Konsistensi stok terjamin baik lewat Stored Procedure (`sp_setujui_peminjaman`, `sp_proses_pengembalian`), trigger validasi stok non-negatif, maupun rekonsiliasi `stok_dikurangi` saat Admin mengoreksi/menghapus transaksi.
- Perhitungan denda otomatis (Rp 2.000/hari) dan halaman cetak laporan siap A4 (`window.print()`).

### b. Keterbatasan / Bug yang Belum Diperbaiki
- Layanan MySQL lokal belum dijalankan saat sesi pembuatan, sehingga pengujian langsung `CALL sp_setujui_peminjaman` dan `CALL sp_proses_pengembalian` di Laragon MySQL perlu dijalankan oleh pengguna setelah menyalakan Laragon.
- Ekspor laporan saat ini menggunakan cetak browser (`window.print()` -> Save as PDF), belum menggunakan library server-side PDF seperti DomPDF.

### c. Rencana Pengembangan Berikutnya
- Menambahkan fitur **Scan QR Code** selain input manual 6 kode unik untuk mempercepat serah terima di laboratorium.
- Menambahkan notifikasi otomatis (WhatsApp Gateway / Email) ketika pengajuan disetujui atau mendekati jatuh tempo pengembalian.
- Menambahkan pelacakan **nomor seri / label aset per unit** untuk alat bernilai tinggi seperti PC dan Monitor.
- Menambahkan grafik tren peminjaman bulanan di dashboard Admin & Petugas.

---

## 8. Cara Menjalankan di Laragon (MySQL)

1. Nyalakan **MySQL** di **Laragon**.
2. Buat database `dwigear` (atau impor langsung file [dwigear_ukk.sql](file:///c:/Users/rieko/OneDrive/Dokumen/Project/Peminjaman-IT/peminjaman-alat/database/dwigear_ukk.sql) di phpMyAdmin/HeidiSQL).
3. Jika tidak mengimpor `.sql` manual, jalankan migrasi & seeder Laravel:
   ```bash
   php artisan migrate:fresh --seed
   ```
   *(Migrasi otomatis memasang tabel, foreign key, index, `fn_hitung_denda`, `sp_setujui_peminjaman`, `sp_proses_pengembalian`, dan seluruh trigger pada MySQL.)*
4. Jalankan storage link (untuk foto alat) dan build frontend:
   ```bash
   php artisan storage:link
   npm run build
   ```
5. Jalankan server:
   ```bash
   php artisan serve
   ```
   Buka `http://localhost:8000` dan login dengan akun demo di atas.

---

## 9. Checklist Pengumpulan UKK

- [x] Folder proyek lengkap berbasis Laravel 13
- [x] File database MySQL `database/dwigear_ukk.sql` (tabel, FK, index, function, stored procedure, trigger, seed, contoh query JOIN/GROUP BY/subquery)
- [x] ERD (Mermaid diagram di dokumen ini)
- [x] Deskripsi program & flowchart proses wajib
- [x] Dokumentasi fungsi, prosedur, trigger, dan service
- [x] Catatan debugging
- [x] Tabel pengujian (14 skenario otomatis Pest lulus; tinggal tambah screenshot UI jika diminta penguji)
- [x] Laporan evaluasi singkat
