<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Membuat Function, Stored Procedure, dan Trigger khusus MySQL / MariaDB.
     * Pemisahan tanggung jawab sesuai ketentuan UKK:
     * - Stored Procedure mengelola perubahan stok & status dalam 1 transaksi atomik.
     * - Trigger mengelola validasi integritas stok >= 0 dan audit log otomatis.
     * Dengan demikian stok tidak pernah terpotong atau bertambah dua kali.
     */
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $dendaPerHari = (int) config('dwigear.denda_per_hari', 2000);

        DB::unprepared('DROP FUNCTION IF EXISTS fn_hitung_denda');
        DB::unprepared(<<<SQL
            CREATE FUNCTION fn_hitung_denda(
                p_tgl_rencana DATE,
                p_tgl_kembali DATE
            )
            RETURNS DECIMAL(12,2)
            DETERMINISTIC
            BEGIN
                DECLARE v_hari INT DEFAULT 0;
                SET v_hari = GREATEST(0, DATEDIFF(p_tgl_kembali, p_tgl_rencana));
                RETURN v_hari * {$dendaPerHari};
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_setujui_peminjaman');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_setujui_peminjaman(
                IN p_id_peminjaman BIGINT UNSIGNED,
                IN p_id_petugas BIGINT UNSIGNED,
                IN p_kode_pinjam CHAR(6)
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
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_proses_pengembalian');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_proses_pengembalian(
                IN p_id_peminjaman BIGINT UNSIGNED,
                IN p_id_petugas BIGINT UNSIGNED,
                IN p_tgl_kembali DATE,
                IN p_kondisi VARCHAR(20),
                IN p_catatan TEXT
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
            END
        SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_alat_cek_stok_bi');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_alat_cek_stok_bi
            BEFORE INSERT ON alat
            FOR EACH ROW
            BEGIN
                IF NEW.stok < 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat tidak boleh bernilai negatif.';
                END IF;
            END
        SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_alat_cek_stok_bu');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_alat_cek_stok_bu
            BEFORE UPDATE ON alat
            FOR EACH ROW
            BEGIN
                IF NEW.stok < 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat tidak boleh bernilai negatif.';
                END IF;
            END
        SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_peminjaman_log_status');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_peminjaman_log_status
            AFTER UPDATE ON peminjaman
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
            END
        SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_pengembalian_log_insert');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pengembalian_log_insert
            AFTER INSERT ON pengembalian
            FOR EACH ROW
            BEGIN
                INSERT INTO log_aktivitas (id_user, aksi, keterangan, waktu)
                VALUES (
                    NEW.id_petugas,
                    'pengembalian_recorded',
                    CONCAT('Pengembalian ID peminjaman #', NEW.id_peminjaman, ' dicatat (kondisi: ', NEW.kondisi_kembali, ', terlambat: ', NEW.hari_terlambat, ' hari, denda: Rp ', FORMAT(NEW.denda, 0), ')'),
                    NOW()
                );
            END
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_pengembalian_log_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_peminjaman_log_status');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_alat_cek_stok_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_alat_cek_stok_bi');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_proses_pengembalian');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_setujui_peminjaman');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_hitung_denda');
    }
};
