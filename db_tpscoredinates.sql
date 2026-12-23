-- ============================================================================
-- TPScoredinates
-- Mapping Waste, Defining Coordinates.
-- Geospatial Waste Information System | Kota Banjarmasin, Kalimantan Selatan
-- Database: `db_tpscoredinates`
-- Kompatibel dengan MariaDB 10.x (XAMPP) & MySQL 5.7/8.x (Laragon)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Bersihkan tabel lama jika impor ulang (urutan memperhatikan foreign key)
DROP TABLE IF EXISTS `objek_spasial`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. Tabel users (Autentikasi Admin & Profil Mahasiswa Pengembang)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'admin',
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `nim` VARCHAR(30) NOT NULL,
  `prodi` VARCHAR(100) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel kategori (Master Kategori Fasilitas & Warna Peta)
-- ----------------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `tipe_default` ENUM('marker','circle','polygon') NOT NULL DEFAULT 'marker',
  `warna_hex` VARCHAR(7) NOT NULL DEFAULT '#2855d9',
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel objek_spasial (Single Source of Truth: Marker, Circle, Polygon)
-- ----------------------------------------------------------------------------
CREATE TABLE `objek_spasial` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kategori_id` INT NOT NULL,
  `nama_objek` VARCHAR(150) NOT NULL,
  `kecamatan` VARCHAR(60) NOT NULL,
  `alamat` TEXT DEFAULT NULL,
  `status_kepenuhan` ENUM('normal','hampir_penuh','penuh_darurat') NOT NULL DEFAULT 'normal',
  `jenis_olah` ENUM('organik_maggot','anorganik_3r','residu','campuran','tidak_diketahui') NOT NULL DEFAULT 'tidak_diketahui',
  `status_kondisi` VARCHAR(50) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `tipe_geometri` ENUM('marker','circle','polygon') NOT NULL,
  `latitude` DECIMAL(10,8) DEFAULT NULL,
  `longitude` DECIMAL(11,8) DEFAULT NULL,
  `radius_meter` DOUBLE DEFAULT NULL,
  `koordinat_json` LONGTEXT DEFAULT NULL,
  `geojson` LONGTEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_objek_kategori` (`kategori_id`),
  KEY `idx_objek_kecamatan` (`kecamatan`),
  KEY `idx_objek_tipe` (`tipe_geometri`),
  KEY `idx_objek_status` (`status_kepenuhan`),
  CONSTRAINT `fk_objek_kategori`
    FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEED DATA)
-- Password seluruh akun disimpan dalam bentuk hash bcrypt.
-- ============================================================================

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `nama_lengkap`, `nim`, `prodi`, `foto`, `bio`) VALUES
(
  1,
  'admin',
  '$2y$12$NPuuQQqLgeArfRV64.Rk/uRVu.B6VNZWNU1OtRdzJrqAPIYU7RZGu',
  'admin',
  'Muhammad Fadhil Azkiya',
  'C050424033',
  'D4 Sistem Informasi Kota Cerdas',
  'profil_20261219070535_79bc0d7e459b.jpg',
  'Pengembang aplikasi Sistem Informasi Geografis TPScoredinates (Geospatial Waste Information System) untuk pemetaan fasilitas persampahan Kota Banjarmasin pada mata kuliah Sistem Informasi Geografis di Politeknik Negeri Banjarmasin.'
),
(
  2,
  'general',
  '$2y$10$6QzgU/mcUv.p9pK6/kvNLeBIPOxJq9UC4V0s476vZ5vhR.5cb5SgW',
  'viewer',
  'Akun Pengujian (General)',
  '-',
  'Mode Baca Saja (Read-Only)',
  NULL,
  'Akun pengujian TPScoredinates dengan hak akses baca saja (tidak dapat melakukan operasi CRUD).'
);

