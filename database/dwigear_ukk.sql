-- =============================================================================
-- DWIGEAR - SISTEM PEMINJAMAN ALAT IT SMK TI DWIGUNA
-- Paket Database MySQL 8.0+ / MariaDB 10.6+ (Tugas UKK RPL 2025/2026 KM25.4.1.1)
-- =============================================================================
-- Berisi:
--   1. Pembuatan database & seluruh tabel relasional (InnoDB, utf8mb4)
--   2. Foreign Key & Index
--   3. Function       : fn_hitung_denda(tgl_rencana, tgl_kembali)
--   4. Stored Proc    : sp_setujui_peminjaman, sp_proses_pengembalian
--   5. Trigger        : validasi stok >= 0 & audit log otomatis
--   6. Data awal (seed) akun, kategori, alat IT, dan contoh transaksi
--   7. Contoh query relasional (JOIN, GROUP BY, subquery) untuk laporan UKK
--
-- Catatan Pemisahan Tanggung Jawab Stok:
--   - Stored Procedure menangani pengurangan/penambahan stok + perubahan status
--     dalam satu transaksi atomik (START TRANSACTION / COMMIT / ROLLBACK).
--   - Trigger hanya menjaga integritas stok (>= 0) & mencatat log aktivitas
--     otomatis, TIDAK mengubah stok agar tidak terjadi double deduction.
--
-- Tarif Denda: Rp 2.000 / hari keterlambatan.
-- Akun Demo (password: "password"):
--   - admin   (Admin)
--   - petugas (Petugas)
--   - budi    (Peminjam - XII RPL 1)
--   - siti    (Peminjam - XI TKJ 2)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `dwigear`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dwigear`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TRIGGER IF EXISTS `trg_pengembalian_log_insert`;
DROP TRIGGER IF EXISTS `trg_peminjaman_log_status`;
DROP TRIGGER IF EXISTS `trg_alat_cek_stok_bu`;
DROP TRIGGER IF EXISTS `trg_alat_cek_stok_bi`;
DROP PROCEDURE IF EXISTS `sp_proses_pengembalian`;
DROP PROCEDURE IF EXISTS `sp_setujui_peminjaman`;
DROP FUNCTION IF EXISTS `fn_hitung_denda`;

DROP TABLE IF EXISTS `log_aktivitas`;
DROP TABLE IF EXISTS `pengembalian`;
DROP TABLE IF EXISTS `detail_peminjaman`;
DROP TABLE IF EXISTS `peminjaman`;
DROP TABLE IF EXISTS `alat`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. TABEL USERS
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id_user` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'petugas', 'peminjam') NOT NULL DEFAULT 'peminjam',
  `kelas_unit` VARCHAR(50) NULL,
  `kontak` VARCHAR(30) NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `remember_token` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_index` (`role`),
  KEY `users_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. TABEL KATEGORI
-- -----------------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id_kategori` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(80) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `kategori_nama_unique` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. TABEL ALAT
-- -----------------------------------------------------------------------------
CREATE TABLE `alat` (
  `id_alat` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_kategori` BIGINT UNSIGNED NOT NULL,
  `kode_alat` VARCHAR(30) NOT NULL,
  `nama_alat` VARCHAR(120) NOT NULL,
  `spesifikasi` TEXT NULL,
  `kondisi` ENUM('baik', 'rusak_ringan', 'rusak_berat') NOT NULL DEFAULT 'baik',
  `stok` INT UNSIGNED NOT NULL DEFAULT 0,
  `foto` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_alat`),
  UNIQUE KEY `alat_kode_unique` (`kode_alat`),
  KEY `alat_nama_index` (`nama_alat`),
  KEY `alat_kategori_fk` (`id_kategori`),
  CONSTRAINT `fk_alat_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. TABEL PEMINJAMAN (Header + 6 Kode Unik Pinjam & Kembali)
