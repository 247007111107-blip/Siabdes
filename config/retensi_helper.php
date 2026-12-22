<?php
// File ini untuk mengelola retensi data otomatis (1 atau 2 tahun) & pembersihan file upload lama agar hemat penyimpanan hosting

/**
 * Menghitung total ukuran file (byte) dalam suatu direktori secara aman
 */
function hitungUkuranFolderBytes(string $dir): array
{
    if (!is_dir($dir)) {
        return ['bytes' => 0, 'files' => 0];
    }

    $bytes = 0;
    $files = 0;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $fileInfo) {
        if ($fileInfo->isFile()) {
            $name = $fileInfo->getFilename();
            if ($name === '.htaccess' || $name === 'index.php' || $name === '.gitkeep') {
                continue;
            }
            $bytes += (int)$fileInfo->getSize();
            $files++;
        }
    }
    return ['bytes' => $bytes, 'files' => $files];
}

/**
 * Format byte ke satuan mudah dibaca (KB / MB / GB)
 */
function formatUkuranByte(int $bytes): string
{
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Menghapus 1 file lampiran di dalam assets/uploads/<subFolder>/ secara aman
 */
function hapusFileUploadJikaAda(string $subFolder, ?string $filename): int
{
    if (empty($filename)) {
        return 0;
    }
    $safe = basename($filename);
    if ($safe === '' || $safe === '.htaccess' || $safe === 'index.php') {
        return 0;
    }
    $full = ROOT_PATH . '/assets/uploads/' . trim($subFolder, '/') . '/' . $safe;
    if (is_file($full)) {
        $size = (int)@filesize($full);
        if (@unlink($full)) {
            return max(1, $size);
        }
    }
    return 0;
}

/**
 * Ringkasan penggunaan penyimpanan server & estimasi data lama yang siap dibersihkan
 */
function getRingkasanPenyimpanan(PDO $pdo, int $retensiTahun): array
{
    $uploadBase   = ROOT_PATH . '/assets/uploads';
    $profilStat   = hitungUkuranFolderBytes($uploadBase . '/profil');
    $lampiranDirs = ['selfie', 'bukti', 'spt', 'dinas_luar', 'izin_cuti'];
    $lampBytes    = 0;
    $lampFiles    = 0;

    foreach ($lampiranDirs as $sub) {
        $st = hitungUkuranFolderBytes($uploadBase . '/' . $sub);
        $lampBytes += $st['bytes'];
        $lampFiles += $st['files'];
    }

    $totalBytes = $profilStat['bytes'] + $lampBytes;
    $totalFiles = $profilStat['files'] + $lampFiles;

    $cutoffDate = $retensiTahun > 0 ? date('Y-m-d', strtotime("-{$retensiTahun} years")) : null;
    $cutoffDt   = $retensiTahun > 0 ? date('Y-m-d H:i:s', strtotime("-{$retensiTahun} years")) : null;

    $lama = [
        'absensi'         => 0,
        'absensi_manual'  => 0,
        'dinas_luar'      => 0,
        'izin_cuti'       => 0,
        'fingerprint_log' => 0,
        'audit_log'       => 0,
        'total_baris'     => 0,
    ];

    if ($retensiTahun > 0) {
        try {
            $q1 = $pdo->prepare('SELECT COUNT(*) FROM absensi WHERE tanggal < :c');
            $q1->execute([':c' => $cutoffDate]);
            $lama['absensi'] = (int)$q1->fetchColumn();

            $q2 = $pdo->prepare('SELECT COUNT(*) FROM absensi_manual WHERE tanggal < :c');
            $q2->execute([':c' => $cutoffDate]);
            $lama['absensi_manual'] = (int)$q2->fetchColumn();

            $q3 = $pdo->prepare('SELECT COUNT(*) FROM dinas_luar WHERE tanggal_selesai < :c');
            $q3->execute([':c' => $cutoffDate]);
            $lama['dinas_luar'] = (int)$q3->fetchColumn();

            $q4 = $pdo->prepare('SELECT COUNT(*) FROM izin_cuti WHERE tanggal_selesai < :c');
            $q4->execute([':c' => $cutoffDate]);
            $lama['izin_cuti'] = (int)$q4->fetchColumn();

            $q5 = $pdo->prepare('SELECT COUNT(*) FROM fingerprint_log WHERE created_at < :c');
            $q5->execute([':c' => $cutoffDt]);
            $lama['fingerprint_log'] = (int)$q5->fetchColumn();

            $q6 = $pdo->prepare('SELECT COUNT(*) FROM audit_log WHERE created_at < :c');
            $q6->execute([':c' => $cutoffDt]);
            $lama['audit_log'] = (int)$q6->fetchColumn();

            $lama['total_baris'] = $lama['absensi'] + $lama['absensi_manual'] + $lama['dinas_luar']
                + $lama['izin_cuti'] + $lama['fingerprint_log'] + $lama['audit_log'];
        } catch (Throwable $e) {
            // Abaikan jika tabel belum tersedia
        }
    }

    return [
        'total_bytes'    => $totalBytes,
        'total_files'    => $totalFiles,
        'profil_bytes'   => $profilStat['bytes'],
        'profil_files'   => $profilStat['files'],
        'lampiran_bytes' => $lampBytes,
        'lampiran_files' => $lampFiles,
        'cutoff_date'    => $cutoffDate,
        'data_lama'      => $lama,
    ];
}

/**
 * Menjalankan pembersihan otomatis data & file upload yang melewati batas retensi (1 atau 2 tahun).
 * - Aman untuk shared hosting biasa: berjalan otomatis maks 1x per 24 jam (lazy auto-cleanup) atau paksa via Admin/Cron.
 * - TIDAK PERNAH menghapus data pegawai, jadwal kerja, hari libur, atau pas foto profil (assets/uploads/profil/).
 */
function jalankanAutoCleanup(PDO $pdo, ?int $overrideTahun = null, bool $force = false, ?array $actor = null): array
{
    $hasil = [
        'ran'            => false,
        'retensi_tahun'  => 0,
        'cutoff_date'    => null,
        'rows_deleted'   => 0,
        'files_deleted'  => 0,
        'bytes_freed'    => 0,
    ];

    try {
        ensureExtendedSchema($pdo);
        $jadwal = getJadwalKerja($pdo);

        $retensiTahun = $overrideTahun !== null
            ? $overrideTahun
            : (int)($jadwal['retensi_tahun'] ?? 1);

        if (!in_array($retensiTahun, [0, 1, 2], true)) {
            $retensiTahun = 1;
        }
        $hasil['retensi_tahun'] = $retensiTahun;

        // Jika fitur auto-hapus dinonaktifkan (0), hentikan
        if ($retensiTahun <= 0) {
            return $hasil;
        }

        // Batasi eksekusi otomatis maksimal 1x dalam 24 jam agar tidak membebani hosting
        if (!$force && !empty($jadwal['last_cleanup_at'])) {
            $lastTs = strtotime((string)$jadwal['last_cleanup_at']);
            if ($lastTs !== false && (time() - $lastTs) < 86400) {
                return $hasil;
            }
        }

        $cutoffTs   = strtotime("-{$retensiTahun} years");
        $cutoffDate = date('Y-m-d', $cutoffTs);
        $cutoffDt   = date('Y-m-d H:i:s', $cutoffTs);
        $hasil['cutoff_date'] = $cutoffDate;

        $filesDeleted = 0;
        $bytesFreed   = 0;
        $rowsDeleted  = 0;

        // 1. Hapus file fisik & baris lama dari absensi_manual
        $stMan = $pdo->prepare('SELECT foto_selfie, foto_bukti FROM absensi_manual WHERE tanggal < :c');
        $stMan->execute([':c' => $cutoffDate]);
        foreach ($stMan->fetchAll() as $row) {
            $b1 = hapusFileUploadJikaAda('selfie', $row['foto_selfie'] ?? null);
            if ($b1 > 0) { $filesDeleted++; $bytesFreed += $b1; }
            $b2 = hapusFileUploadJikaAda('bukti', $row['foto_bukti'] ?? null);
            if ($b2 > 0) { $filesDeleted++; $bytesFreed += $b2; }
        }
        $delMan = $pdo->prepare('DELETE FROM absensi_manual WHERE tanggal < :c');
        $delMan->execute([':c' => $cutoffDate]);
        $rowsDeleted += $delMan->rowCount();

        // 2. Hapus file fisik & baris lama dari dinas_luar
        $stDl = $pdo->prepare('SELECT foto_spt, foto_kegiatan FROM dinas_luar WHERE tanggal_selesai < :c');
        $stDl->execute([':c' => $cutoffDate]);
        foreach ($stDl->fetchAll() as $row) {
            $b1 = hapusFileUploadJikaAda('spt', $row['foto_spt'] ?? null);
            if ($b1 > 0) { $filesDeleted++; $bytesFreed += $b1; }
            $b2 = hapusFileUploadJikaAda('dinas_luar', $row['foto_kegiatan'] ?? null);
            if ($b2 > 0) { $filesDeleted++; $bytesFreed += $b2; }
        }
        $delDl = $pdo->prepare('DELETE FROM dinas_luar WHERE tanggal_selesai < :c');
        $delDl->execute([':c' => $cutoffDate]);
        $rowsDeleted += $delDl->rowCount();

        // 3. Hapus file fisik & baris lama dari izin_cuti
        $stIc = $pdo->prepare('SELECT lampiran FROM izin_cuti WHERE tanggal_selesai < :c');
        $stIc->execute([':c' => $cutoffDate]);
        foreach ($stIc->fetchAll() as $row) {
            $b1 = hapusFileUploadJikaAda('izin_cuti', $row['lampiran'] ?? null);
            if ($b1 > 0) { $filesDeleted++; $bytesFreed += $b1; }
        }
        $delIc = $pdo->prepare('DELETE FROM izin_cuti WHERE tanggal_selesai < :c');
        $delIc->execute([':c' => $cutoffDate]);
        $rowsDeleted += $delIc->rowCount();

        // 4. Hapus baris lama dari absensi, fingerprint_log, audit_log
        $delAbs = $pdo->prepare('DELETE FROM absensi WHERE tanggal < :c');
        $delAbs->execute([':c' => $cutoffDate]);
        $rowsDeleted += $delAbs->rowCount();

        $delFp = $pdo->prepare('DELETE FROM fingerprint_log WHERE created_at < :c');
        $delFp->execute([':c' => $cutoffDt]);
        $rowsDeleted += $delFp->rowCount();

        $delAud = $pdo->prepare('DELETE FROM audit_log WHERE created_at < :c');
        $delAud->execute([':c' => $cutoffDt]);
        $rowsDeleted += $delAud->rowCount();

        // 5. Bersihkan token QR kadaluarsa (> 7 hari) & catatan login gagal lama (> 30 hari)
        $rowsDeleted += (int)$pdo->exec('DELETE FROM qr_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $rowsDeleted += (int)$pdo->exec('DELETE FROM login_attempts WHERE last_failed_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');

        // 6. Sapu file sisa/yatim di folder lampiran absensi yang sudah lebih tua dari batas retensi (JANGAN sentuh folder profil/)
        $lampiranDirs = ['selfie', 'bukti', 'spt', 'dinas_luar', 'izin_cuti'];
        foreach ($lampiranDirs as $sub) {
            $dirPath = ROOT_PATH . '/assets/uploads/' . $sub;
            if (!is_dir($dirPath)) {
                continue;
            }
            foreach (scandir($dirPath) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..' || $entry === '.htaccess' || $entry === 'index.php' || $entry === '.gitkeep') {
                    continue;
                }
                $full = $dirPath . '/' . $entry;
                if (is_file($full) && (@filemtime($full) ?: time()) < $cutoffTs) {
                    $sz = (int)@filesize($full);
                    if (@unlink($full)) {
                        $filesDeleted++;
                        $bytesFreed += $sz;
                    }
                }
            }
        }

        // 7. Catat waktu pembersihan terakhir pada jadwal_kerja
        $pdo->prepare('UPDATE jadwal_kerja SET last_cleanup_at = NOW() WHERE id = :id')
            ->execute([':id' => (int)($jadwal['id'] ?? 1)]);

        $hasil['ran']           = true;
        $hasil['rows_deleted']  = $rowsDeleted;
        $hasil['files_deleted'] = $filesDeleted;
        $hasil['bytes_freed']   = $bytesFreed;

        if ($force || $rowsDeleted > 0 || $filesDeleted > 0) {
            $modeLabel = $force ? 'Manual Admin' : 'Otomatis Harian';
            catatAudit(
                $pdo,
                $actor,
                'CLEANUP_RETENSI',
                "Retensi {$retensiTahun} Tahun (< {$cutoffDate})",
                "{$modeLabel}: {$rowsDeleted} baris DB & {$filesDeleted} file lampiran dihapus (hemat " . formatUkuranByte($bytesFreed) . ")."
            );
        }
    } catch (Throwable $e) {
        // Pembersihan otomatis tidak boleh mengganggu halaman utama
    }

    return $hasil;
}
