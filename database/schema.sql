-- Sanitized Portfolio Schema for Rental Armada B2B (rental_shz)
-- NO real user credentials, corporate profiles, documents, or transactions included.
-- Target: MySQL 8+ / MariaDB 10.4+

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET NAMES utf8mb4 */;

CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `UserName` varchar(100) NOT NULL,
  `Password` varchar(100) NOT NULL,
  `updationDate` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `merek` (
  `id_merek` int(11) NOT NULL AUTO_INCREMENT,
  `nama_merek` varchar(120) NOT NULL,
  `CreationDate` timestamp NULL DEFAULT current_timestamp(),
  `UpdationDate` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_merek`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mobil` (
  `id_mobil` int(11) NOT NULL AUTO_INCREMENT,
  `nama_mobil` varchar(150) DEFAULT NULL,
  `vehicle_type` varchar(50) DEFAULT 'Light Duty Fleet',
  `id_merek` int(11) DEFAULT NULL,
  `nopol` varchar(20) NOT NULL,
  `deskripsi` longtext DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `bb` varchar(100) DEFAULT NULL,
  `tahun` int(6) DEFAULT NULL,
  `seating` int(11) DEFAULT NULL,
  `kapasitas` varchar(100) DEFAULT NULL,
  `konsumsi_bbm` varchar(50) DEFAULT NULL,
  `status_kendaraan` enum('available','booked','maintenance','archived') DEFAULT 'available',
  `jam_servis_terakhir` int(11) DEFAULT 0,
  `km_terakhir` int(11) DEFAULT 0,
  `sertifikasi` varchar(255) DEFAULT NULL,
  `file_stnk` varchar(255) DEFAULT NULL,
  `file_kir` varchar(255) DEFAULT NULL,
  `file_other` varchar(255) DEFAULT NULL,
  `image1` varchar(120) DEFAULT NULL,
  `image2` varchar(120) DEFAULT NULL,
  `image3` varchar(120) DEFAULT NULL,
  `image4` varchar(120) DEFAULT NULL,
  `image5` varchar(120) DEFAULT NULL,
  `AirConditioner` int(11) DEFAULT NULL,
  `PowerDoorLocks` int(11) DEFAULT NULL,
  `AntiLockBrakingSystem` int(11) DEFAULT NULL,
  `BrakeAssist` int(11) DEFAULT NULL,
  `PowerSteering` int(11) DEFAULT NULL,
  `DriverAirbag` int(11) DEFAULT NULL,
  `PassengerAirbag` int(11) DEFAULT NULL,
  `PowerWindows` int(11) DEFAULT NULL,
  `CDPlayer` int(11) DEFAULT NULL,
  `CentralLocking` int(11) DEFAULT NULL,
  `CrashSensor` int(11) DEFAULT NULL,
  `LeatherSeats` int(11) DEFAULT NULL,
  `RegDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdationDate` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_mobil`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `corporate_profiles` (
  `id_corporate` int(11) NOT NULL AUTO_INCREMENT,
  `nama_perusahaan` varchar(255) NOT NULL,
  `email_perusahaan` varchar(255) NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `alamat` text NOT NULL,
  `bidang_usaha` varchar(100) DEFAULT NULL,
  `pic_name` varchar(100) NOT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `pic_email` varchar(100) NOT NULL,
  `pic_telp` varchar(20) NOT NULL,
  `pic_phone_alt` varchar(20) DEFAULT NULL,
  `npwp` varchar(120) NOT NULL,
  `siup` varchar(120) NOT NULL,
  `status` enum('pending','approved','rejected','suspended') DEFAULT 'pending',
  `credit_limit` bigint(20) DEFAULT 0,
  `used_credit` bigint(20) DEFAULT 0,
  `payment_term` enum('advance','net30','net60','net90') DEFAULT 'advance',
  `tgl_register` timestamp NOT NULL DEFAULT current_timestamp(),
  `tgl_approval` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id_corporate`),
  UNIQUE KEY `unique_email` (`email_perusahaan`),
  UNIQUE KEY `unique_npwp` (`npwp`),
  KEY `status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `id_corporate` int(11) DEFAULT NULL,
  `user_type` enum('individual','corporate') DEFAULT 'individual',
  `role` varchar(50) DEFAULT 'user',
  `nama_user` varchar(120) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `telp` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `ktp` varchar(120) NOT NULL,
  `kk` varchar(120) NOT NULL,
  `RegDate` timestamp NULL DEFAULT current_timestamp(),
  `UpdationDate` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`),
  KEY `fk_corporate` (`id_corporate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `booking` (
  `kode_booking` varchar(8) NOT NULL,
  `batch_id` varchar(30) DEFAULT NULL,
  `id_mobil` int(11) NOT NULL,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `durasi` int(11) NOT NULL,
  `jenis_sewa` enum('daily','weekly','monthly','project') DEFAULT 'daily',
  `tipe_kendaraan` varchar(100) DEFAULT NULL,
  `driver` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `id_corporate` int(11) DEFAULT NULL,
  `id_contract` int(11) DEFAULT NULL,
  `pickup` varchar(30) NOT NULL,
  `tgl_booking` date NOT NULL,
  `bukti_bayar` varchar(100) NOT NULL,
  `catatan` text DEFAULT NULL,
  `mob_demob` int(11) DEFAULT 0,
  `file_kontrak` varchar(255) DEFAULT NULL,
  `file_kontrak_signed` varchar(255) DEFAULT NULL,
  `invoice_sent` tinyint(1) NOT NULL DEFAULT 0,
  `contract_sent` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`kode_booking`),
  KEY `fk_corporate_booking` (`id_corporate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `cek_booking` (
  `kode_booking` varchar(8) NOT NULL,
  `id_mobil` int(11) NOT NULL,
  `tgl_booking` varchar(10) NOT NULL,
  `status` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `contracts` (
  `id_contract` int(11) NOT NULL AUTO_INCREMENT,
  `id_corporate` int(11) NOT NULL,
  `no_kontrak` varchar(50) NOT NULL,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `durasi_bulan` int(11) DEFAULT NULL,
  `jenis_durasi` enum('daily','weekly','monthly','project') DEFAULT 'monthly',
  `harga_total` bigint(20) NOT NULL,
  `harga_per_unit` bigint(20) NOT NULL,
  `harga_per_bulan` bigint(20) DEFAULT NULL,
  `jumlah_unit` int(11) NOT NULL,
  `status_kontrak` enum('draft','pending','active','completed','terminated') DEFAULT 'draft',
  `file_spa` varchar(255) DEFAULT NULL,
  `tgl_sign` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `tgl_buat` timestamp NOT NULL DEFAULT current_timestamp(),
  `tgl_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_contract`),
  UNIQUE KEY `no_kontrak` (`no_kontrak`),
  KEY `fk_corporate_contract` (`id_corporate`),
  KEY `status_idx` (`status_kontrak`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `fleet_assignments` (
  `id_assignment` int(11) NOT NULL AUTO_INCREMENT,
  `id_contract` int(11) NOT NULL,
  `id_mobil` int(11) NOT NULL,
  `id_corporate` int(11) NOT NULL,
  `tgl_mulai_assignment` date NOT NULL,
  `tgl_selesai_assignment` date DEFAULT NULL,
  `status_assignment` enum('active','idle','maintenance','completed') DEFAULT 'active',
  `location_terakhir` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `tgl_assign` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_assignment`),
  KEY `fk_contract` (`id_contract`),
  KEY `fk_mobil` (`id_mobil`),
  KEY `fk_corporate_assignment` (`id_corporate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `invoices` (
  `id_invoice` int(11) NOT NULL AUTO_INCREMENT,
  `no_invoice` varchar(50) NOT NULL,
  `id_corporate` int(11) NOT NULL,
  `id_contract` int(11) DEFAULT NULL,
  `id_booking` varchar(8) DEFAULT NULL,
  `tgl_invoice` date NOT NULL,
  `tgl_jatuh_tempo` date NOT NULL,
  `periode_mulai` date NOT NULL,
  `periode_selesai` date NOT NULL,
  `subtotal` bigint(20) NOT NULL,
  `diskon` bigint(20) DEFAULT 0,
  `pajak` bigint(20) DEFAULT 0,
  `total_bayar` bigint(20) NOT NULL,
  `total_dibayar` bigint(20) DEFAULT 0,
  `sisa_tagihan` bigint(20) DEFAULT 0,
  `status_invoice` enum('draft','sent','overdue','partial','paid','cancelled') DEFAULT 'draft',
  `metode_pembayaran` varchar(100) DEFAULT NULL,
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `tgl_pembayaran` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `tgl_buat` timestamp NOT NULL DEFAULT current_timestamp(),
  `tgl_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_invoice`),
  UNIQUE KEY `no_invoice` (`no_invoice`),
  KEY `fk_corporate_invoice` (`id_corporate`),
  KEY `fk_contract_invoice` (`id_contract`),
  KEY `status_idx` (`status_invoice`),
  KEY `tgl_jatuh_tempo_idx` (`tgl_jatuh_tempo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `payment_tracking` (
  `id_payment` int(11) NOT NULL AUTO_INCREMENT,
  `id_invoice` int(11) DEFAULT NULL,
  `kode_booking` varchar(50) DEFAULT NULL,
  `tgl_pembayaran` date NOT NULL,
  `jumlah` bigint(20) NOT NULL,
  `metode` varchar(100) DEFAULT NULL,
  `bukti_file` varchar(255) DEFAULT NULL,
  `status_verifikasi` enum('pending','verified','rejected') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `tgl_record` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_payment`),
  KEY `fk_invoice_payment` (`id_invoice`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `maintenance_records` (
  `id_maintenance` int(11) NOT NULL AUTO_INCREMENT,
  `id_mobil` int(11) NOT NULL,
  `tgl_maintenance` date NOT NULL,
  `jenis_maintenance` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `km_maintenance` int(11) DEFAULT NULL,
  `jam_maintenance` int(11) DEFAULT NULL,
  `cost` bigint(20) DEFAULT NULL,
  `status_maintenance` enum('scheduled','in-progress','completed','pending_payment') DEFAULT 'scheduled',
  `tgl_selesai` date DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `tgl_buat` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_maintenance`),
  KEY `fk_mobil_maintenance` (`id_mobil`),
  KEY `jenis_idx` (`jenis_maintenance`),
  KEY `status_idx` (`status_maintenance`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `quote_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_corporate` int(11) DEFAULT NULL,
  `kode_quote` varchar(12) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `pic_name` varchar(255) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `project_location` varchar(255) DEFAULT NULL,
  `vehicle_type` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `notes` longtext DEFAULT NULL,
  `document_file` varchar(255) DEFAULT NULL,
  `admin_note` longtext DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Baru',
  `created_at` datetime DEFAULT NULL,
  `tgl_mulai_diinginkan` date DEFAULT NULL,
  `tgl_selesai_diinginkan` date DEFAULT NULL,
  `jenis_kendaraan` varchar(100) DEFAULT NULL,
  `jumlah_unit` int(11) DEFAULT 1,
  `durasi_sewa` varchar(50) DEFAULT NULL,
  `deskripsi_kebutuhan` text DEFAULT NULL,
  `status_quote` varchar(50) DEFAULT 'sent',
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_quote` (`kode_quote`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `contactus` (
  `id_cu` int(11) NOT NULL AUTO_INCREMENT,
  `nama_visit` varchar(100) DEFAULT NULL,
  `email_visit` varchar(120) DEFAULT NULL,
  `telp_visit` varchar(20) DEFAULT NULL,
  `pesan` longtext DEFAULT NULL,
  `tgl_posting` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_cu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `contactusinfo` (
  `id_info` int(11) NOT NULL AUTO_INCREMENT,
  `alamat_kami` tinytext DEFAULT NULL,
  `email_kami` varchar(255) DEFAULT NULL,
  `telp_kami` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_info`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `otp_verifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `expiry` datetime NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tblpages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `PageName` varchar(255) DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT '',
  `detail` longtext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed sample non-sensitive master data
INSERT INTO `merek` (`nama_merek`) VALUES
('Toyota'),
('Mitsubishi'),
('Isuzu'),
('Hino'),
('Specialized');

INSERT INTO `contactusinfo` (`alamat_kami`, `email_kami`, `telp_kami`) VALUES
('Contoh Alamat Kantor Operasional, Kota Jambi', 'demo@example.com', '081200000000');

INSERT INTO `tblpages` (`PageName`, `type`, `detail`) VALUES
('Driver', 'driver', '250000'),
('Terms and Conditions', 'terms', '<p>Isi syarat dan ketentuan penyewaan armada di sini.</p>'),
('Privacy Policy', 'privacy', '<p>Isi kebijakan privasi perusahaan di sini.</p>'),
('Tentang Kami', 'aboutus', '<p>Profil singkat penyedia layanan rental armada industri.</p>'),
('FAQs', 'faqs', '<p>Pertanyaan yang sering diajukan mengenai layanan sewa armada.</p>');

-- Sample vehicle data (dummy plates & placeholder filenames)
INSERT INTO `mobil` (`nama_mobil`, `vehicle_type`, `id_merek`, `nopol`, `deskripsi`, `harga`, `bb`, `tahun`, `seating`, `status_kendaraan`, `km_terakhir`, `sertifikasi`, `AirConditioner`, `PowerDoorLocks`, `AntiLockBrakingSystem`, `BrakeAssist`, `PowerSteering`, `DriverAirbag`, `PassengerAirbag`, `PowerWindows`, `CDPlayer`, `CentralLocking`, `CrashSensor`, `LeatherSeats`) VALUES
('HILUX DC 4X4', 'Light Duty Fleet', 1, 'XX 1001 DM', 'Double Cabin 4x4 site-ready dengan perlengkapan K3LH standar industri.', 17000000, 'Diesel', 2025, 5, 'available', 12000, 'VALID', 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1),
('TRITON DC 4X4 GLS', 'Light Duty Fleet', 2, 'XX 1002 DM', 'Double Cabin operasional lapangan dengan sistem penggerak 4WD tangguh.', 16500000, 'Diesel', 2024, 5, 'available', 24000, 'VALID', 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 0, 1),
('ELF LONG 20 SEAT', 'Light Duty Fleet', 3, 'XX 1003 DM', 'Microbus crew transport berkapasitas 20 kursi untuk mobilisasi tim proyek.', 20000000, 'Diesel', 2023, 20, 'available', 31000, 'VALID', 1, 1, 1, 1, 1, 1, 1, 1, 1, 0, 1, 1),
('WATER TRUCK 10KL', 'Heavy Duty Truck', 3, 'XX 1004 DM', 'Truk tangki air kapasitas 10.000 liter untuk kebutuhan operasi site & penyiraman.', 75000000, 'Diesel', 2023, 2, 'available', 48000, 'VALID', 1, 1, 1, 0, 1, 1, 1, 1, 1, 0, 0, 1),
('VACUUM TRUCK', 'Heavy Duty Truck', 2, 'XX 1005 DM', 'Unit vacuum tank khusus operasional migas dan pengelolaan limbah lapangan.', 35000000, 'Diesel', 2024, 2, 'maintenance', 29500, 'VALID', 1, 1, 0, 0, 0, 1, 0, 0, 1, 0, 1, 0);

COMMIT;

