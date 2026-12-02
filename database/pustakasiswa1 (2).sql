-- =====================================================================
--  PustakaSiswa - Sistem Manajemen Perpustakaan & E-Catalog Buku Digital
--  SMKN 1 Depok | XI PPLG 1
--  Database : MySQL / MariaDB  (InnoDB, utf8mb4)
--  Sesuai   : Kamus Data & ERD (Laporan Tahap 1 - System & Database Design)
--
--  Cara import:
--    phpMyAdmin  -> tab "Import" -> pilih file ini -> Go
--    atau CLI    -> mysql -u root -p < pustakasiswa.sql
--
--  Akun demo (password di-hash dengan password_hash / bcrypt):
--    petugas1  / petugas123   (petugas)
--    petugas2  / petugas123   (petugas)
--    siswa1..4 / siswa123     (anggota)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `pustakasiswa1`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pustakasiswa`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `denda`;
DROP TABLE IF EXISTS `pengembalian`;
DROP TABLE IF EXISTS `detail_peminjaman`;
DROP TABLE IF EXISTS `peminjaman`;
DROP TABLE IF EXISTS `buku`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `anggota`;
DROP TABLE IF EXISTS `petugas`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. petugas
-- ---------------------------------------------------------------------
CREATE TABLE `petugas` (
  `id_petugas`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`          VARCHAR(100) NOT NULL,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_petugas`),
  UNIQUE KEY `uq_petugas_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. anggota