INSERT INTO `kategori` (`id`, `nama_kategori`, `tipe_default`, `warna_hex`, `deskripsi`) VALUES
(1, 'TPS3R', 'marker', '#16a34a', 'Tempat Pengolahan Sampah Reduce, Reuse, Recycle (TPS3R) berbasis kelurahan/masyarakat untuk pemilahan sampah organik dan anorganik.'),
(2, 'Bank Sampah', 'marker', '#2563eb', 'Unit pengelolaan sampah anorganik bernilai ekonomi berbasis tabungan warga dan dukungan program Agen 3R.'),
(3, 'TPS/TPST', 'marker', '#ea580c', 'Tempat Penampungan Sementara (TPS) atau Tempat Pengolahan Sampah Terpadu (TPST) sebagai simpul pengumpulan dan pengolahan.'),
(4, 'TPS Liar', 'marker', '#dc2626', 'Titik pembuangan sampah ilegal atau tidak resmi yang perlu dipantau untuk penertiban dan pembersihan.'),
(5, 'TPAS', 'marker', '#7c3aed', 'Tempat Pemrosesan Akhir Sampah (TPAS) untuk pengelolaan dan penimbunan sampah residu.'),
(6, 'Jangkauan Layanan Surung-Sintak', 'circle', '#0d9488', 'Representasi jangkauan spasial berbentuk radius (buffer lingkaran) layanan gerobak Surung-Sintak di sekitar fasilitas TPS3R. Bukan merupakan hasil analisis jaringan jalan aktual.'),
(7, 'Zona Pengelolaan & Residu', 'polygon', '#6d28d9', 'Area wilayah pelayanan sampah tingkat kelurahan, zona prioritas penanganan, atau zona penimbunan residu.');

INSERT INTO `objek_spasial`
  (`kategori_id`, `nama_objek`, `kecamatan`, `alamat`, `status_kepenuhan`, `jenis_olah`, `status_kondisi`, `keterangan`, `tipe_geometri`, `latitude`, `longitude`, `radius_meter`, `koordinat_json`)
