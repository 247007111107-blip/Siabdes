<?php
// File ini untuk memproses file upload fingerprint (CSV / XLSX), mencocokkan Fingerprint ID pegawai, dan menyimpannya ke tabel absensi dengan metode FINGERPRINT

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';
require_once __DIR__ . '/../config/fingerprint_parser.php';

$currentUser = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan import tidak valid.');
    redirect('pages/fingerprint_import.php');
}

if (!isset($_FILES['file_fingerprint']) || $_FILES['file_fingerprint']['error'] !== UPLOAD_ERR_OK) {
    setFlash('error', 'File fingerprint wajib dipilih dan berhasil diunggah.');
    redirect('pages/fingerprint_import.php');
}

$file     = $_FILES['file_fingerprint'];
$fileName = basename($file['name']);
$ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if (!in_array($ext, ['csv', 'xlsx', 'txt'], true)) {
    setFlash('error', 'Format file tidak didukung. Gunakan file .CSV, .XLSX, atau .TXT.');
    redirect('pages/fingerprint_import.php');
}

if ($file['size'] > 50 * 1024 * 1024) {
    setFlash('error', 'Ukuran file maksimal 50 MB.');
    redirect('pages/fingerprint_import.php');
}

$fpConfig  = require __DIR__ . '/../config/fingerprint_config.php';
$brandKey  = trim($_POST['brand'] ?? $fpConfig['active_brand']);
$brandSpec = $fpConfig['brands'][$brandKey] ?? $fpConfig['brands'][$fpConfig['active_brand']];

try {
    $rows = parseFileFingerprint($file['tmp_name'], $ext, $brandSpec['delimiter']);
} catch (Throwable $e) {
    setFlash('error', 'Gagal membaca file: ' . $e->getMessage());
    redirect('pages/fingerprint_import.php');
}

if (empty($rows)) {
    setFlash('error', 'File kosong atau tidak memiliki baris data yang valid.');
    redirect('pages/fingerprint_import.php');
}

// Ambil peta fingerprint_id => pegawai_id (hanya pegawai berstatus AKTIF)
$pegawaiMap = [];
$stmtPeg = $pdo->query('SELECT id, fingerprint_id FROM pegawai WHERE status_aktif = 1 AND fingerprint_id IS NOT NULL AND fingerprint_id <> ""');
foreach ($stmtPeg->fetchAll() as $p) {
    $pegawaiMap[trim((string)$p['fingerprint_id'])] = (int)$p['id'];
}

$jadwal = getJadwalKerja($pdo);
$startIdx = !empty($brandSpec['skip_header']) ? 1 : 0;

$totalBaris = 0;
$gagal      = 0;
$grouped    = []; // [pegawai_id][tanggal] => ['masuk' => ..., 'pulang' => ..., 'all' => [...]]

for ($i = $startIdx; $i < count($rows); $i++) {
    $row = $rows[$i];
    $totalBaris++;

    $fpId = trim((string)($row[$brandSpec['id_col']] ?? ''));
    if ($fpId === '' || !isset($pegawaiMap[$fpId])) {
        $gagal++;
        continue;
    }

    $rawDt   = $brandSpec['datetime_col'] !== null ? ($row[$brandSpec['datetime_col']] ?? null) : null;
    $rawDate = $brandSpec['date_col'] !== null ? ($row[$brandSpec['date_col']] ?? null) : null;
    $rawTime = $brandSpec['time_col'] !== null ? ($row[$brandSpec['time_col']] ?? null) : null;

    $dt = parseDateTimeFingerprint($rawDt, $rawDate, $rawTime);
    if (!$dt) {
        $gagal++;
        continue;
    }

    $pegawaiId = $pegawaiMap[$fpId];
    $tanggal   = $dt['tanggal'];
    $waktu     = $dt['waktu'];

    if (!isset($grouped[$pegawaiId][$tanggal])) {
        $grouped[$pegawaiId][$tanggal] = ['masuk' => null, 'pulang' => null, 'all' => []];
    }
    $grouped[$pegawaiId][$tanggal]['all'][] = $waktu;

    if ($brandSpec['status_col'] !== null && isset($row[$brandSpec['status_col']])) {
        $statusCode = strtolower(trim((string)$row[$brandSpec['status_col']]));
        if (in_array($statusCode, $brandSpec['in_codes'], true)) {
            if ($grouped[$pegawaiId][$tanggal]['masuk'] === null || $waktu < $grouped[$pegawaiId][$tanggal]['masuk']) {
                $grouped[$pegawaiId][$tanggal]['masuk'] = $waktu;
            }
        } elseif (in_array($statusCode, $brandSpec['out_codes'], true)) {
            if ($grouped[$pegawaiId][$tanggal]['pulang'] === null || $waktu > $grouped[$pegawaiId][$tanggal]['pulang']) {
                $grouped[$pegawaiId][$tanggal]['pulang'] = $waktu;
            }
        }
    }
}