-- ---------------------------------------------------------------------
CREATE TABLE `anggota` (
  `id_anggota`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`          VARCHAR(100) NOT NULL,
  `kelas`         VARCHAR(20)  NOT NULL,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_anggota`),
  UNIQUE KEY `uq_anggota_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. kategori
-- ---------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id_kategori`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(50)  NOT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. buku   (kategori 1 --- N buku)
-- ---------------------------------------------------------------------
CREATE TABLE `buku` (
  `id_buku`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_kategori`  INT UNSIGNED NOT NULL,
  `judul`        VARCHAR(150) NOT NULL,
  `penulis`      VARCHAR(100) NOT NULL,
  `penerbit`     VARCHAR(100) NOT NULL,
  `tahun_terbit` YEAR         NOT NULL,
  `stok`         INT UNSIGNED NOT NULL DEFAULT 0,
  `lokasi_rak`   VARCHAR(50)  NOT NULL,
  PRIMARY KEY (`id_buku`),
  KEY `idx_buku_kategori` (`id_kategori`),
  KEY `idx_buku_judul` (`judul`),
  CONSTRAINT `fk_buku_kategori` FOREIGN KEY (`id_kategori`)
    REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. peminjaman  (petugas 1 --- N peminjaman N --- 1 anggota)
-- ---------------------------------------------------------------------
CREATE TABLE `peminjaman` (
  `id_peminjaman`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_anggota`          INT UNSIGNED NOT NULL,
  `id_petugas`          INT UNSIGNED NOT NULL,
  `tanggal_pinjam`      DATE NOT NULL,
  `tanggal_jatuh_tempo` DATE NOT NULL,
  `status`              ENUM('dipinjam','kembali','terlambat') NOT NULL DEFAULT 'dipinjam',
  PRIMARY KEY (`id_peminjaman`),
  KEY `idx_pinjam_anggota` (`id_anggota`),
  KEY `idx_pinjam_petugas` (`id_petugas`),
  KEY `idx_pinjam_status`  (`status`, `tanggal_jatuh_tempo`),
  CONSTRAINT `fk_pinjam_anggota` FOREIGN KEY (`id_anggota`)
    REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pinjam_petugas` FOREIGN KEY (`id_petugas`)
    REFERENCES `petugas` (`id_petugas`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_pinjam_tanggal` CHECK (`tanggal_jatuh_tempo` >= `tanggal_pinjam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. detail_peminjaman  (peminjaman 1 --- N detail N --- 1 buku)
-- ---------------------------------------------------------------------
CREATE TABLE `detail_peminjaman` (
  `id_detail`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_peminjaman` INT UNSIGNED NOT NULL,
  `id_buku`       INT UNSIGNED NOT NULL,
  `jumlah`        INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_detail`),
  UNIQUE KEY `uq_detail_pinjam_buku` (`id_peminjaman`, `id_buku`),
  KEY `idx_detail_buku` (`id_buku`),
  CONSTRAINT `fk_detail_peminjaman` FOREIGN KEY (`id_peminjaman`)
    REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_detail_buku` FOREIGN KEY (`id_buku`)
    REFERENCES `buku` (`id_buku`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_detail_jumlah` CHECK (`jumlah` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. pengembalian  (peminjaman 1 --- 0..1 pengembalian)
-- ---------------------------------------------------------------------
CREATE TABLE `pengembalian` (
  `id_pengembalian` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_peminjaman`   INT UNSIGNED NOT NULL,
  `tanggal_kembali` DATE NOT NULL,
  `kondisi_buku`    ENUM('baik','rusak','hilang') NOT NULL DEFAULT 'baik',
  PRIMARY KEY (`id_pengembalian`),
  UNIQUE KEY `uq_kembali_peminjaman` (`id_peminjaman`),
  CONSTRAINT `fk_kembali_peminjaman` FOREIGN KEY (`id_peminjaman`)
    REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. denda  (peminjaman 1 --- 0..1 denda)
-- ---------------------------------------------------------------------
CREATE TABLE `denda` (
  `id_denda`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_peminjaman` INT UNSIGNED NOT NULL,
  `jumlah_denda`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status_bayar`  ENUM('belum','lunas') NOT NULL DEFAULT 'belum',
  PRIMARY KEY (`id_denda`),
  UNIQUE KEY `uq_denda_peminjaman` (`id_peminjaman`),
  KEY `idx_denda_status` (`status_bayar`),
  CONSTRAINT `fk_denda_peminjaman` FOREIGN KEY (`id_peminjaman`)
    REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  DATA AWAL (SEEDER)
-- =====================================================================

INSERT INTO `petugas` (`id_petugas`, `nama`, `username`, `password_hash`) VALUES
(1, 'Petugas Dua',  'petugas2', '$2y$10$LXsn11ZK2G.3vZiL8LWLyOdyhk5/2Kt/kFMfBTv989xrSGUgPPlHq'),
(2, 'Petugas Satu', 'petugas1', '$2y$10$LXsn11ZK2G.3vZiL8LWLyOdyhk5/2Kt/kFMfBTv989xrSGUgPPlHq');

INSERT INTO `anggota` (`id_anggota`, `nama`, `kelas`, `username`, `password_hash`) VALUES
(1, 'Ahmad Rizky Pratama', 'XI PPLG 1', 'siswa1', '$2y$10$fIEZFKsT1TSYd1BsbZMlue4sJQFaqLdN/TFDRAKdb301St/7CZh3S'),
(2, 'Nadia Putri Lestari', 'XI PPLG 1', 'siswa2', '$2y$10$fIEZFKsT1TSYd1BsbZMlue4sJQFaqLdN/TFDRAKdb301St/7CZh3S'),
(3, 'Dimas Aditya',        'XI PPLG 2', 'siswa3', '$2y$10$fIEZFKsT1TSYd1BsbZMlue4sJQFaqLdN/TFDRAKdb301St/7CZh3S'),
(4, 'Sinta Maharani',      'X TKJ 1',   'siswa4', '$2y$10$fIEZFKsT1TSYd1BsbZMlue4sJQFaqLdN/TFDRAKdb301St/7CZh3S');

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Pemrograman'),
(2, 'Jaringan & Sistem'),
(3, 'Desain & Multimedia'),
(4, 'Novel & Sastra'),
(5, 'Sains & Teknologi'),
(6, 'Pengembangan Diri');

INSERT INTO `buku` (`id_buku`, `id_kategori`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `stok`, `lokasi_rak`) VALUES
(1,  1, 'Belajar PHP & MySQL untuk Pemula',           'Budi Raharjo',        'Informatika',       2021, 4, 'Rak A-01'),
(2,  1, 'JavaScript Modern: Dari Dasar hingga Mahir', 'Andi Wijaya',         'Elex Media',        2022, 3, 'Rak A-01'),
(3,  1, 'Pemrograman Web dengan HTML5 & CSS3',        'Rosa Ariani Sukamto', 'Informatika',       2020, 5, 'Rak A-02'),
(4,  1, 'Algoritma & Struktur Data dengan Python',    'Rinaldi Munir',       'Informatika',       2019, 2, 'Rak A-02'),
(5,  2, 'Dasar Jaringan Komputer',                    'Onno W. Purbo',       'Andi Offset',       2018, 3, 'Rak B-01'),
(6,  2, 'Administrasi Server Linux',                  'Sulistyo Basuki',     'Jasakom',           2020, 2, 'Rak B-01'),
(7,  2, 'Keamanan Jaringan untuk SMK',                'Dedi Setiawan',       'Erlangga',          2021, 3, 'Rak B-02'),
(8,  3, 'Desain Grafis dengan Figma',                 'Maya Kusuma',         'Elex Media',        2023, 4, 'Rak C-01'),
(9,  3, 'Dasar-Dasar Animasi Digital',                'Fajar Nugroho',       'Andi Offset',       2019, 2, 'Rak C-01'),
(10, 3, 'Fotografi & Videografi untuk Pemula',        'Rizal Firmansyah',    'Gramedia',          2020, 3, 'Rak C-02'),
(11, 4, 'Laskar Pelangi',                             'Andrea Hirata',       'Bentang Pustaka',   2005, 5, 'Rak D-01'),
(12, 4, 'Bumi Manusia',                               'Pramoedya Ananta Toer','Lentera Dipantara', 1980, 3, 'Rak D-01'),
(13, 4, 'Negeri 5 Menara',                            'Ahmad Fuadi',         'Gramedia',          2009, 4, 'Rak D-02'),
(14, 4, 'Dilan 1990',                                 'Pidi Baiq',           'Pastel Books',      2014, 4, 'Rak D-02'),
(15, 5, 'Ensiklopedia Sains Populer',                 'Tim Penyusun',        'Erlangga',          2018, 2, 'Rak E-01'),
(16, 5, 'Kecerdasan Buatan: Pengantar untuk Pelajar', 'Hendra Saputra',      'Informatika',       2024, 3, 'Rak E-01'),
(17, 5, 'Internet of Things dengan Arduino',          'Agus Kurniawan',      'Andi Offset',       2022, 2, 'Rak E-02'),
(18, 6, 'Atomic Habits (Edisi Indonesia)',            'James Clear',         'Gramedia',          2019, 4, 'Rak F-01'),
(19, 6, 'Seni Berbicara di Depan Umum',               'Dale Carnegie',       'Gramedia',          2017, 3, 'Rak F-01'),
(20, 6, 'Etos Kerja Profesional Lulusan SMK',         'Siti Nurhayati',      'Erlangga',          2021, 5, 'Rak F-02');

-- Transaksi contoh (tanggal relatif terhadap hari ini supaya demo selalu relevan)
INSERT INTO `peminjaman` (`id_peminjaman`, `id_anggota`, `id_petugas`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `status`) VALUES
(1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 5  DAY), 'terlambat'),
(2, 2, 2, DATE_SUB(CURDATE(), INTERVAL 3  DAY), DATE_ADD(CURDATE(), INTERVAL 4  DAY), 'dipinjam'),
(3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'kembali'),
(4, 3, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 23 DAY), 'kembali'),
(5, 2, 2, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 33 DAY), 'kembali');

INSERT INTO `detail_peminjaman` (`id_detail`, `id_peminjaman`, `id_buku`, `jumlah`) VALUES
(1, 1, 1,  1),
(2, 2, 3,  1),
(3, 2, 5,  1),
(4, 3, 14, 1),
(5, 4, 11, 1),
(6, 5, 7,  1);

INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `tanggal_kembali`, `kondisi_buku`) VALUES
(1, 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'baik'),
(2, 4, DATE_SUB(CURDATE(), INTERVAL 23 DAY), 'baik'),
(3, 5, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'rusak');

-- Tarif contoh: Rp1.000/hari/buku (+ Rp20.000 jika buku rusak)
INSERT INTO `denda` (`id_denda`, `id_peminjaman`, `jumlah_denda`, `status_bayar`) VALUES
(1, 3, 3000.00,  'belum'),
(2, 5, 23000.00, 'lunas');