VALUES
(
  5,
  '[Contoh] TPAS Basirih',
  'Banjarmasin Selatan',
  'Kawasan Basirih Selatan, Kec. Banjarmasin Selatan (Koordinat Indikatif)',
  'hampir_penuh',
  'residu',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik pemetaan TPAS Basirih untuk penampungan sampah residu. Status kepenuhan diinput manual untuk simulasi dan bukan kondisi lapangan real-time.',
  'marker',
  -3.35850000,
  114.59820000,
  NULL,
  NULL
),
(
  3,
  '[Contoh] TPST Jalan HKSN',
  'Banjarmasin Utara',
  'Koridor Jl. HKSN, Kec. Banjarmasin Utara (Koordinat Indikatif)',
  'normal',
  'campuran',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPST di koridor Jl. HKSN. Silakan verifikasi koordinat melalui Geoportal Banjarmasin atau survei lapangan.',
  'marker',
  -3.28960000,
  114.57780000,
  NULL,
  NULL
),
(
  1,
  '[Contoh] TPS3R Jalan Mantuil',
  'Banjarmasin Selatan',
  'Koridor Jl. Mantuil, Kec. Banjarmasin Selatan (Koordinat Indikatif)',
  'normal',
  'organik_maggot',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPS3R Jl. Mantuil dengan simulasi pengolahan organik/maggot. Perbarui data setelah verifikasi lapangan.',
  'marker',
  -3.35120000,
  114.58150000,
  NULL,
  NULL
),
(
  1,
  '[Contoh] TPS3R Jalan Pekauman',
  'Banjarmasin Selatan',
  'Kawasan Jl. Pekauman, Kec. Banjarmasin Selatan (Koordinat Indikatif)',
  'hampir_penuh',
  'anorganik_3r',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPS3R Jl. Pekauman untuk pemilahan sampah 3R. Status bukan fakta lapangan.',
  'marker',
  -3.33720000,
  114.58890000,
  NULL,
  NULL
),
(
  1,
  '[Contoh] TPS3R Jalan Tembus Basirih',
  'Banjarmasin Barat',
  'Koridor Jl. Tembus Basirih, Kec. Banjarmasin Barat (Koordinat Indikatif)',
  'normal',
  'organik_maggot',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPS3R di koridor Jl. Tembus Basirih. Koordinat bersifat indikatif untuk uji coba peta.',
  'marker',
  -3.33480000,
  114.56840000,
  NULL,
  NULL
),
(
  1,
  '[Contoh] TPS3R Tanjung Pagar',
  'Banjarmasin Selatan',
  'Kawasan Tanjung Pagar, Kec. Banjarmasin Selatan (Koordinat Indikatif)',
  'normal',
  'anorganik_3r',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPS3R kawasan Tanjung Pagar. Silakan ubah setelah pengecekan data resmi.',
  'marker',
  -3.34450000,
  114.61450000,
  NULL,
  NULL
),
(
  2,
  '[Contoh] Bank Sampah Induk Banjarmasin Tengah',
  'Banjarmasin Tengah',
  'Kawasan Pusat Kota Banjarmasin, Kec. Banjarmasin Tengah (Koordinat Indikatif)',
  'normal',
  'anorganik_3r',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Ilustrasi titik Bank Sampah di Kecamatan Banjarmasin Tengah untuk pengujian kategori Bank Sampah.',
  'marker',
  -3.31860000,
  114.59120000,
  NULL,
  NULL
),
(
  2,
  '[Contoh] Bank Sampah Unit Sungai Miai',
  'Banjarmasin Utara',
  'Kawasan Sungai Miai, Kec. Banjarmasin Utara (Koordinat Indikatif)',
  'normal',
  'anorganik_3r',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Ilustrasi titik Bank Sampah berbasis warga di Kecamatan Banjarmasin Utara.',
  'marker',
  -3.29740000,
  114.59360000,
  NULL,
  NULL
),
(
  3,
  '[Contoh] TPS Koridor Jalan Veteran',
  'Banjarmasin Timur',
  'Koridor Jl. Veteran (sekitar Pasar Kuripan), Kec. Banjarmasin Timur (Koordinat Indikatif)',
  'hampir_penuh',
  'campuran',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPS di koridor Jl. Veteran. Koordinat & status merupakan data contoh.',
  'marker',
  -3.32380000,
  114.60750000,
  NULL,
  NULL
),
(
  3,
  '[Contoh] TPS Koridor Jalan Pramuka',
  'Banjarmasin Timur',
  'Koridor Jl. Pramuka, Kec. Banjarmasin Timur (Koordinat Indikatif)',
  'normal',
  'campuran',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPS di koridor Jl. Pramuka. Silakan ganti dengan koordinat hasil verifikasi.',
  'marker',
  -3.33240000,
  114.62180000,
  NULL,
  NULL
),
(
  3,
  '[Contoh] TPS Koridor Jalan Jafri Zam-zam',
  'Banjarmasin Barat',
  'Koridor Jl. Jafri Zam-zam, Kec. Banjarmasin Barat (Koordinat Indikatif)',
  'hampir_penuh',
  'campuran',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Kandidat titik TPS di koridor Jl. Jafri Zam-zam. Koordinat indikatif untuk pengujian.',
  'marker',
  -3.32150000,
  114.57320000,
  NULL,
  NULL
),
(
  4,
  '[Contoh] TPS Liar Sekitar Sentra Antasari',
  'Banjarmasin Tengah',
  'Sekitar kawasan Sentra Antasari, Kec. Banjarmasin Tengah (Koordinat Indikatif)',
  'penuh_darurat',
  'tidak_diketahui',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Simulasi pelaporan titik TPS liar di kawasan perdagangan untuk menguji status Penuh/Darurat. Bukan laporan lapangan resmi.',
  'marker',
  -3.32560000,
  114.59450000,
  NULL,
  NULL
),
(
  4,
  '[Contoh] TPS Liar Bantaran Sungai Alalak',
  'Banjarmasin Utara',
  'Sekitar koridor Alalak Selatan, Kec. Banjarmasin Utara (Koordinat Indikatif)',
  'penuh_darurat',
  'tidak_diketahui',
  'Data Contoh - Belum Diverifikasi',
  'DATA SIMULASI/CONTOH. Simulasi titik TPS liar di Banjarmasin Utara untuk demonstrasi prioritas penanganan.',
  'marker',
  -3.28550000,
  114.56890000,
  NULL,
  NULL
),
(
  6,
  '[Contoh] Jangkauan Surung-Sintak TPS3R Mantuil (Radius 450 m)',
  'Banjarmasin Selatan',
  'Sekitar TPS3R Jl. Mantuil, Kec. Banjarmasin Selatan',
  'normal',
  'organik_maggot',
  'Data Contoh - Radius Simulasi',
  'DATA SIMULASI/CONTOH. Representasi jangkauan spasial berbentuk radius 450 meter di sekitar TPS3R Mantuil untuk melihat potensi blank spot layanan gerobak Surung-Sintak. Catatan: radius bukan jarak tempuh aktual jaringan jalan.',
  'circle',
  -3.35120000,
  114.58150000,
  450,
  NULL
),
(
  6,
  '[Contoh] Jangkauan Surung-Sintak TPS3R Pekauman (Radius 400 m)',
  'Banjarmasin Selatan',
  'Sekitar TPS3R Jl. Pekauman, Kec. Banjarmasin Selatan',
  'hampir_penuh',
  'anorganik_3r',
  'Data Contoh - Radius Simulasi',
  'DATA SIMULASI/CONTOH. Representasi jangkauan spasial berbentuk radius 400 meter di sekitar TPS3R Pekauman. Bukan hasil analisis rute jaringan jalan.',
  'circle',
  -3.33720000,
  114.58890000,
  400,
  NULL
),
(
  6,
  '[Contoh] Jangkauan Layanan TPS3R Tembus Basirih (Radius 500 m)',
  'Banjarmasin Barat',
  'Sekitar TPS3R Jl. Tembus Basirih, Kec. Banjarmasin Barat',
  'normal',
  'organik_maggot',
  'Data Contoh - Radius Simulasi',
  'DATA SIMULASI/CONTOH. Representasi jangkauan spasial berbentuk radius 500 meter di sekitar TPS3R Tembus Basirih. Dapat diubah radiusnya oleh admin.',
  'circle',
  -3.33480000,
  114.56840000,
  500,
  NULL
),
(
  7,
  '[Contoh] Zona Penimbunan Residu TPAS Basirih',
  'Banjarmasin Selatan',
  'Kawasan Basirih Selatan, Kec. Banjarmasin Selatan',
  'hampir_penuh',
  'residu',
  'Data Contoh - Poligon Simulasi',
  'DATA SIMULASI/CONTOH. Ilustrasi poligon zona penimbunan sampah residu di kawasan TPAS Basirih. Batas poligon bersifat simulasi dan harus diganti dengan digitasi/SHP resmi dari Geoportal Banjarmasin.',
  'polygon',
  -3.35850000,
  114.59820000,
  NULL,
  '[[-3.3558,114.5948],[-3.3558,114.6016],[-3.3612,114.6016],[-3.3612,114.5948]]'
),
(
  7,
  '[Contoh] Wilayah Pelayanan Sampah Koridor Sungai Bilu - Veteran',
  'Banjarmasin Timur',
  'Kawasan Sungai Bilu & Koridor Jl. Veteran, Kec. Banjarmasin Timur',
  'normal',
  'campuran',
  'Data Contoh - Poligon Simulasi',
  'DATA SIMULASI/CONTOH. Ilustrasi poligon area pelayanan pengangkutan sampah koridor Jl. Veteran dan Sungai Bilu. Batas area bersifat indikatif untuk demonstrasi fitur Polygon.',
  'polygon',
  -3.32350000,
  114.60750000,
  NULL,
  '[[-3.3195,114.6025],[-3.3192,114.6122],[-3.3268,114.6130],[-3.3275,114.6032]]'
);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