-- -----------------------------------------------------------------------------
CREATE TABLE `peminjaman` (
  `id_peminjaman` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi` VARCHAR(30) NOT NULL,
  `id_user` BIGINT UNSIGNED NOT NULL,
  `id_petugas` BIGINT UNSIGNED NULL,
  `tgl_pinjam` DATE NOT NULL,
  `tgl_rencana_kembali` DATE NOT NULL,
  `keperluan` TEXT NULL,
  `status` ENUM('diajukan', 'disetujui', 'dipinjam', 'menunggu_kembali', 'dikembalikan', 'ditolak') NOT NULL DEFAULT 'diajukan',
  `alasan_tolak` TEXT NULL,
  `kode_pinjam` CHAR(6) NULL,
  `disetujui_at` TIMESTAMP NULL,
  `redeemed_pinjam_at` TIMESTAMP NULL,
  `kode_kembali` CHAR(6) NULL,
  `kembali_diminta_at` TIMESTAMP NULL,
  `kondisi_kembali_petugas` ENUM('baik', 'rusak_ringan', 'rusak_berat') NULL,
  `catatan_kembali_petugas` TEXT NULL,
  `kembali_kode_at` TIMESTAMP NULL,
  `redeemed_kembali_at` TIMESTAMP NULL,
  `stok_dikurangi` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_peminjaman`),
  UNIQUE KEY `peminjaman_kode_transaksi_unique` (`kode_transaksi`),
  UNIQUE KEY `peminjaman_kode_pinjam_unique` (`kode_pinjam`),
  UNIQUE KEY `peminjaman_kode_kembali_unique` (`kode_kembali`),
  KEY `peminjaman_tgl_pinjam_index` (`tgl_pinjam`),
  KEY `peminjaman_tgl_rencana_index` (`tgl_rencana_kembali`),
  KEY `peminjaman_status_index` (`status`),
  CONSTRAINT `fk_peminjaman_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_peminjaman_petugas`
    FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. TABEL DETAIL PEMINJAMAN (Mendukung Multi-Alat dalam 1 Pengajuan)
