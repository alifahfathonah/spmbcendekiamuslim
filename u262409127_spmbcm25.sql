-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Sep 27, 2025 at 06:08 AM
-- Server version: 11.8.3-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u262409127_spmbcm25`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `activity` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `user_id`, `role`, `activity`, `description`, `ip_address`, `created_at`) VALUES
(1, 1, 'santri', 'send_chat', 'Sent message to panitia', '182.9.193.88', '2025-09-27 01:36:53'),
(2, 1, 'santri', 'upload_document', 'Uploaded kk', '182.9.193.88', '2025-09-27 04:24:51'),
(3, 1, 'santri', 'update_profile', 'Updated profile data', '182.9.193.88', '2025-09-27 05:37:41'),
(4, 1, 'santri', 'upload_document', 'Uploaded foto', '182.9.193.88', '2025-09-27 05:39:51');

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('santri','panitia','affiliate') NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(200) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `nama_lengkap`, `email`, `no_hp`, `foto`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$gi7vdrL9EwCUECWfFSi0JeOKPTqipGmzw.IOw1Mt3tXGjbHClGI2q', 'Administrator', 'admin@cendekiamuslim.or.id', NULL, NULL, '2025-09-26 14:25:02', '2025-09-26 14:25:02');

-- --------------------------------------------------------

--
-- Table structure for table `affiliate`
--

CREATE TABLE `affiliate` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(200) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text DEFAULT NULL,
  `bank` varchar(100) DEFAULT NULL,
  `no_rekening` varchar(50) DEFAULT NULL,
  `nama_rekening` varchar(200) DEFAULT NULL,
  `kode_referral` varchar(50) NOT NULL,
  `custom_link` varchar(100) DEFAULT NULL,
  `total_komisi` decimal(10,2) DEFAULT 0.00,
  `komisi_dicairkan` decimal(10,2) DEFAULT 0.00,
  `saldo_komisi` decimal(10,2) DEFAULT 0.00,
  `jumlah_santri` int(11) DEFAULT 0,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `affiliate`
--

INSERT INTO `affiliate` (`id`, `username`, `password`, `nama_lengkap`, `email`, `no_hp`, `alamat`, `bank`, `no_rekening`, `nama_rekening`, `kode_referral`, `custom_link`, `total_komisi`, `komisi_dicairkan`, `saldo_komisi`, `jumlah_santri`, `status`, `foto`, `created_at`, `updated_at`) VALUES
(1, 'infoypcm@gmail.com', '$2y$10$ABg1q6WWCOdf7WfP.W35OevsElN3tgzHM1WT0LsdOnSLKJzdIDGl2', 'Alfatih', 'adhanchaniago15@gmail.com', '082268900329', 'Sijunjung', '', '', '', 'REFA78A45', 'FATIH', 0.00, 0.00, 0.00, 0, 'aktif', NULL, '2025-09-27 03:48:59', '2025-09-27 03:54:01');

-- --------------------------------------------------------

--
-- Table structure for table `biaya_pendidikan`
--

CREATE TABLE `biaya_pendidikan` (
  `id` int(11) NOT NULL,
  `jenjang` varchar(50) NOT NULL,
  `jenis_biaya` varchar(100) NOT NULL,
  `nominal` decimal(10,2) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `tahun_ajaran` varchar(20) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `biaya_pendidikan`
--

INSERT INTO `biaya_pendidikan` (`id`, `jenjang`, `jenis_biaya`, `nominal`, `keterangan`, `tahun_ajaran`, `status`, `created_at`, `updated_at`) VALUES
(1, 'TK', 'Biaya Pendaftaran', 100000.00, 'Biaya administrasi pendaftaran', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(2, 'TK', 'SPP Bulanan', 175000.00, 'SPP per bulan', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(3, 'TK', 'Infaq Pembangunan', 650000.00, 'Infaq pembangunan', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(4, 'SD', 'Biaya Pendaftaran', 150000.00, 'Biaya administrasi pendaftaran', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(5, 'SD', 'SPP Bulanan', 275000.00, 'SPP per bulan', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(6, 'SD', 'Uang Pembangunan', 1500000.00, 'Uang pembangunan', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(7, 'SMP', 'Biaya Pendaftaran', 200000.00, 'Biaya administrasi pendaftaran', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(8, 'SMP', 'SPP Bulanan', 375000.00, 'SPP per bulan', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(9, 'SMP', 'Uang Pembangunan', 1750000.00, 'Uang pembangunan', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(10, 'PKBM_A', 'Biaya Pendaftaran', 50000.00, 'Biaya administrasi pendaftaran non-reguler', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(11, 'PKBM_B', 'Biaya Pendaftaran', 50000.00, 'Biaya administrasi pendaftaran non-reguler', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(12, 'PKBM_C', 'Biaya Pendaftaran', 50000.00, 'Biaya administrasi pendaftaran non-reguler', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(13, 'LPQ', 'Biaya Pendaftaran', 100000.00, 'Biaya administrasi pendaftaran', NULL, 'aktif', '2025-09-26 14:25:02', '2025-09-26 14:25:02');

-- --------------------------------------------------------

--
-- Table structure for table `brosur`
--

CREATE TABLE `brosur` (
  `id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brosur`
--

INSERT INTO `brosur` (`id`, `judul`, `file_path`, `deskripsi`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Brosur PKBM', '1758946015_BROSUR PKBM.pdf', 'PKBM Cendekia Muslim', 'aktif', '2025-09-27 04:06:55', '2025-09-27 04:06:55');

-- --------------------------------------------------------

--
-- Table structure for table `chat`
--

CREATE TABLE `chat` (
  `id` int(11) NOT NULL,
  `santri_id` int(11) NOT NULL,
  `panitia_id` int(11) DEFAULT NULL,
  `pengirim` enum('santri','panitia') NOT NULL,
  `pesan` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat`
