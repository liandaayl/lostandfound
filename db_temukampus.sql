-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 28, 2026 at 04:23 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_temukampus`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_cari_barang_kampus` (IN `p_id_kampus` CHAR(6), IN `p_kata_kunci` VARCHAR(100))   BEGIN
    SELECT
        v.id_barang,
        v.nama_kampus,
        v.nama_barang,
        v.kategori_barang,
        v.deskripsi_publik,
        v.foto_publik,
        v.nama_gedung,
        v.lantai_zona,
        v.nama_posko,
        v.kode_loker,
        v.waktu_lapor,
        fn_sisa_hari_retensi(v.id_barang) AS sisa_hari_simpan
    FROM v_katalog_temuan_publik v
    WHERE v.id_kampus = p_id_kampus
      AND (
          p_kata_kunci IS NULL
          OR TRIM(p_kata_kunci) = ''
          OR v.nama_barang      LIKE CONCAT('%', p_kata_kunci, '%')
          OR v.kategori_barang  LIKE CONCAT('%', p_kata_kunci, '%')
          OR v.deskripsi_publik LIKE CONCAT('%', p_kata_kunci, '%')
          OR v.nama_gedung      LIKE CONCAT('%', p_kata_kunci, '%')
      )
    ORDER BY v.waktu_lapor DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_input_klaim_non_mahasiswa` (IN `p_kode_klaim` CHAR(12), IN `p_id_barang` CHAR(10), IN `p_nama_umum` VARCHAR(120), IN `p_no_hp_umum` VARCHAR(20), IN `p_jenis_identitas` VARCHAR(10), IN `p_nomor_identitas` VARCHAR(30), IN `p_jawaban` TEXT, IN `p_id_admin` CHAR(10))   BEGIN
    DECLARE v_status_barang VARCHAR(25);
    DECLARE v_kampus_barang CHAR(6);
    DECLARE v_role_admin    VARCHAR(20);
    DECLARE v_kampus_admin  CHAR(6);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    IF p_jenis_identitas NOT IN ('KTP', 'SIM') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pemilik non-mahasiswa wajib menggunakan identitas KTP atau SIM.';
    END IF;

    SELECT status_barang, id_kampus
    INTO v_status_barang, v_kampus_barang
    FROM BARANG_TEMUAN
    WHERE id_barang = p_id_barang
    FOR UPDATE;

    IF v_status_barang IS NULL OR v_status_barang <> 'Tersedia di Posko' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak tersedia untuk diklaim saat ini.';
    END IF;

    SELECT role, id_kampus
    INTO v_role_admin, v_kampus_admin
    FROM PENGGUNA
    WHERE id_pengguna = p_id_admin;

    IF v_role_admin IS NULL OR v_role_admin <> 'AdminKampus' OR v_kampus_admin <> v_kampus_barang THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya Admin Kampus terkait yang berhak menginput klaim non-mahasiswa.';
    END IF;

    INSERT INTO KLAIM (
        kode_klaim, tipe_pengklaim, nama_pengklaim_umum, no_hp_umum,
        jenis_identitas, nomor_identitas, jawaban_pengklaim,
        status_klaim, id_barang, id_pengguna, id_admin_verifikator
    ) VALUES (
        p_kode_klaim, 'UMUM', p_nama_umum, p_no_hp_umum,
        p_jenis_identitas, p_nomor_identitas, p_jawaban,
        'Menunggu Verifikasi', p_id_barang, NULL, p_id_admin
    );

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_terima_titipan_posko` (IN `p_id_serah_terima` CHAR(12), IN `p_id_barang` CHAR(10), IN `p_id_loker` CHAR(8), IN `p_id_admin` CHAR(10), IN `p_foto_bukti` VARCHAR(255), IN `p_catatan` TEXT)   BEGIN
    DECLARE v_status_barang VARCHAR(25);
    DECLARE v_kampus_barang CHAR(6);
    DECLARE v_status_loker  VARCHAR(15);
    DECLARE v_kampus_loker  CHAR(6);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status_barang, id_kampus
    INTO v_status_barang, v_kampus_barang
    FROM BARANG_TEMUAN
    WHERE id_barang = p_id_barang
    FOR UPDATE;

    IF v_status_barang IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang temuan tidak ditemukan.';
    ELSEIF v_status_barang <> 'Menunggu Titip' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang sudah pernah dititipkan atau selesai diproses.';
    END IF;

    SELECT l.status_loker, pk.id_kampus
    INTO v_status_loker, v_kampus_loker
    FROM LOKER l
    JOIN POSKO_KEAMANAN pk ON l.id_posko = pk.id_posko
    WHERE l.id_loker = p_id_loker
    FOR UPDATE;

    IF v_status_loker IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kode loker tidak ditemukan.';
    ELSEIF v_status_loker <> 'Kosong' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Loker sedang terisi. Pilih loker lain yang kosong.';
    ELSEIF v_kampus_loker <> v_kampus_barang THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Loker bukan milik kampus lokasi penemuan barang.';
    END IF;

    -- Tetapkan kode loker pada barang
    UPDATE BARANG_TEMUAN
    SET id_loker = p_id_loker
    WHERE id_barang = p_id_barang;

    -- Catat berita acara Serah Terima Tahap 1 (otomatis memicu Trigger)
    INSERT INTO SERAH_TERIMA (
        id_serah_terima, tahap_serah_terima, foto_bukti,
        catatan_berita_acara, id_barang, id_admin, kode_klaim
    ) VALUES (
        p_id_serah_terima, 'PENITIPAN_KE_POSKO', p_foto_bukti,
        p_catatan, p_id_barang, p_id_admin, NULL
    );

    COMMIT;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_cek_lintas_kampus` (`p_kode_klaim` CHAR(12)) RETURNS VARCHAR(30) CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci READS SQL DATA BEGIN
    DECLARE v_tipe          VARCHAR(15);
    DECLARE v_kampus_asal   CHAR(6);
    DECLARE v_kampus_temuan CHAR(6);

    SELECT kl.tipe_pengklaim, pg.id_kampus, bt.id_kampus
    INTO v_tipe, v_kampus_asal, v_kampus_temuan
    FROM KLAIM kl
    JOIN BARANG_TEMUAN bt ON kl.id_barang   = bt.id_barang
    LEFT JOIN PENGGUNA pg ON kl.id_pengguna = pg.id_pengguna
    WHERE kl.kode_klaim = p_kode_klaim;

    IF v_tipe IS NULL THEN
        RETURN 'Klaim Tidak Ditemukan';
    ELSEIF v_tipe = 'UMUM' THEN
        RETURN 'Non-Mahasiswa (Umum)';
    ELSEIF v_kampus_asal = v_kampus_temuan THEN
        RETURN 'Internal Kampus';
    ELSE
        RETURN 'Lintas Kampus';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_loker_kosong` (`p_id_kampus` CHAR(6)) RETURNS INT READS SQL DATA BEGIN
    DECLARE v_jumlah INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_jumlah
    FROM LOKER l
    JOIN POSKO_KEAMANAN pk ON l.id_posko = pk.id_posko
    WHERE pk.id_kampus = p_id_kampus
      AND l.status_loker = 'Kosong';

    RETURN v_jumlah;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_sisa_hari_retensi` (`p_id_barang` CHAR(10)) RETURNS INT READS SQL DATA BEGIN
    DECLARE v_sisa_hari INT DEFAULT 0;

    SELECT (k.batas_simpan_hari - DATEDIFF(CURDATE(), DATE(bt.waktu_lapor)))
    INTO v_sisa_hari
    FROM BARANG_TEMUAN bt
    JOIN KAMPUS k ON bt.id_kampus = k.id_kampus
    WHERE bt.id_barang = p_id_barang;

    RETURN IFNULL(v_sisa_hari, 0);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id_log` bigint UNSIGNED NOT NULL,
  `jenis_aksi` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan_log` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_log` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_barang` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_aktor` char(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id_log`, `jenis_aksi`, `keterangan_log`, `waktu_log`, `id_barang`, `id_aktor`) VALUES
(1, 'SERAH_TERIMA_TAHAP_1', 'Penitipan ke posko selesai. Catatan: Helm diterima baik oleh Satpam Amikom', '2026-12-28 10:52:35', 'BRG0000001', 'USR0000002'),
(2, 'SERAH_TERIMA_TAHAP_1', 'Penitipan ke posko selesai. Catatan: Dompet diterima lengkap oleh PK4L UGM', '2026-12-28 10:52:35', 'BRG0000002', 'USR0000003'),
(3, 'SERAH_TERIMA_TAHAP_1', 'Penitipan ke posko selesai. Catatan: Tumbler diterima oleh Satpam Amikom', '2026-12-28 10:52:35', 'BRG0000003', 'USR0000002'),
(4, 'PENGAJUAN_KLAIM', 'Klaim baru KLM000000001 diajukan (Tipe: MAHASISWA).', '2026-12-28 10:52:35', 'BRG0000002', 'USR0000004'),
(5, 'KLAIM_DISETUJUI', 'Klaim KLM000000001 disetujui. Menunggu pengambilan fisik di posko.', '2026-12-28 10:52:35', 'BRG0000002', 'USR0000003'),
(6, 'SERAH_TERIMA_TAHAP_2', 'Pengambilan dari posko selesai (Klaim: KLM000000001). Catatan: KTM Universitas Amikom terverifikasi, dompet diserahkan utuh.', '2026-12-28 10:52:35', 'BRG0000002', 'USR0000003'),
(7, 'PENGAJUAN_KLAIM', 'Klaim baru KLM000000002 diajukan (Tipe: UMUM).', '2026-12-28 10:52:35', 'BRG0000001', 'USR0000002'),
(8, 'RETENSI_BARANG', 'Masa simpan berakhir. Kategori \"Dompet & Kartu\" diproses dengan status akhir: Diserahkan ke Instansi.', '2026-12-28 11:11:55', 'BRG0000002', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `barang_temuan`
--

CREATE TABLE `barang_temuan` (
  `id_barang` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori_barang` enum('Dokumen & Identitas','Dompet & Kartu','Elektronik','Aksesoris Kendaraan','Perlengkapan Pribadi','Lainnya') COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi_publik` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_publik` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_asli_admin` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pertanyaan_rahasia` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jawaban_rahasia` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_barang` enum('Menunggu Titip','Tersedia di Posko','Dalam Klaim','Selesai','Dihibahkan','Dimusnahkan','Diserahkan ke Instansi','Diarsipkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu Titip',
  `waktu_lapor` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_kampus` char(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_lokasi` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_loker` char(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_penemu` char(10) COLLATE utf8mb4_unicode_ci NOT NULL
) ;

--
-- Dumping data for table `barang_temuan`
--

INSERT INTO `barang_temuan` (`id_barang`, `nama_barang`, `kategori_barang`, `deskripsi_publik`, `foto_publik`, `foto_asli_admin`, `pertanyaan_rahasia`, `jawaban_rahasia`, `status_barang`, `waktu_lapor`, `id_kampus`, `id_lokasi`, `id_loker`, `id_penemu`) VALUES
('BRG0000001', 'Helm Half-Face Hitam', 'Aksesoris Kendaraan', 'Helm gelap ditemukan di area parkir Gedung 5', 'img/blur_helm01.jpg', 'img/asli_helm01.jpg', 'Apa stiker yang tertempel di belakang helm?', 'Stiker komunitas motor Jogja', 'Dalam Klaim', '2026-12-23 10:52:35', 'KMP001', 'LKS00001', 'LKR00001', 'USR0000004'),
('BRG0000002', 'Dompet Kulit Cokelat', 'Dompet & Kartu', 'Dompet kecil warna gelap ditemukan dekat lobby GSP', 'img/blur_dompet02.jpg', 'img/asli_dompet02.jpg', 'Apa merek dompet dan warna gantungan kecil di resleting?', 'Eiger dengan gantungan biru', 'Diserahkan ke Instansi', '2026-12-26 10:52:35', 'KMP002', 'LKS00002', 'LKR00003', 'USR0000005'),
('BRG0000003', 'Tumbler Stainless Hitam', 'Perlengkapan Pribadi', 'Botol minum gelap tertinggal di ruang kelas Gedung 5', 'img/blur_tumbler03.jpg', 'img/asli_tumbler03.jpg', 'Ada tulisan nama apa di bagian bawah botol?', 'Inisial N.A. warna putih', 'Tersedia di Posko', '2026-12-27 10:52:35', 'KMP001', 'LKS00001', 'LKR00002', 'USR0000004');

--
-- Triggers `barang_temuan`
--
DELIMITER $$
CREATE TRIGGER `trg_after_update_retensi_barang` AFTER UPDATE ON `barang_temuan` FOR EACH ROW BEGIN
    IF OLD.status_barang <> NEW.status_barang
       AND NEW.status_barang IN ('Dihibahkan', 'Dimusnahkan', 'Diserahkan ke Instansi', 'Diarsipkan') THEN

        IF NEW.id_loker IS NOT NULL THEN
            UPDATE LOKER
            SET status_loker = 'Kosong'
            WHERE id_loker = NEW.id_loker;
        END IF;

        INSERT INTO AUDIT_LOG (jenis_aksi, keterangan_log, id_barang, id_aktor)
        VALUES (
            'RETENSI_BARANG',
            CONCAT(
                'Masa simpan berakhir. Kategori "', NEW.kategori_barang,
                '" diproses dengan status akhir: ', NEW.status_barang, '.'
            ),
            NEW.id_barang,
            NULL
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `gedung_lokasi`
--

CREATE TABLE `gedung_lokasi` (
  `id_lokasi` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_gedung` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lantai_zona` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kampus` char(6) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gedung_lokasi`
--

INSERT INTO `gedung_lokasi` (`id_lokasi`, `nama_gedung`, `lantai_zona`, `id_kampus`) VALUES
('LKS00001', 'Gedung 5', 'Lantai 2 - Ruang 5.2.3', 'KMP001'),
('LKS00002', 'Grha Sabha Pramana', 'Lantai 1 - Lobby Utama', 'KMP002');

-- --------------------------------------------------------

--
-- Table structure for table `kampus`
--

CREATE TABLE `kampus` (
  `id_kampus` char(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kampus` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `domain_email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat_kota` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batas_simpan_hari` smallint UNSIGNED NOT NULL DEFAULT '30'
) ;

--
-- Dumping data for table `kampus`
--

INSERT INTO `kampus` (`id_kampus`, `nama_kampus`, `domain_email`, `alamat_kota`, `batas_simpan_hari`) VALUES
('KMP001', 'Universitas Amikom Yogyakarta', 'amikom.ac.id', 'Yogyakarta', 30),
('KMP002', 'Universitas Gadjah Mada', 'ugm.ac.id', 'Yogyakarta', 30),
('KMP003', 'Universitas Negeri Yogyakarta', 'uny.ac.id', 'Yogyakarta', 45);

-- --------------------------------------------------------

--
-- Table structure for table `klaim`
--

CREATE TABLE `klaim` (
  `kode_klaim` char(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_pengklaim` enum('MAHASISWA','UMUM') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_pengklaim_umum` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp_umum` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_identitas` enum('KTM','KTP','SIM') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_identitas` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jawaban_pengklaim` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_klaim` enum('Menunggu Verifikasi','Disetujui','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu Verifikasi',
  `waktu_klaim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_barang` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pengguna` char(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_admin_verifikator` char(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ;

--
-- Dumping data for table `klaim`
--

INSERT INTO `klaim` (`kode_klaim`, `tipe_pengklaim`, `nama_pengklaim_umum`, `no_hp_umum`, `jenis_identitas`, `nomor_identitas`, `jawaban_pengklaim`, `status_klaim`, `waktu_klaim`, `id_barang`, `id_pengguna`, `id_admin_verifikator`) VALUES
('KLM000000001', 'MAHASISWA', NULL, NULL, 'KTM', '25.12.3691', 'Merek Eiger dengan gantungan biru', 'Disetujui', '2026-12-28 10:52:35', 'BRG0000002', 'USR0000004', 'USR0000003'),
('KLM000000002', 'UMUM', 'Agus Santoso (Driver Ojol)', '08560000099', 'KTP', '3404011205950002', 'Ada stiker komunitas motor Jogja di belakang helm', 'Menunggu Verifikasi', '2026-12-28 10:52:35', 'BRG0000001', NULL, 'USR0000002');

--
-- Triggers `klaim`
--
DELIMITER $$
CREATE TRIGGER `trg_after_insert_klaim` AFTER INSERT ON `klaim` FOR EACH ROW BEGIN
    UPDATE BARANG_TEMUAN
    SET status_barang = 'Dalam Klaim'
    WHERE id_barang = NEW.id_barang;

    INSERT INTO AUDIT_LOG (jenis_aksi, keterangan_log, id_barang, id_aktor)
    VALUES (
        'PENGAJUAN_KLAIM',
        CONCAT('Klaim baru ', NEW.kode_klaim, ' diajukan (Tipe: ', NEW.tipe_pengklaim, ').'),
        NEW.id_barang,
        COALESCE(NEW.id_pengguna, NEW.id_admin_verifikator)
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_after_update_klaim` AFTER UPDATE ON `klaim` FOR EACH ROW BEGIN
    IF OLD.status_klaim <> NEW.status_klaim THEN
        IF NEW.status_klaim = 'Ditolak' THEN
            UPDATE BARANG_TEMUAN
            SET status_barang = 'Tersedia di Posko'
            WHERE id_barang = NEW.id_barang;

            INSERT INTO AUDIT_LOG (jenis_aksi, keterangan_log, id_barang, id_aktor)
            VALUES (
                'KLAIM_DITOLAK',
                CONCAT('Klaim ', NEW.kode_klaim, ' ditolak. Status barang dikembalikan ke Tersedia di Posko.'),
                NEW.id_barang,
                NEW.id_admin_verifikator
            );

        ELSEIF NEW.status_klaim = 'Disetujui' THEN
            INSERT INTO AUDIT_LOG (jenis_aksi, keterangan_log, id_barang, id_aktor)
            VALUES (
                'KLAIM_DISETUJUI',
                CONCAT('Klaim ', NEW.kode_klaim, ' disetujui. Menunggu pengambilan fisik di posko.'),
                NEW.id_barang,
                NEW.id_admin_verifikator
            );
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `loker`
--

CREATE TABLE `loker` (
  `id_loker` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_loker` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_loker` enum('Kosong','Terisi') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Kosong',
  `id_posko` char(8) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loker`
--

INSERT INTO `loker` (`id_loker`, `kode_loker`, `status_loker`, `id_posko`) VALUES
('LKR00001', 'A-01', 'Terisi', 'PSK00001'),
('LKR00002', 'A-02', 'Terisi', 'PSK00001'),
('LKR00003', 'G-01', 'Kosong', 'PSK00002');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nim_nip` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('SuperAdmin','AdminKampus','Mahasiswa') COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kampus` char(6) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama_lengkap`, `email`, `nim_nip`, `no_hp`, `role`, `id_kampus`) VALUES
('USR0000001', 'Tim Developer TemuKampus', 'superadmin@temukampus.id', NULL, '08110000001', 'SuperAdmin', NULL),
('USR0000002', 'Bapak Budi (Satpam)', 'posko@amikom.ac.id', 'NIP-AMK-01', '08120000002', 'AdminKampus', 'KMP001'),
('USR0000003', 'Ibu Sari (Keamanan)', 'posko@ugm.ac.id', 'NIP-UGM-01', '08120000003', 'AdminKampus', 'KMP002'),
('USR0000004', 'Yulianda Laia', 'yulianda@students.amikom.ac.id', '25.12.3691', '08130000004', 'Mahasiswa', 'KMP001'),
('USR0000005', 'Raka Pratama', 'raka@mail.ugm.ac.id', '24.51.1022', '08130000005', 'Mahasiswa', 'KMP002');

-- --------------------------------------------------------

--
-- Table structure for table `pengumuman_hilang`
--

CREATE TABLE `pengumuman_hilang` (
  `id_pengumuman` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori_barang` enum('Dokumen & Identitas','Dompet & Kartu','Elektronik','Aksesoris Kendaraan','Perlengkapan Pribadi','Lainnya') COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi_detail` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_jelas` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `perkiraan_waktu_hilang` datetime NOT NULL,
  `nama_pelapor_umum` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kontak_pelapor` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_pengumuman` enum('Dicari','Sudah Ditemukan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Dicari',
  `waktu_posting` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_kampus` char(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_lokasi` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pengguna` char(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ;

--
-- Dumping data for table `pengumuman_hilang`
--

INSERT INTO `pengumuman_hilang` (`id_pengumuman`, `nama_barang`, `kategori_barang`, `deskripsi_detail`, `foto_jelas`, `perkiraan_waktu_hilang`, `nama_pelapor_umum`, `kontak_pelapor`, `status_pengumuman`, `waktu_posting`, `id_kampus`, `id_lokasi`, `id_pengguna`) VALUES
('PNG0000001', 'Flashdisk Sandisk 32GB', 'Elektronik', 'Sandisk Cruzer Blade warna merah-hitam bertali gantungan kuning, terakhir dipakai di Ruang 5.2.3.', 'img/jelas_flashdisk01.jpg', '2026-12-26 10:52:35', NULL, '08130000004', 'Dicari', '2026-12-28 10:52:35', 'KMP001', 'LKS00001', 'USR0000004');

-- --------------------------------------------------------

--
-- Table structure for table `posko_keamanan`
--

CREATE TABLE `posko_keamanan` (
  `id_posko` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_posko` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kampus` char(6) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `posko_keamanan`
--

INSERT INTO `posko_keamanan` (`id_posko`, `nama_posko`, `id_kampus`) VALUES
('PSK00001', 'Posko Keamanan Basement Gedung 5', 'KMP001'),
('PSK00002', 'Posko PK4L Grha Sabha Pramana', 'KMP002');

-- --------------------------------------------------------

--
-- Table structure for table `serah_terima`
--

CREATE TABLE `serah_terima` (
  `id_serah_terima` char(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahap_serah_terima` enum('PENITIPAN_KE_POSKO','PENGAMBILAN_DARI_POSKO') COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_serah_terima` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `foto_bukti` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_berita_acara` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_barang` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_klaim` char(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ;

--
-- Dumping data for table `serah_terima`
--

INSERT INTO `serah_terima` (`id_serah_terima`, `tahap_serah_terima`, `waktu_serah_terima`, `foto_bukti`, `catatan_berita_acara`, `id_barang`, `id_admin`, `kode_klaim`) VALUES
('SRH000000001', 'PENITIPAN_KE_POSKO', '2026-12-28 10:52:35', 'img/st1_001.jpg', 'Helm diterima baik oleh Satpam Amikom', 'BRG0000001', 'USR0000002', NULL),
('SRH000000002', 'PENITIPAN_KE_POSKO', '2026-12-28 10:52:35', 'img/st1_002.jpg', 'Dompet diterima lengkap oleh PK4L UGM', 'BRG0000002', 'USR0000003', NULL),
('SRH000000003', 'PENITIPAN_KE_POSKO', '2026-12-28 10:52:35', 'img/st1_003.jpg', 'Tumbler diterima oleh Satpam Amikom', 'BRG0000003', 'USR0000002', NULL),
('SRH000000004', 'PENGAMBILAN_DARI_POSKO', '2026-12-28 10:52:35', 'img/st2_001.jpg', 'KTM Universitas Amikom terverifikasi, dompet diserahkan utuh.', 'BRG0000002', 'USR0000003', 'KLM000000001');

--
-- Triggers `serah_terima`
--
DELIMITER $$
CREATE TRIGGER `trg_after_insert_serah_terima` AFTER INSERT ON `serah_terima` FOR EACH ROW BEGIN
    DECLARE v_id_loker CHAR(8);

    SELECT id_loker INTO v_id_loker
    FROM BARANG_TEMUAN
    WHERE id_barang = NEW.id_barang;

    IF NEW.tahap_serah_terima = 'PENITIPAN_KE_POSKO' THEN
        UPDATE BARANG_TEMUAN
        SET status_barang = 'Tersedia di Posko'
        WHERE id_barang = NEW.id_barang;

        IF v_id_loker IS NOT NULL THEN
            UPDATE LOKER SET status_loker = 'Terisi' WHERE id_loker = v_id_loker;
        END IF;

        INSERT INTO AUDIT_LOG (jenis_aksi, keterangan_log, id_barang, id_aktor)
        VALUES (
            'SERAH_TERIMA_TAHAP_1',
            CONCAT('Penitipan ke posko selesai. Catatan: ', NEW.catatan_berita_acara),
            NEW.id_barang,
            NEW.id_admin
        );

    ELSEIF NEW.tahap_serah_terima = 'PENGAMBILAN_DARI_POSKO' THEN
        UPDATE BARANG_TEMUAN
        SET status_barang = 'Selesai'
        WHERE id_barang = NEW.id_barang;

        IF v_id_loker IS NOT NULL THEN
            UPDATE LOKER SET status_loker = 'Kosong' WHERE id_loker = v_id_loker;
        END IF;

        INSERT INTO AUDIT_LOG (jenis_aksi, keterangan_log, id_barang, id_aktor)
        VALUES (
            'SERAH_TERIMA_TAHAP_2',
            CONCAT('Pengambilan dari posko selesai (Klaim: ', NEW.kode_klaim, '). Catatan: ', NEW.catatan_berita_acara),
            NEW.id_barang,
            NEW.id_admin
        );
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_before_insert_serah_terima` BEFORE INSERT ON `serah_terima` FOR EACH ROW BEGIN
    DECLARE v_role_admin    VARCHAR(20);
    DECLARE v_kampus_admin  CHAR(6);
    DECLARE v_kampus_barang CHAR(6);
    DECLARE v_status_klaim  VARCHAR(25);
    DECLARE v_barang_klaim  CHAR(10);

    SELECT role, id_kampus INTO v_role_admin, v_kampus_admin
    FROM PENGGUNA WHERE id_pengguna = NEW.id_admin;

    SELECT id_kampus INTO v_kampus_barang
    FROM BARANG_TEMUAN WHERE id_barang = NEW.id_barang;

    IF v_role_admin IS NULL OR v_role_admin <> 'AdminKampus' OR v_kampus_admin <> v_kampus_barang THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Akses ditolak: Serah terima hanya dapat diproses Admin Kampus terkait.';
    END IF;

    IF NEW.tahap_serah_terima = 'PENGAMBILAN_DARI_POSKO' THEN
        SELECT status_klaim, id_barang INTO v_status_klaim, v_barang_klaim
        FROM KLAIM WHERE kode_klaim = NEW.kode_klaim;

        IF v_status_klaim IS NULL OR v_status_klaim <> 'Disetujui' OR v_barang_klaim <> NEW.id_barang THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Pengambilan ditolak: Kode klaim tidak cocok atau belum berstatus Disetujui.';
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_katalog_temuan_publik`
-- (See below for the actual view)
--
CREATE TABLE `v_katalog_temuan_publik` (
`id_barang` char(10)
,`id_kampus` char(6)
,`nama_kampus` varchar(150)
,`nama_barang` varchar(120)
,`kategori_barang` enum('Dokumen & Identitas','Dompet & Kartu','Elektronik','Aksesoris Kendaraan','Perlengkapan Pribadi','Lainnya')
,`deskripsi_publik` varchar(255)
,`foto_publik` varchar(255)
,`pertanyaan_rahasia` varchar(255)
,`status_barang` enum('Menunggu Titip','Tersedia di Posko','Dalam Klaim','Selesai','Dihibahkan','Dimusnahkan','Diserahkan ke Instansi','Diarsipkan')
,`waktu_lapor` datetime
,`nama_gedung` varchar(100)
,`lantai_zona` varchar(60)
,`nama_posko` varchar(100)
,`kode_loker` varchar(15)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_monitoring_klaim_admin`
-- (See below for the actual view)
--
CREATE TABLE `v_monitoring_klaim_admin` (
`kode_klaim` char(12)
,`waktu_klaim` datetime
,`tipe_pengklaim` enum('MAHASISWA','UMUM')
,`nama_pengklaim` varchar(120)
,`asal_instansi_pengklaim` varchar(150)
,`jenis_identitas` enum('KTM','KTP','SIM')
,`nomor_identitas` varchar(30)
,`id_barang` char(10)
,`nama_barang` varchar(120)
,`kampus_lokasi_barang` varchar(150)
,`foto_asli_admin` varchar(255)
,`pertanyaan_rahasia` varchar(255)
,`jawaban_rahasia` varchar(255)
,`jawaban_pengklaim` text
,`status_klaim` enum('Menunggu Verifikasi','Disetujui','Ditolak')
,`admin_verifikator` varchar(120)
,`kode_berita_acara_ambil` char(12)
,`waktu_diambil` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_papan_pengumuman_hilang`
-- (See below for the actual view)
--
CREATE TABLE `v_papan_pengumuman_hilang` (
`id_pengumuman` char(10)
,`id_kampus` char(6)
,`nama_kampus` varchar(150)
,`nama_barang` varchar(120)
,`kategori_barang` enum('Dokumen & Identitas','Dompet & Kartu','Elektronik','Aksesoris Kendaraan','Perlengkapan Pribadi','Lainnya')
,`deskripsi_detail` text
,`foto_jelas` varchar(255)
,`perkiraan_waktu_hilang` datetime
,`nama_gedung` varchar(100)
,`lantai_zona` varchar(60)
,`tipe_pelapor` varchar(9)
,`nama_pelapor` varchar(120)
,`kontak_pelapor` varchar(30)
,`status_pengumuman` enum('Dicari','Sudah Ditemukan')
,`waktu_posting` datetime
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_audit_aktor` (`id_aktor`),
  ADD KEY `idx_audit_barang_waktu` (`id_barang`,`waktu_log`);

--
-- Indexes for table `barang_temuan`
--
ALTER TABLE `barang_temuan`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `fk_bt_lokasi` (`id_lokasi`),
  ADD KEY `fk_bt_loker` (`id_loker`),
  ADD KEY `fk_bt_penemu` (`id_penemu`),
  ADD KEY `idx_bt_kampus_status` (`id_kampus`,`status_barang`,`waktu_lapor`),
  ADD KEY `idx_bt_kategori` (`id_kampus`,`kategori_barang`);
ALTER TABLE `barang_temuan` ADD FULLTEXT KEY `ft_bt_pencarian` (`nama_barang`,`deskripsi_publik`);

--
-- Indexes for table `gedung_lokasi`
--
ALTER TABLE `gedung_lokasi`
  ADD PRIMARY KEY (`id_lokasi`),
  ADD UNIQUE KEY `uq_lokasi_per_kampus` (`id_kampus`,`nama_gedung`,`lantai_zona`);

--
-- Indexes for table `kampus`
--
ALTER TABLE `kampus`
  ADD PRIMARY KEY (`id_kampus`),
  ADD UNIQUE KEY `uq_kampus_nama` (`nama_kampus`),
  ADD UNIQUE KEY `uq_kampus_domain` (`domain_email`);

--
-- Indexes for table `klaim`
--
ALTER TABLE `klaim`
  ADD PRIMARY KEY (`kode_klaim`),
  ADD KEY `fk_klaim_pengguna` (`id_pengguna`),
  ADD KEY `fk_klaim_admin` (`id_admin_verifikator`),
  ADD KEY `idx_klaim_barang_status` (`id_barang`,`status_klaim`);

--
-- Indexes for table `loker`
--
ALTER TABLE `loker`
  ADD PRIMARY KEY (`id_loker`),
  ADD UNIQUE KEY `uq_kode_loker_posko` (`id_posko`,`kode_loker`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uq_pengguna_email` (`email`),
  ADD UNIQUE KEY `uq_pengguna_nim_nip` (`nim_nip`),
  ADD KEY `fk_pengguna_kampus` (`id_kampus`);

--
-- Indexes for table `pengumuman_hilang`
--
ALTER TABLE `pengumuman_hilang`
  ADD PRIMARY KEY (`id_pengumuman`),
  ADD KEY `fk_ph_lokasi` (`id_lokasi`),
  ADD KEY `fk_ph_pengguna` (`id_pengguna`),
  ADD KEY `idx_ph_kampus_status` (`id_kampus`,`status_pengumuman`,`waktu_posting`);
ALTER TABLE `pengumuman_hilang` ADD FULLTEXT KEY `ft_ph_pencarian` (`nama_barang`,`deskripsi_detail`);

--
-- Indexes for table `posko_keamanan`
--
ALTER TABLE `posko_keamanan`
  ADD PRIMARY KEY (`id_posko`),
  ADD UNIQUE KEY `uq_posko_per_kampus` (`id_kampus`,`nama_posko`);

--
-- Indexes for table `serah_terima`
--
ALTER TABLE `serah_terima`
  ADD PRIMARY KEY (`id_serah_terima`),
  ADD UNIQUE KEY `uq_st_barang_tahap` (`id_barang`,`tahap_serah_terima`),
  ADD UNIQUE KEY `uq_st_kode_klaim` (`kode_klaim`),
  ADD KEY `fk_st_admin` (`id_admin`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id_log` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

-- --------------------------------------------------------

--
-- Structure for view `v_katalog_temuan_publik`
--
DROP TABLE IF EXISTS `v_katalog_temuan_publik`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_katalog_temuan_publik`  AS SELECT `bt`.`id_barang` AS `id_barang`, `bt`.`id_kampus` AS `id_kampus`, `k`.`nama_kampus` AS `nama_kampus`, `bt`.`nama_barang` AS `nama_barang`, `bt`.`kategori_barang` AS `kategori_barang`, `bt`.`deskripsi_publik` AS `deskripsi_publik`, `bt`.`foto_publik` AS `foto_publik`, `bt`.`pertanyaan_rahasia` AS `pertanyaan_rahasia`, `bt`.`status_barang` AS `status_barang`, `bt`.`waktu_lapor` AS `waktu_lapor`, `gl`.`nama_gedung` AS `nama_gedung`, `gl`.`lantai_zona` AS `lantai_zona`, `pk`.`nama_posko` AS `nama_posko`, `lk`.`kode_loker` AS `kode_loker` FROM ((((`barang_temuan` `bt` join `kampus` `k` on((`bt`.`id_kampus` = `k`.`id_kampus`))) join `gedung_lokasi` `gl` on((`bt`.`id_lokasi` = `gl`.`id_lokasi`))) left join `loker` `lk` on((`bt`.`id_loker` = `lk`.`id_loker`))) left join `posko_keamanan` `pk` on((`lk`.`id_posko` = `pk`.`id_posko`))) WHERE (`bt`.`status_barang` = 'Tersedia di Posko') ;

-- --------------------------------------------------------

--
-- Structure for view `v_monitoring_klaim_admin`
--
DROP TABLE IF EXISTS `v_monitoring_klaim_admin`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_monitoring_klaim_admin`  AS SELECT `kl`.`kode_klaim` AS `kode_klaim`, `kl`.`waktu_klaim` AS `waktu_klaim`, `kl`.`tipe_pengklaim` AS `tipe_pengklaim`, coalesce(`pg`.`nama_lengkap`,`kl`.`nama_pengklaim_umum`) AS `nama_pengklaim`, coalesce(`km_pg`.`nama_kampus`,'Non-Mahasiswa / Umum') AS `asal_instansi_pengklaim`, `kl`.`jenis_identitas` AS `jenis_identitas`, `kl`.`nomor_identitas` AS `nomor_identitas`, `bt`.`id_barang` AS `id_barang`, `bt`.`nama_barang` AS `nama_barang`, `km_bt`.`nama_kampus` AS `kampus_lokasi_barang`, `bt`.`foto_asli_admin` AS `foto_asli_admin`, `bt`.`pertanyaan_rahasia` AS `pertanyaan_rahasia`, `bt`.`jawaban_rahasia` AS `jawaban_rahasia`, `kl`.`jawaban_pengklaim` AS `jawaban_pengklaim`, `kl`.`status_klaim` AS `status_klaim`, `adm`.`nama_lengkap` AS `admin_verifikator`, `st`.`id_serah_terima` AS `kode_berita_acara_ambil`, `st`.`waktu_serah_terima` AS `waktu_diambil` FROM ((((((`klaim` `kl` join `barang_temuan` `bt` on((`kl`.`id_barang` = `bt`.`id_barang`))) join `kampus` `km_bt` on((`bt`.`id_kampus` = `km_bt`.`id_kampus`))) left join `pengguna` `pg` on((`kl`.`id_pengguna` = `pg`.`id_pengguna`))) left join `kampus` `km_pg` on((`pg`.`id_kampus` = `km_pg`.`id_kampus`))) left join `pengguna` `adm` on((`kl`.`id_admin_verifikator` = `adm`.`id_pengguna`))) left join `serah_terima` `st` on((`kl`.`kode_klaim` = `st`.`kode_klaim`))) ;

-- --------------------------------------------------------

--
-- Structure for view `v_papan_pengumuman_hilang`
--
DROP TABLE IF EXISTS `v_papan_pengumuman_hilang`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_papan_pengumuman_hilang`  AS SELECT `ph`.`id_pengumuman` AS `id_pengumuman`, `ph`.`id_kampus` AS `id_kampus`, `k`.`nama_kampus` AS `nama_kampus`, `ph`.`nama_barang` AS `nama_barang`, `ph`.`kategori_barang` AS `kategori_barang`, `ph`.`deskripsi_detail` AS `deskripsi_detail`, `ph`.`foto_jelas` AS `foto_jelas`, `ph`.`perkiraan_waktu_hilang` AS `perkiraan_waktu_hilang`, `gl`.`nama_gedung` AS `nama_gedung`, `gl`.`lantai_zona` AS `lantai_zona`, (case when (`ph`.`id_pengguna` is not null) then 'Mahasiswa' else 'Umum' end) AS `tipe_pelapor`, coalesce(`pg`.`nama_lengkap`,`ph`.`nama_pelapor_umum`) AS `nama_pelapor`, `ph`.`kontak_pelapor` AS `kontak_pelapor`, `ph`.`status_pengumuman` AS `status_pengumuman`, `ph`.`waktu_posting` AS `waktu_posting` FROM (((`pengumuman_hilang` `ph` join `kampus` `k` on((`ph`.`id_kampus` = `k`.`id_kampus`))) join `gedung_lokasi` `gl` on((`ph`.`id_lokasi` = `gl`.`id_lokasi`))) left join `pengguna` `pg` on((`ph`.`id_pengguna` = `pg`.`id_pengguna`))) WHERE (`ph`.`status_pengumuman` = 'Dicari') ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_aktor` FOREIGN KEY (`id_aktor`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_audit_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang_temuan` (`id_barang`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `barang_temuan`
--
ALTER TABLE `barang_temuan`
  ADD CONSTRAINT `fk_bt_kampus` FOREIGN KEY (`id_kampus`) REFERENCES `kampus` (`id_kampus`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_bt_lokasi` FOREIGN KEY (`id_lokasi`) REFERENCES `gedung_lokasi` (`id_lokasi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_bt_loker` FOREIGN KEY (`id_loker`) REFERENCES `loker` (`id_loker`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_bt_penemu` FOREIGN KEY (`id_penemu`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `gedung_lokasi`
--
ALTER TABLE `gedung_lokasi`
  ADD CONSTRAINT `fk_lokasi_kampus` FOREIGN KEY (`id_kampus`) REFERENCES `kampus` (`id_kampus`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `klaim`
--
ALTER TABLE `klaim`
  ADD CONSTRAINT `fk_klaim_admin` FOREIGN KEY (`id_admin_verifikator`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_klaim_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang_temuan` (`id_barang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_klaim_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `loker`
--
ALTER TABLE `loker`
  ADD CONSTRAINT `fk_loker_posko` FOREIGN KEY (`id_posko`) REFERENCES `posko_keamanan` (`id_posko`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD CONSTRAINT `fk_pengguna_kampus` FOREIGN KEY (`id_kampus`) REFERENCES `kampus` (`id_kampus`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `pengumuman_hilang`
--
ALTER TABLE `pengumuman_hilang`
  ADD CONSTRAINT `fk_ph_kampus` FOREIGN KEY (`id_kampus`) REFERENCES `kampus` (`id_kampus`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_ph_lokasi` FOREIGN KEY (`id_lokasi`) REFERENCES `gedung_lokasi` (`id_lokasi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_ph_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `posko_keamanan`
--
ALTER TABLE `posko_keamanan`
  ADD CONSTRAINT `fk_posko_kampus` FOREIGN KEY (`id_kampus`) REFERENCES `kampus` (`id_kampus`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `serah_terima`
--
ALTER TABLE `serah_terima`
  ADD CONSTRAINT `fk_st_admin` FOREIGN KEY (`id_admin`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_st_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang_temuan` (`id_barang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_st_klaim` FOREIGN KEY (`kode_klaim`) REFERENCES `klaim` (`kode_klaim`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