-- -----------------------------------------------------------------------------
CREATE TABLE `detail_peminjaman` (
  `id_detail` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_peminjaman` BIGINT UNSIGNED NOT NULL,
  `id_alat` BIGINT UNSIGNED NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_detail`),
  UNIQUE KEY `detail_peminjaman_unique` (`id_peminjaman`, `id_alat`),
  CONSTRAINT `fk_detail_peminjaman`
    FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_alat`
    FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. TABEL PENGEMBALIAN
-- -----------------------------------------------------------------------------
CREATE TABLE `pengembalian` (
  `id_pengembalian` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_peminjaman` BIGINT UNSIGNED NOT NULL,
  `id_petugas` BIGINT UNSIGNED NULL,
  `tgl_kembali` DATE NOT NULL,
  `kondisi_kembali` ENUM('baik', 'rusak_ringan', 'rusak_berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` INT UNSIGNED NOT NULL DEFAULT 0,
  `denda` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengembalian`),
  UNIQUE KEY `pengembalian_id_peminjaman_unique` (`id_peminjaman`),
  KEY `pengembalian_tgl_kembali_index` (`tgl_kembali`),
  CONSTRAINT `fk_pengembalian_peminjaman`
    FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengembalian_petugas`
    FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. TABEL LOG AKTIVITAS
-- -----------------------------------------------------------------------------
CREATE TABLE `log_aktivitas` (
  `id_log` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user` BIGINT UNSIGNED NULL,
  `aksi` VARCHAR(60) NOT NULL,
  `keterangan` TEXT NOT NULL,
  `waktu` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `log_aksi_index` (`aksi`),
  KEY `log_waktu_index` (`waktu`),
  CONSTRAINT `fk_log_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- FUNCTION: fn_hitung_denda
-- Input  : p_tgl_rencana (DATE), p_tgl_kembali (DATE)
-- Proses : Selisih hari positif * tarif denda Rp 2.000/hari
-- Output : DECIMAL(12,2) nominal denda
-- =============================================================================
DELIMITER $$

CREATE FUNCTION `fn_hitung_denda`(
  `p_tgl_rencana` DATE,
  `p_tgl_kembali` DATE
)
RETURNS DECIMAL(12,2)
DETERMINISTIC
BEGIN
  DECLARE v_hari INT DEFAULT 0;
  SET v_hari = GREATEST(0, DATEDIFF(p_tgl_kembali, p_tgl_rencana));
  RETURN v_hari * 2000;
END$$

-- =============================================================================
-- STORED PROCEDURE: sp_setujui_peminjaman
-- Mengunci baris, cek stok semua item detail_peminjaman, kurangi stok,
-- simpan 6 kode unik peminjaman & ubah status ke 'disetujui' dalam 1 transaksi.
-- =============================================================================
CREATE PROCEDURE `sp_setujui_peminjaman`(
  IN `p_id_peminjaman` BIGINT UNSIGNED,
  IN `p_id_petugas` BIGINT UNSIGNED,
  IN `p_kode_pinjam` CHAR(6)
)
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_done INT DEFAULT 0;
  DECLARE v_id_alat BIGINT UNSIGNED;
  DECLARE v_jumlah INT UNSIGNED;
  DECLARE v_stok INT UNSIGNED;
  DECLARE v_nama_alat VARCHAR(120);
  DECLARE v_total_item INT DEFAULT 0;

  DECLARE cur_detail CURSOR FOR
    SELECT d.id_alat, d.jumlah
    FROM detail_peminjaman d
    WHERE d.id_peminjaman = p_id_peminjaman
    ORDER BY d.id_alat;

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT status INTO v_status
  FROM peminjaman
  WHERE id_peminjaman = p_id_peminjaman
  FOR UPDATE;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Data peminjaman tidak ditemukan.';
  END IF;

  IF v_status <> 'diajukan' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya peminjaman berstatus diajukan yang dapat disetujui.';
  END IF;

  OPEN cur_detail;
  read_loop: LOOP
    FETCH cur_detail INTO v_id_alat, v_jumlah;
    IF v_done = 1 THEN
      LEAVE read_loop;
    END IF;

    SET v_total_item = v_total_item + 1;

    SELECT stok, nama_alat INTO v_stok, v_nama_alat
    FROM alat
    WHERE id_alat = v_id_alat
    FOR UPDATE;

    IF v_stok < v_jumlah THEN
      SET @err_msg = CONCAT('Stok tidak mencukupi untuk alat: ', v_nama_alat);
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @err_msg;
    END IF;

    UPDATE alat
    SET stok = stok - v_jumlah, updated_at = NOW()
    WHERE id_alat = v_id_alat;
  END LOOP;
  CLOSE cur_detail;

  IF v_total_item = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Peminjaman tidak memiliki rincian alat.';
  END IF;

  UPDATE peminjaman
  SET status = 'disetujui',
      id_petugas = p_id_petugas,
      kode_pinjam = p_kode_pinjam,
      disetujui_at = NOW(),
      stok_dikurangi = 1,
      alasan_tolak = NULL,
      updated_at = NOW()
  WHERE id_peminjaman = p_id_peminjaman;

  COMMIT;
END$$

-- =============================================================================
-- STORED PROCEDURE: sp_proses_pengembalian
-- Menghitung hari terlambat & denda (fn_hitung_denda), simpan ke tabel
-- pengembalian, pulihkan stok seluruh alat, ubah status ke 'dikembalikan'.
-- =============================================================================
CREATE PROCEDURE `sp_proses_pengembalian`(
  IN `p_id_peminjaman` BIGINT UNSIGNED,
  IN `p_id_petugas` BIGINT UNSIGNED,
  IN `p_tgl_kembali` DATE,
  IN `p_kondisi` VARCHAR(20),
  IN `p_catatan` TEXT
)
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_tgl_rencana DATE;
  DECLARE v_stok_dikurangi TINYINT(1);
  DECLARE v_hari_terlambat INT DEFAULT 0;
  DECLARE v_denda DECIMAL(12,2) DEFAULT 0;
  DECLARE v_done INT DEFAULT 0;
  DECLARE v_id_alat BIGINT UNSIGNED;
  DECLARE v_jumlah INT UNSIGNED;

  DECLARE cur_detail CURSOR FOR
    SELECT d.id_alat, d.jumlah
    FROM detail_peminjaman d
    WHERE d.id_peminjaman = p_id_peminjaman
    ORDER BY d.id_alat;

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT status, tgl_rencana_kembali, stok_dikurangi
  INTO v_status, v_tgl_rencana, v_stok_dikurangi
  FROM peminjaman
  WHERE id_peminjaman = p_id_peminjaman
  FOR UPDATE;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Data peminjaman tidak ditemukan.';
  END IF;

  IF v_status NOT IN ('dipinjam', 'menunggu_kembali') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status peminjaman tidak valid untuk pengembalian.';
  END IF;

  SET v_hari_terlambat = GREATEST(0, DATEDIFF(p_tgl_kembali, v_tgl_rencana));
  SET v_denda = fn_hitung_denda(v_tgl_rencana, p_tgl_kembali);

  INSERT INTO pengembalian (
    id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali,
    hari_terlambat, denda, catatan, created_at, updated_at
  ) VALUES (
    p_id_peminjaman, p_id_petugas, p_tgl_kembali, p_kondisi,
    v_hari_terlambat, v_denda, p_catatan, NOW(), NOW()
  );

  IF v_stok_dikurangi = 1 THEN
    OPEN cur_detail;
    read_loop: LOOP
      FETCH cur_detail INTO v_id_alat, v_jumlah;
      IF v_done = 1 THEN
        LEAVE read_loop;
      END IF;

      UPDATE alat
      SET stok = stok + v_jumlah, updated_at = NOW()
      WHERE id_alat = v_id_alat;
    END LOOP;
    CLOSE cur_detail;
  END IF;

  UPDATE peminjaman
  SET status = 'dikembalikan',
      redeemed_kembali_at = NOW(),
      stok_dikurangi = 0,
      updated_at = NOW()
  WHERE id_peminjaman = p_id_peminjaman;

  COMMIT;
END$$

-- =============================================================================
-- TRIGGERS: Validasi stok non-negatif & Audit Log otomatis
-- =============================================================================
CREATE TRIGGER `trg_alat_cek_stok_bi`
BEFORE INSERT ON `alat`
FOR EACH ROW
BEGIN
  IF NEW.stok < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat tidak boleh bernilai negatif.';
  END IF;
END$$

CREATE TRIGGER `trg_alat_cek_stok_bu`
BEFORE UPDATE ON `alat`
FOR EACH ROW
BEGIN
  IF NEW.stok < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat tidak boleh bernilai negatif.';
  END IF;
END$$

CREATE TRIGGER `trg_peminjaman_log_status`
AFTER UPDATE ON `peminjaman`
FOR EACH ROW
BEGIN
  IF OLD.status <> NEW.status THEN
    INSERT INTO log_aktivitas (id_user, aksi, keterangan, waktu)
    VALUES (
      COALESCE(NEW.id_petugas, NEW.id_user),
      'status_peminjaman',
      CONCAT('Transaksi ', NEW.kode_transaksi, ' berubah status: ', OLD.status, ' -> ', NEW.status),
      NOW()
    );
  END IF;
END$$

CREATE TRIGGER `trg_pengembalian_log_insert`
AFTER INSERT ON `pengembalian`
FOR EACH ROW
BEGIN
  INSERT INTO log_aktivitas (id_user, aksi, keterangan, waktu)
  VALUES (
    NEW.id_petugas,
    'pengembalian_recorded',
    CONCAT('Pengembalian ID peminjaman #', NEW.id_peminjaman, ' dicatat (kondisi: ', NEW.kondisi_kembali, ', terlambat: ', NEW.hari_terlambat, ' hari, denda: Rp ', FORMAT(NEW.denda, 0), ')'),
    NOW()
  );
END$$

DELIMITER ;

-- =============================================================================
-- CONTOH DATA AWAL (Opsional: dapat juga dijalankan via `php artisan db:seed`)
-- Password seluruh akun demo: "password" (bcrypt)
-- =============================================================================
INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`, `kelas_unit`, `kontak`, `status`) VALUES
  (1, 'Administrator IT', 'admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Tim Sarpras IT', '081200001001', 'aktif'),
  (2, 'Raka Pratama', 'petugas', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas', 'Laboran Lab RPL', '081200001002', 'aktif'),
  (3, 'Budi Santoso', 'budi', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'peminjam', 'XII RPL 1', '081200002001', 'aktif'),
  (4, 'Siti Rahma', 'siti', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'peminjam', 'XI TKJ 2', '081200002002', 'aktif');

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
  (1, 'Unit PC & Workstation', 'Komputer desktop dan mini PC untuk praktikum pemrograman maupun desain.'),
  (2, 'Monitor & Display', 'Layar monitor eksternal dan perlengkapan tampilan presentasi.'),
  (3, 'Periferal Input', 'Keyboard, mouse, dan perangkat input kerja laboratorium.'),
  (4, 'Audio & Multimedia', 'Headset, mikrofon, dan perangkat penunjang multimedia.'),
  (5, 'Kabel & Jaringan', 'Kabel HDMI, LAN tester, crimping tool, dan adapter.');

INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `nama_alat`, `spesifikasi`, `kondisi`, `stok`) VALUES
  (1, 1, 'DG-PC-001', 'PC Desktop Lenovo ThinkCentre i5', 'Intel Core i5-12400, RAM 16GB DDR4, SSD 512GB', 'baik', 12),
  (2, 1, 'DG-PC-002', 'PC Workstation Dell OptiPlex i7', 'Intel Core i7-12700, RAM 32GB, SSD 1TB', 'baik', 5),
  (3, 2, 'DG-MN-001', 'Monitor LG 24MK600 24" IPS', 'Full HD 1080p, 75Hz, HDMI & VGA', 'baik', 10),
  (4, 2, 'DG-MN-002', 'Monitor Dell P2422H 24" Pivot', 'Full HD IPS, DisplayPort / HDMI / USB Hub', 'baik', 6),
  (5, 3, 'DG-KB-001', 'Keyboard Mechanical Keychron C1', 'TKL 87 Keys, USB-C, Switch Brown', 'baik', 15),
  (6, 3, 'DG-KB-002', 'Keyboard Logitech K120 USB', 'Full-size layout, tahan percikan air', 'baik', 20),
  (7, 3, 'DG-MS-001', 'Mouse Logitech G102 Lightsync', '8000 DPI, 6 tombol programmable, USB', 'baik', 18),
  (8, 3, 'DG-MS-002', 'Mouse Wireless Logitech M185', '2.4GHz Nano Receiver, baterai AA', 'baik', 0),
  (9, 4, 'DG-HS-001', 'Headset HyperX Cloud Stinger', 'Stereo driver 50mm, mic noise-cancelling, jack 3.5mm', 'baik', 14),
  (10, 4, 'DG-HS-002', 'Headset Logitech H111 Stereo', 'Mic putar 180°, ringan untuk lab bahasa/ujian', 'rusak_ringan', 9),
  (11, 5, 'DG-CB-001', 'Kabel HDMI 2.0 High Speed 3m', 'Braided cable, mendukung 4K 60Hz', 'baik', 25),
  (12, 5, 'DG-NT-001', 'LAN Cable Tester RJ45/RJ11', 'Penguji koneksi kabel UTP Cat5e/Cat6', 'baik', 8);

-- =============================================================================
-- CONTOH QUERY RELASIONAL UNTUK PEMBUKTIAN UKK (JOIN, GROUP BY, SUBQUERY)
-- =============================================================================
-- 1. Daftar lengkap peminjaman + multi-barang + pengembalian (JOIN):
-- SELECT p.kode_transaksi, u.nama AS peminjam, p.status,
--        GROUP_CONCAT(CONCAT(a.nama_alat, ' (', d.jumlah, ')') SEPARATOR ', ') AS daftar_alat,
--        p.tgl_pinjam, p.tgl_rencana_kembali, k.tgl_kembali, COALESCE(k.denda, 0) AS denda
-- FROM peminjaman p
-- JOIN users u ON u.id_user = p.id_user
-- JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
-- JOIN alat a ON a.id_alat = d.id_alat
-- LEFT JOIN pengembalian k ON k.id_peminjaman = p.id_peminjaman
-- GROUP BY p.id_peminjaman, p.kode_transaksi, u.nama, p.status,
--          p.tgl_pinjam, p.tgl_rencana_kembali, k.tgl_kembali, k.denda
-- ORDER BY p.created_at DESC;
--
-- 2. Rekap total stok & jumlah jenis alat per kategori (GROUP BY):
-- SELECT k.nama_kategori, COUNT(a.id_alat) AS jumlah_jenis, COALESCE(SUM(a.stok), 0) AS total_stok
-- FROM kategori k
-- LEFT JOIN alat a ON a.id_kategori = k.id_kategori
-- GROUP BY k.id_kategori, k.nama_kategori
-- ORDER BY k.nama_kategori;
--
-- 3. Daftar peminjam yang pernah mengalami keterlambatan (SUBQUERY):
-- SELECT u.id_user, u.nama, u.kelas_unit
-- FROM users u
-- WHERE u.id_user IN (
--   SELECT p.id_user
--   FROM peminjaman p
--   JOIN pengembalian k ON k.id_peminjaman = p.id_peminjaman
--   WHERE k.hari_terlambat > 0
-- );