--

INSERT INTO `chat` (`id`, `santri_id`, `panitia_id`, `pengirim`, `pesan`, `is_read`, `created_at`) VALUES
(1, 1, NULL, 'santri', 'tes', 1, '2025-09-27 01:36:53'),
(2, 1, 1, 'panitia', 'ok', 1, '2025-09-27 03:23:27'),
(3, 1, 1, 'panitia', 'Selamat! Data Anda telah diverifikasi.', 1, '2025-09-27 05:50:42');

-- --------------------------------------------------------

--
-- Table structure for table `komisi`
--

CREATE TABLE `komisi` (
  `id` int(11) NOT NULL,
  `affiliate_id` int(11) NOT NULL,
  `santri_id` int(11) NOT NULL,
  `jumlah_komisi` decimal(10,2) NOT NULL,
  `status` enum('pending','paid') DEFAULT 'pending',
  `tanggal_bayar` datetime DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_verifikasi`
--

CREATE TABLE `log_verifikasi` (
  `id` int(11) NOT NULL,
  `santri_id` int(11) NOT NULL,
  `panitia_id` int(11) NOT NULL,
  `status` enum('verified','rejected') NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_verifikasi`
--

INSERT INTO `log_verifikasi` (`id`, `santri_id`, `panitia_id`, `status`, `catatan`, `created_at`) VALUES
(1, 1, 1, 'verified', '', '2025-09-26 16:26:16'),
(2, 1, 1, 'verified', 'true', '2025-09-27 05:50:42');

-- --------------------------------------------------------

--
-- Table structure for table `log_verifikasi_dokumen`
--

CREATE TABLE `log_verifikasi_dokumen` (
  `id` int(11) NOT NULL,
  `santri_id` int(11) NOT NULL,
  `panitia_id` int(11) NOT NULL,
  `doc_type` varchar(50) NOT NULL,
  `status` enum('verified','rejected') NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `panitia`
--

CREATE TABLE `panitia` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(200) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `panitia`
--

INSERT INTO `panitia` (`id`, `username`, `password`, `nama_lengkap`, `email`, `no_hp`, `jabatan`, `foto`, `status`, `created_at`, `updated_at`) VALUES
(1, 'panitia', '$2y$10$6eDCry9fprqCofauIWpAoe9BjaMdvxNWhYhbcy9I7d1PYw49B1dw.', 'Rani Elvira', 'ypcendekiamuslim@gmail.com', '082268900329', 'Panitia', NULL, 'aktif', '2025-09-26 15:47:28', '2025-09-27 03:53:38');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `santri_id` int(11) NOT NULL,
  `jenis_pembayaran` enum('pendaftaran','daftar_ulang') NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `metode_pembayaran` enum('transfer_manual','payment_gateway') DEFAULT 'transfer_manual',
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status` enum('pending','verified','rejected') DEFAULT 'pending',
  `keterangan` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pencairan_komisi`
--

CREATE TABLE `pencairan_komisi` (
  `id` int(11) NOT NULL,
  `affiliate_id` int(11) NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `bank` varchar(100) DEFAULT NULL,
  `no_rekening` varchar(50) DEFAULT NULL,
  `nama_rekening` varchar(200) DEFAULT NULL,
  `status` enum('pending','approved','rejected','paid') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengumuman`
--

CREATE TABLE `pengumuman` (
  `id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `isi` text NOT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `target` enum('semua','santri','affiliate') DEFAULT 'semua',
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengumuman`
--

INSERT INTO `pengumuman` (`id`, `judul`, `isi`, `tanggal_mulai`, `tanggal_selesai`, `target`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(13, 'Penerimaan Santri Baru', 'Penerimaan Santri Baru Cendekia Muslim Islamic School berbasis Sistem Digital', '2025-09-27', '2025-09-30', 'semua', 'aktif', 1, '2025-09-27 04:16:54', '2025-09-27 04:16:54');

-- --------------------------------------------------------

--
-- Table structure for table `santri`
--

CREATE TABLE `santri` (
  `id` int(11) NOT NULL,
  `kode_pendaftaran` varchar(20) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `jenjang` enum('TK','SD','SMP','PKBM_A','PKBM_B','PKBM_C','LPQ') NOT NULL,
  `nama_lengkap` varchar(200) NOT NULL,
  `nisn` varchar(20) DEFAULT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `agama` varchar(50) DEFAULT 'Islam',
  `anak_ke` int(11) DEFAULT NULL,
  `jumlah_saudara` int(11) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `rt` varchar(5) DEFAULT NULL,
  `rw` varchar(5) DEFAULT NULL,
  `kelurahan` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `kabupaten` varchar(100) DEFAULT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `kode_pos` varchar(10) DEFAULT NULL,
  `nama_ayah` varchar(200) DEFAULT NULL,
  `nik_ayah` varchar(20) DEFAULT NULL,
  `pendidikan_ayah` varchar(50) DEFAULT NULL,
  `pekerjaan_ayah` varchar(100) DEFAULT NULL,
  `penghasilan_ayah` varchar(50) DEFAULT NULL,
  `no_hp_ayah` varchar(20) DEFAULT NULL,
  `nama_ibu` varchar(200) DEFAULT NULL,
  `nik_ibu` varchar(20) DEFAULT NULL,
  `pendidikan_ibu` varchar(50) DEFAULT NULL,
  `pekerjaan_ibu` varchar(100) DEFAULT NULL,
  `penghasilan_ibu` varchar(50) DEFAULT NULL,
  `no_hp_ibu` varchar(20) DEFAULT NULL,
  `nama_wali` varchar(200) DEFAULT NULL,
  `nik_wali` varchar(20) DEFAULT NULL,
  `pendidikan_wali` varchar(50) DEFAULT NULL,
  `pekerjaan_wali` varchar(100) DEFAULT NULL,
  `penghasilan_wali` varchar(50) DEFAULT NULL,
  `no_hp_wali` varchar(20) DEFAULT NULL,
  `alamat_wali` text DEFAULT NULL,
  `asal_sekolah` varchar(200) DEFAULT NULL,
  `npsn_sekolah` varchar(20) DEFAULT NULL,
  `alamat_sekolah` text DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `hobi` text DEFAULT NULL,
  `cita_cita` varchar(200) DEFAULT NULL,
  `prestasi` text DEFAULT NULL,
  `file_ijazah` varchar(255) DEFAULT NULL,
  `status_file_ijazah` enum('pending','verified','rejected') DEFAULT 'pending',
  `file_kk` varchar(255) DEFAULT NULL,
  `status_file_kk` enum('pending','verified','rejected') DEFAULT 'pending',
  `file_akta` varchar(255) DEFAULT NULL,
  `status_file_akta` enum('pending','verified','rejected') DEFAULT 'pending',
  `file_foto` varchar(255) DEFAULT NULL,
  `status_file_foto` enum('pending','verified','rejected') DEFAULT 'pending',
  `file_ktp_ortu` varchar(255) DEFAULT NULL,
  `status_file_ktp_ortu` enum('pending','verified','rejected') DEFAULT 'pending',
  `kode_referral` varchar(50) DEFAULT NULL,
  `status_verifikasi` enum('pending','verified','rejected') DEFAULT 'pending',
  `status_pembayaran_daftar` enum('belum','pending','lunas') DEFAULT 'belum',
  `status_pembayaran_daftar_ulang` enum('belum','pending','lunas_50','lunas_75','lunas_100') DEFAULT 'belum',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `santri`
--

INSERT INTO `santri` (`id`, `kode_pendaftaran`, `username`, `password`, `jenjang`, `nama_lengkap`, `nisn`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `agama`, `anak_ke`, `jumlah_saudara`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `nik_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `penghasilan_ayah`, `no_hp_ayah`, `nama_ibu`, `nik_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `penghasilan_ibu`, `no_hp_ibu`, `nama_wali`, `nik_wali`, `pendidikan_wali`, `pekerjaan_wali`, `penghasilan_wali`, `no_hp_wali`, `alamat_wali`, `asal_sekolah`, `npsn_sekolah`, `alamat_sekolah`, `email`, `no_hp`, `hobi`, `cita_cita`, `prestasi`, `file_ijazah`, `status_file_ijazah`, `file_kk`, `status_file_kk`, `file_akta`, `status_file_akta`, `file_foto`, `status_file_foto`, `file_ktp_ortu`, `status_file_ktp_ortu`, `kode_referral`, `status_verifikasi`, `status_pembayaran_daftar`, `status_pembayaran_daftar_ulang`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(1, '2025001001', '2025001001', '$2y$10$mGA4FYg9dyVyUjbI0U2GGuVuc0GJUPSWfNqLTkYjtwM6i./66b2M.', 'TK', 'RAMADHAN FITRIA', '', '', 'Muaro', '1992-09-26', 'L', 'Islam', NULL, NULL, 'Perum Gardena Maisa 2, Blok C.12', '', '', NULL, NULL, NULL, NULL, NULL, 'Amir', NULL, NULL, NULL, NULL, NULL, 'Upik Uniang', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'ramadhanfitria15@gmail.com', '082268900329', NULL, NULL, NULL, NULL, 'pending', '2025001001_kk_1758947091_9782.jpg', 'pending', NULL, 'pending', '2025001001_foto_1758951591_5544.jpg', 'pending', NULL, 'pending', '', 'verified', 'belum', 'belum', 1, '2025-09-27 05:50:42', '2025-09-26 16:19:17', '2025-09-27 05:50:42');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'logo', 'ypcm.png', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(2, 'favicon', 'ypcm.png', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(3, 'nama_lembaga', 'Yayasan Pendidikan Cendekia Muslim', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(4, 'alamat', 'Komplek Cendekia Muslim, Jorong Pale, Nagari Pematang Panjang, Kecamatan Sijunjung, Kabupaten Sijunjung, Provinsi Sumatera Barat', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(5, 'telepon', '0821-7772-9934', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(6, 'email', 'info@cendekiamuslim.or.id', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(7, 'website', 'https://cendekiamuslim.or.id', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(8, 'bank_nama', 'Bank Syariah Indonesia (BSI)', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(9, 'bank_rekening', '7229105625', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(10, 'bank_atas_nama', 'YYS Pendidikan Cendekia Muslim', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(11, 'wa_api_key', '', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(12, 'wa_sender', '', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(13, 'smtp_host', 'smtp.gmail.com', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(14, 'smtp_port', '587', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(15, 'smtp_user', 'admin', '2025-09-26 14:25:02', '2025-09-26 14:40:14'),
(16, 'smtp_pass', 'admin123', '2025-09-26 14:25:02', '2025-09-26 14:40:14'),
(17, 'payment_gateway', 'midtrans', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(18, 'payment_key', '', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(19, 'komisi_referral', '50', '2025-09-26 14:25:02', '2025-09-26 14:25:02'),
(20, 'biaya_pendaftaran', '150000', '2025-09-27 03:12:06', '2025-09-27 03:12:06'),
(21, 'admin_notification_email', 'admin@spmbcendekiamuslim.com', '2025-09-27 03:12:06', '2025-09-27 03:12:06'),
(22, 'min_withdrawal_amount', '50000', '2025-09-27 03:12:06', '2025-09-27 03:12:06'),
(24, 'app_name', 'SPMB Cendekia Muslim', '2025-09-27 03:47:58', '2025-09-27 03:47:58'),
(25, 'admin_email', 'admin@example.com', '2025-09-27 03:47:58', '2025-09-27 03:47:58'),
(26, 'admin_phone', '+628123456789', '2025-09-27 03:47:58', '2025-09-27 03:47:58'),
(27, 'registration_status', 'open', '2025-09-27 03:47:58', '2025-09-27 03:47:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `affiliate`
--
ALTER TABLE `affiliate`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `kode_referral` (`kode_referral`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `biaya_pendidikan`
--
ALTER TABLE `biaya_pendidikan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `brosur`
--
ALTER TABLE `brosur`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat`
--
ALTER TABLE `chat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `panitia_id` (`panitia_id`),
  ADD KEY `idx_santri_id` (`santri_id`);

--
-- Indexes for table `komisi`
--
ALTER TABLE `komisi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `affiliate_id` (`affiliate_id`),
  ADD KEY `santri_id` (`santri_id`);

--
-- Indexes for table `log_verifikasi`
--
ALTER TABLE `log_verifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `santri_id` (`santri_id`),
  ADD KEY `panitia_id` (`panitia_id`);

--
-- Indexes for table `log_verifikasi_dokumen`
--
ALTER TABLE `log_verifikasi_dokumen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `santri_id` (`santri_id`),
  ADD KEY `panitia_id` (`panitia_id`);

--
-- Indexes for table `panitia`
--
ALTER TABLE `panitia`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `santri_id` (`santri_id`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `pencairan_komisi`
--
ALTER TABLE `pencairan_komisi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `affiliate_id` (`affiliate_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `santri`
--
ALTER TABLE `santri`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_pendaftaran` (`kode_pendaftaran`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `idx_status_verifikasi` (`status_verifikasi`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `affiliate`
--
ALTER TABLE `affiliate`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `biaya_pendidikan`
--
ALTER TABLE `biaya_pendidikan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `brosur`
--
ALTER TABLE `brosur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chat`
--
ALTER TABLE `chat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `komisi`
--
ALTER TABLE `komisi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `log_verifikasi`
--
ALTER TABLE `log_verifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `log_verifikasi_dokumen`
--
ALTER TABLE `log_verifikasi_dokumen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `panitia`
--
ALTER TABLE `panitia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pencairan_komisi`
--
ALTER TABLE `pencairan_komisi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengumuman`
--
ALTER TABLE `pengumuman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `santri`
--
ALTER TABLE `santri`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chat`
--
ALTER TABLE `chat`
  ADD CONSTRAINT `chat_ibfk_1` FOREIGN KEY (`santri_id`) REFERENCES `santri` (`id`),
  ADD CONSTRAINT `chat_ibfk_2` FOREIGN KEY (`panitia_id`) REFERENCES `panitia` (`id`);

--
-- Constraints for table `komisi`
--
ALTER TABLE `komisi`
  ADD CONSTRAINT `komisi_ibfk_1` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliate` (`id`),
  ADD CONSTRAINT `komisi_ibfk_2` FOREIGN KEY (`santri_id`) REFERENCES `santri` (`id`);

--
-- Constraints for table `log_verifikasi`
--
ALTER TABLE `log_verifikasi`
  ADD CONSTRAINT `log_verifikasi_ibfk_1` FOREIGN KEY (`santri_id`) REFERENCES `santri` (`id`),
  ADD CONSTRAINT `log_verifikasi_ibfk_2` FOREIGN KEY (`panitia_id`) REFERENCES `panitia` (`id`);

--
-- Constraints for table `log_verifikasi_dokumen`
--
ALTER TABLE `log_verifikasi_dokumen`
  ADD CONSTRAINT `log_verifikasi_dokumen_ibfk_1` FOREIGN KEY (`santri_id`) REFERENCES `santri` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `log_verifikasi_dokumen_ibfk_2` FOREIGN KEY (`panitia_id`) REFERENCES `panitia` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`santri_id`) REFERENCES `santri` (`id`),
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `panitia` (`id`);

--
-- Constraints for table `pencairan_komisi`
--
ALTER TABLE `pencairan_komisi`
  ADD CONSTRAINT `pencairan_komisi_ibfk_1` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliate` (`id`),
  ADD CONSTRAINT `pencairan_komisi_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `panitia` (`id`);

--
-- Constraints for table `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD CONSTRAINT `pengumuman_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `panitia` (`id`);

--
-- Constraints for table `santri`
--
ALTER TABLE `santri`
  ADD CONSTRAINT `santri_ibfk_1` FOREIGN KEY (`verified_by`) REFERENCES `panitia` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
