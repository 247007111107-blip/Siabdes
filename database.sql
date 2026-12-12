-- File ini untuk membuat struktur database dan data dummy SIABDES - Kantor Desa Neglasari

CREATE DATABASE IF NOT EXISTS `siabdes_neglasari`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `siabdes_neglasari`;

-- ==========================================================
-- 1. TABEL PEGAWAI (Menyimpan data akun & perangkat desa)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `pegawai` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nik` VARCHAR(20) NOT NULL UNIQUE,
    `nama` VARCHAR(100) NOT NULL,
    `jabatan` ENUM('Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff') NOT NULL DEFAULT 'Staff',
    `sub_jabatan` VARCHAR(100) DEFAULT NULL,
    `fingerprint_id` VARCHAR(50) DEFAULT NULL UNIQUE,
    `no_hp` VARCHAR(20) DEFAULT NULL,
    `alamat` TEXT DEFAULT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'kepala_desa', 'pegawai') NOT NULL DEFAULT 'pegawai',
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `catatan_kondisi` VARCHAR(255) DEFAULT NULL,
    `foto_profil` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 2. TABEL JADWAL KERJA (Pengaturan jam kerja & radius GPS)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `jadwal_kerja` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_jadwal` VARCHAR(100) NOT NULL DEFAULT 'Jam Kerja Resmi Kantor Desa Neglasari',
    `jam_masuk` TIME NOT NULL DEFAULT '08:00:00',
    `jam_pulang` TIME NOT NULL DEFAULT '16:00:00',
    `toleransi_telat` INT NOT NULL DEFAULT 15 COMMENT 'Dalam satuan menit',
    `hari_kerja` VARCHAR(100) NOT NULL DEFAULT 'Senin,Selasa,Rabu,Kamis,Jumat',
    `latitude_kantor` DECIMAL(10, 8) NOT NULL DEFAULT -7.46684070,
    `longitude_kantor` DECIMAL(11, 8) NOT NULL DEFAULT 108.22251010,
    `radius_meter` INT NOT NULL DEFAULT 150 COMMENT 'Radius validasi GPS absen manual (meter)',
    `qr_wajib_gps` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = wajib validasi radius GPS saat absen QR Code, 0 = nonaktif',
    `updated_by` INT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_jadwal_updater` FOREIGN KEY (`updated_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 3. TABEL ABSENSI (Rekap kehadiran sah)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `absensi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `jam_masuk` TIME DEFAULT NULL,
    `jam_pulang` TIME DEFAULT NULL,
    `metode` ENUM('FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR', 'IZIN', 'SAKIT', 'CUTI') NOT NULL DEFAULT 'FINGERPRINT',
    `metode_pulang` ENUM('FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR', 'IZIN', 'SAKIT', 'CUTI') DEFAULT NULL,
    `status_kehadiran` ENUM('TEPAT_WAKTU', 'TERLAMBAT', 'TIDAK_HADIR', 'IZIN', 'SAKIT', 'CUTI') NOT NULL DEFAULT 'TEPAT_WAKTU',
    `menit_terlambat` INT NOT NULL DEFAULT 0,
    `keterangan` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_pegawai_tanggal` (`pegawai_id`, `tanggal`),
    KEY `idx_absensi_tanggal` (`tanggal`),
    KEY `idx_absensi_metode` (`metode`),
    CONSTRAINT `fk_absensi_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 4. TABEL ABSENSI MANUAL (Pengajuan darurat via web + verifikasi)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `absensi_manual` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `waktu_pengajuan` TIME NOT NULL,
    `jenis` ENUM('MASUK', 'PULANG') NOT NULL,
    `alasan` ENUM(
        'Tangan Luka',
        'Sidik Jari Tidak Terbaca',
        'Disabilitas / Tidak Bisa Menggunakan Tangan',
        'Mesin Error',
        'Lainnya'
    ) NOT NULL,
    `keterangan` TEXT NOT NULL,
    `foto_selfie` VARCHAR(255) NOT NULL,
    `foto_bukti` VARCHAR(255) NOT NULL,
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `jarak_meter` INT NOT NULL DEFAULT 0,
    `status_approval` ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
    `approved_by` INT DEFAULT NULL,
    `catatan_approval` TEXT DEFAULT NULL,
    `approved_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_manual_status` (`status_approval`),
    KEY `idx_manual_tanggal` (`tanggal`),
    CONSTRAINT `fk_manual_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_manual_approver` FOREIGN KEY (`approved_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 5. TABEL LOG IMPORT FINGERPRINT