$berhasil = 0;
$stmtCek = $pdo->prepare('SELECT id, jam_masuk, jam_pulang, metode, metode_pulang, keterangan FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
$stmtInsert = $pdo->prepare(
    'INSERT INTO absensi (pegawai_id, tanggal, jam_masuk, jam_pulang, metode, metode_pulang, status_kehadiran, menit_terlambat, keterangan)
     VALUES (:pid, :tgl, :masuk, :pulang, "FINGERPRINT", :mpulang, :status, :telat, :ket)'
);
$stmtUpdate = $pdo->prepare(
    'UPDATE absensi SET
        jam_masuk = COALESCE(:masuk, jam_masuk),
        jam_pulang = COALESCE(:pulang, jam_pulang),
        metode = :metode,
        metode_pulang = :mpulang,
        status_kehadiran = :status,
        menit_terlambat = :telat,
        keterangan = :ket
     WHERE id = :id'
);

foreach ($grouped as $pegawaiId => $dates) {
    foreach ($dates as $tanggal => $item) {
        sort($item['all']);
        $jamMasuk  = $item['masuk'] ?? $item['all'][0];
        $jamPulang = $item['pulang'];
        if ($jamPulang === null && count($item['all']) > 1) {
            $jamPulang = end($item['all']);
        }

        $eval = hitungStatusKehadiran($jamMasuk, $jadwal);

        $stmtCek->execute([':pid' => $pegawaiId, ':tgl' => $tanggal]);
        $existing = $stmtCek->fetch();

        if (!$existing) {
            $stmtInsert->execute([
                ':pid'     => $pegawaiId,
                ':tgl'     => $tanggal,
                ':masuk'   => $jamMasuk,
                ':pulang'  => $jamPulang,
                ':mpulang' => $jamPulang ? 'FINGERPRINT' : null,
                ':status'  => $eval['status'],
                ':telat'   => $eval['menit_terlambat'],
                ':ket'     => 'Import Fingerprint (' . strtoupper($brandKey) . ')',
            ]);
        } else {
            // Jangan menimpa status khusus yang sudah disetujui (DINAS_LUAR, IZIN, SAKIT, CUTI)
            if (in_array($existing['metode'], ['DINAS_LUAR', 'IZIN', 'SAKIT', 'CUTI'], true)) {
                continue;
            }
            // Jangan menimpa metode MANUAL/QR_CODE jika jam masuk sebelumnya sudah lebih awal/sama
            $fpMasukDipakai = empty($existing['jam_masuk']) || ($jamMasuk < $existing['jam_masuk']);
            $finalMasuk     = $fpMasukDipakai ? $jamMasuk : $existing['jam_masuk'];
            $finalMetode    = $fpMasukDipakai ? 'FINGERPRINT' : $existing['metode'];

            $fpPulangDipakai = $jamPulang !== null && (empty($existing['jam_pulang']) || $jamPulang > $existing['jam_pulang']);
            $finalPulang     = $fpPulangDipakai ? $jamPulang : $existing['jam_pulang'];
            $finalMPulang    = $fpPulangDipakai ? 'FINGERPRINT' : $existing['metode_pulang'];

            $evalUpdate = hitungStatusKehadiran($finalMasuk, $jadwal);
            $ketFinal   = $fpMasukDipakai
                ? ('Sinkronisasi Fingerprint (' . strtoupper($brandKey) . ')')
                : ($existing['keterangan'] ?: 'Sinkronisasi Fingerprint (' . strtoupper($brandKey) . ')');

            $stmtUpdate->execute([
                ':masuk'   => $finalMasuk,
                ':pulang'  => $finalPulang,
                ':metode'  => $finalMetode,
                ':mpulang' => $finalMPulang,
                ':status'  => $evalUpdate['status'],
                ':telat'   => $evalUpdate['menit_terlambat'],
                ':ket'     => $ketFinal,
                ':id'      => $existing['id'],
            ]);
        }
        $berhasil++;
    }
}

// Catat log import
$stmtLog = $pdo->prepare(
    'INSERT INTO fingerprint_log (nama_file, merk_mesin, total_baris, berhasil, gagal, uploaded_by)
     VALUES (:file, :merk, :total, :ok, :fail, :uid)'
);
$stmtLog->execute([
    ':file'  => $fileName,
    ':merk'  => $brandKey,
    ':total' => $totalBaris,
    ':ok'    => $berhasil,
    ':fail'  => $gagal,
    ':uid'   => $currentUser['id'],
]);

catatAudit($pdo, $currentUser, 'IMPORT_FINGERPRINT', $fileName, "Merk: {$brandKey}, Berhasil: {$berhasil}, Dilewati: {$gagal}");

setFlash(
    'success',
    "Import Fingerprint selesai! {$berhasil} rekap harian pegawai berhasil disinkronkan (dari {$totalBaris} baris, {$gagal} baris dilewati/ID tidak cocok)."
);
redirect('pages/fingerprint_import.php');
