-- File ini untuk membuat struktur database produksi SIABDES - Pemerintah Desa Neglasari, Kec. Jatiwaras, Kab. Tasikmalaya
-- Tanpa data dummy pegawai/absensi: hanya menyertakan 1 akun Admin awal dan pengaturan default Kantor Desa Neglasari.

CREATE DATABASE IF NOT EXISTS `siabdes_neglasari`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `siabdes_neglasari`;

-- ==========================================================
-- 1. TABEL PEGAWAI (Menyimpan data akun & perangkat desa)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `pegawai` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nik` VARCHAR(30) NOT NULL UNIQUE COMMENT 'NIPD (Nomor Induk Perangkat Desa)',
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
    `radius_meter` INT NOT NULL DEFAULT 150 COMMENT 'Radius validasi GPS absen manual & QR (meter)',
    `qr_wajib_gps` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_by` INT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_jadwal_updater` FOREIGN KEY (`updated_by`) REFERENCES `pegawai`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- 3. TABEL ABSENSI (Rekap kehadiran sah: FINGERPRINT, QR_CODE, MANUAL, DINAS_LUAR)
-- ==========================================================
CREATE TABLE IF NOT EXISTS `absensi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `jam_masuk` TIME DEFAULT NULL,
    `jam_pulang` TIME DEFAULT NULL,
    `metode` ENUM('FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR') NOT NULL DEFAULT 'FINGERPRINT',
    `metode_pulang` ENUM('FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR') DEFAULT NULL,
    `status_kehadiran` ENUM('TEPAT_WAKTU', 'TERLAMBAT', 'TIDAK_HADIR') NOT NULL DEFAULT 'TEPAT_WAKTU',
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
-- 5. TABEL DINAS LUAR (Pengajuan perjalanan dinas / tugas luar kota)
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
-- 6. TABEL LOG IMPORT FINGERPRINT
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
-- 7. TABEL QR TOKENS (Token dinamis QR Code Kantor Desa)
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
-- DATA AWAL PRODUKSI (1 AKUN ADMIN + 1 JADWAL RESMI KANTOR)
-- Login awal: username = admin | password = password
-- PENTING: Segera ubah NIPD, Nama, Pas Foto, dan Password Admin melalui menu Data Pegawai setelah login pertama!
-- ==========================================================
INSERT INTO `pegawai`
(`id`, `nik`, `nama`, `jabatan`, `sub_jabatan`, `fingerprint_id`, `no_hp`, `alamat`, `username`, `password`, `role`, `status_aktif`, `catatan_kondisi`, `foto_profil`)
VALUES
(1, '3206000000000001', 'Admin Desa Neglasari', 'Staff', 'Admin / Operator Sistem', NULL, NULL, 'Kantor Desa Neglasari, Kec. Jatiwaras, Kab. Tasikmalaya', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, NULL, NULL);

INSERT INTO `jadwal_kerja`
(`id`, `nama_jadwal`, `jam_masuk`, `jam_pulang`, `toleransi_telat`, `hari_kerja`, `latitude_kantor`, `longitude_kantor`, `radius_meter`, `qr_wajib_gps`, `updated_by`)
VALUES
(1, 'Jam Kerja Resmi Kantor Desa Neglasari', '08:00:00', '16:00:00', 15, 'Senin,Selasa,Rabu,Kamis,Jumat', -7.46684070, 108.22251010, 150, 1, 1);