-- ==========================================================
CREATE TABLE IF NOT EXISTS `fingerprint_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_file` VARCHAR(255) NOT NULL,
    `merk_mesin` VARCHAR(50) NOT NULL,
    `total_baris` INT NOT NULL DEFAULT 0,
    `berhasil` INT NOT NULL DEFAULT 0,
    `gagal` INT NOT NULL DEFAULT 0,
    `uploaded_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_fp_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 6. TABEL QR TOKENS (Token dinamis QR Code Kantor Desa)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `qr_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `tanggal` DATE NOT NULL,
    `created_by` INT DEFAULT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_qr_expires` (`expires_at`),
    KEY `idx_qr_tanggal` (`tanggal`),
    CONSTRAINT `fk_qr_creator` FOREIGN KEY (`created_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 7. TABEL DINAS LUAR (Perjalanan Dinas Luar Kota + Verifikasi)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `dinas_luar` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `tanggal_mulai` DATE NOT NULL,
    `tanggal_selesai` DATE NOT NULL,
    `tujuan_instansi` VARCHAR(150) NOT NULL,
    `kota_lokasi` VARCHAR(100) NOT NULL,
    `keperluan` TEXT NOT NULL,
    `nomor_spt` VARCHAR(100) DEFAULT NULL,
    `foto_spt` VARCHAR(255) NOT NULL,
    `foto_kegiatan` VARCHAR(255) NOT NULL,
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `jarak_kantor_meter` INT NOT NULL DEFAULT 0,
    `status_approval` ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
    `approved_by` INT DEFAULT NULL,
    `catatan_approval` TEXT DEFAULT NULL,
    `approved_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_dl_status` (`status_approval`),
    KEY `idx_dl_tanggal` (`tanggal_mulai`, `tanggal_selesai`),
    CONSTRAINT `fk_dl_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dl_approver` FOREIGN KEY (`approved_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 8. TABEL IZIN / SAKIT / CUTI
-- ==========================================================
CREATE TABLE IF NOT EXISTS `izin_cuti` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `jenis` ENUM('IZIN', 'SAKIT', 'CUTI') NOT NULL,
    `tanggal_mulai` DATE NOT NULL,
    `tanggal_selesai` DATE NOT NULL,
    `alasan` TEXT NOT NULL,
    `lampiran` VARCHAR(255) DEFAULT NULL,
    `status_approval` ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
    `approved_by` INT DEFAULT NULL,
    `catatan_approval` TEXT DEFAULT NULL,
    `approved_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_ic_status` (`status_approval`),
    KEY `idx_ic_tanggal` (`tanggal_mulai`, `tanggal_selesai`),
    CONSTRAINT `fk_ic_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ic_approver` FOREIGN KEY (`approved_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 9. TABEL HARI LIBUR NASIONAL / LIBUR DESA
-- ==========================================================
CREATE TABLE IF NOT EXISTS `hari_libur` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tanggal` DATE NOT NULL UNIQUE,
    `keterangan` VARCHAR(150) NOT NULL,
    `jenis` ENUM('NASIONAL', 'CUTI_BERSAMA', 'DESA') NOT NULL DEFAULT 'NASIONAL',
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_libur_creator` FOREIGN KEY (`created_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 10. TABEL LOGIN ATTEMPTS (Proteksi Brute-Force Login)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `identifier` VARCHAR(100) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `failed_count` INT NOT NULL DEFAULT 0,
    `last_failed_at` DATETIME DEFAULT NULL,
    `locked_until` DATETIME DEFAULT NULL,
    UNIQUE KEY `uniq_login_attempt` (`identifier`, `ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 11. TABEL AUDIT LOG AKTIVITAS ADMIN & VERIFIKATOR
-- ==========================================================
CREATE TABLE IF NOT EXISTS `audit_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `user_nama` VARCHAR(100) NOT NULL,
    `aksi` VARCHAR(80) NOT NULL,
    `target` VARCHAR(120) DEFAULT NULL,
    `detail` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_audit_created` (`created_at`),
    KEY `idx_audit_aksi` (`aksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- DATA DUMMY AWAL
-- Password semua akun dummy: password
-- Hash bcrypt valid PHP ($2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi)
-- ==========================================================

-- 1 Admin + 1 Kepala Desa + 6 Pegawai Desa Neglasari
INSERT INTO `pegawai`
(`id`, `nik`, `nama`, `jabatan`, `sub_jabatan`, `fingerprint_id`, `no_hp`, `alamat`, `username`, `password`, `role`, `status_aktif`, `catatan_kondisi`)
VALUES
-- 1. Admin / Operator Desa
(1, '3204100101900001', 'Ahmad Fauzi', 'Staff', 'Admin / Operator Desa', '1001', '081234560001', 'Kp. Neglasari RT 01/RW 01, Desa Neglasari', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 'Operator Sistem SIABDES'),

-- 2. Kepala Desa
(2, '3204101505750002', 'H. Asep Suryana, S.IP', 'Kepala Desa', 'Kepala Desa Neglasari', '1002', '081234560002', 'Jl. Raya Neglasari No. 01, Desa Neglasari', 'kades', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kepala_desa', 1, NULL),

-- 3. Pegawai 1 - Sekdes
(3, '3204102003820003', 'Dedi Kusnadi, S.Sos', 'Sekdes', 'Sekretaris Desa', '1003', '081234560003', 'Kp. Sukamaju RT 02/RW 01, Desa Neglasari', 'sekdes', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1, NULL),

-- 4. Pegawai 2 - Kaur Keuangan
(4, '3204105208880004', 'Siti Nurhaliza, S.E.', 'Kaur', 'Kaur Keuangan', '1004', '081234560004', 'Kp. Cibeureum RT 03/RW 02, Desa Neglasari', 'kaur_keu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1, NULL),

-- 5. Pegawai 3 - Kaur Umum
(5, '3204101104850005', 'Budi Santoso', 'Kaur', 'Kaur Tata Usaha & Umum', '1005', '081234560005', 'Kp. Neglasari RT 04/RW 02, Desa Neglasari', 'kaur_umum', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1, NULL),

-- 6. Pegawai 4 - Kadus I
(6, '3204100809800006', 'Ujang Rahmat', 'Kadus', 'Kepala Dusun I', '1006', '081234560006', 'Dusun I RT 01/RW 03, Desa Neglasari', 'kadus1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1, NULL),

-- 7. Pegawai 5 - Kadus II (CONTOH PEGAWAI TANGAN LUKA -> SERING ABSEN MANUAL)
(7, '3204102511840007', 'Hendra Wijaya', 'Kadus', 'Kepala Dusun II', '1007', '081234560007', 'Dusun II RT 02/RW 04, Desa Neglasari', 'kadus2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1, 'Tangan kanan luka akibat kerja bakti, sidik jari sulit terbaca mesin (sering absen manual)'),

-- 8. Pegawai 6 - Staff Pelayanan
(8, '3204106407950008', 'Rina Marlina', 'Staff', 'Staff Pelayanan Masyarakat', '1008', '081234560008', 'Kp. Babakan RT 01/RW 05, Desa Neglasari', 'staff1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1, NULL);

-- Jadwal Kerja Default Kantor Desa Neglasari
INSERT INTO `jadwal_kerja`
(`id`, `nama_jadwal`, `jam_masuk`, `jam_pulang`, `toleransi_telat`, `hari_kerja`, `latitude_kantor`, `longitude_kantor`, `radius_meter`, `updated_by`)
VALUES
(1, 'Jam Kerja Resmi Kantor Desa Neglasari', '08:00:00', '16:00:00', 15, 'Senin,Selasa,Rabu,Kamis,Jumat', -7.46684070, 108.22251010, 150, 1);

-- Data Dummy Riwayat Absensi (2 Hari Lalu, Kemarin, dan Hari Ini)
INSERT INTO `absensi`
(`pegawai_id`, `tanggal`, `jam_masuk`, `jam_pulang`, `metode`, `metode_pulang`, `status_kehadiran`, `menit_terlambat`, `keterangan`)
VALUES
-- 2 Hari Lalu
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:50:00', '16:10:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:55:00', '16:05:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:20:00', '16:02:00', 'FINGERPRINT', 'FINGERPRINT', 'TERLAMBAT', 20, 'Import Fingerprint'),
(5, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:45:00', '16:00:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(6, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:05:00', '16:15:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(7, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:58:00', '16:04:00', 'MANUAL', 'MANUAL', 'TEPAT_WAKTU', 0, 'Disetujui: Tangan kanan masih diperban, tidak bisa scan sidik jari'),
(8, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:52:00', '16:01:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),

-- Kemarin
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:48:00', '16:20:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:59:00', '16:05:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:50:00', '16:00:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:25:00', '16:10:00', 'FINGERPRINT', 'FINGERPRINT', 'TERLAMBAT', 25, 'Import Fingerprint'),
(6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:10:00', '16:00:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(7, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:04:00', '16:02:00', 'MANUAL', 'MANUAL', 'TEPAT_WAKTU', 0, 'Disetujui: Luka di jari telunjuk & ibu jari masih basah'),
(8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:57:00', '16:08:00', 'FINGERPRINT', 'FINGERPRINT', 'TEPAT_WAKTU', 0, 'Import Fingerprint'),

-- Hari Ini
(2, CURDATE(), '07:45:00', NULL, 'FINGERPRINT', NULL, 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(3, CURDATE(), '07:52:00', NULL, 'FINGERPRINT', NULL, 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(4, CURDATE(), '08:02:00', NULL, 'FINGERPRINT', NULL, 'TEPAT_WAKTU', 0, 'Import Fingerprint'),
(5, CURDATE(), '08:22:00', NULL, 'FINGERPRINT', NULL, 'TERLAMBAT', 22, 'Import Fingerprint'),
(8, CURDATE(), '07:59:00', NULL, 'FINGERPRINT', NULL, 'TEPAT_WAKTU', 0, 'Import Fingerprint');

-- Data Dummy Pengajuan Absensi Manual (Termasuk contoh Hendra Wijaya & status MENUNGGU hari ini)
INSERT INTO `absensi_manual`
(`pegawai_id`, `tanggal`, `waktu_pengajuan`, `jenis`, `alasan`, `keterangan`, `foto_selfie`, `foto_bukti`, `latitude`, `longitude`, `jarak_meter`, `status_approval`, `approved_by`, `catatan_approval`, `approved_at`)
VALUES
(7, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:58:00', 'MASUK', 'Tangan Luka', 'Tangan kanan masih diperban setelah kerja bakti saluran irigasi, mesin tidak mendeteksi jari.', 'demo_selfie.svg', 'demo_bukti.svg', -6.91741000, 107.61910000, 12, 'DISETUJUI', 2, 'Terverifikasi hadir di kantor desa, lekas sembuh Pak Hendra.', CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 08:15:00')),
(7, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:04:00', 'MASUK', 'Tangan Luka', 'Luka jahitan di jari telunjuk dan jempol kanan belum kering sehingga absen via web.', 'demo_selfie.svg', 'demo_bukti.svg', -6.91748000, 107.61915000, 8, 'DISETUJUI', 1, 'Foto selfie & bukti valid, posisi di halaman kantor desa.', CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 08:20:00')),
(7, CURDATE(), '07:56:00', 'MASUK', 'Tangan Luka', 'Masih menggunakan perban di tangan kanan, mohon verifikasi kehadiran pagi ini.', 'demo_selfie.svg', 'demo_bukti.svg', -6.91745000, 107.61911000, 5, 'MENUNGGU', NULL, NULL, NULL),
(6, CURDATE(), '08:09:00', 'MASUK', 'Sidik Jari Tidak Terbaca', 'Sidik jari basah habis hujan dan berulang kali ditolak sensor mesin fingerprint.', 'demo_selfie.svg', 'demo_bukti.svg', -6.91750000, 107.61914000, 18, 'MENUNGGU', NULL, NULL, NULL);
