<?php
// File ini untuk memproses absensi pegawai melalui scan QR Code Kantor (validasi token dinamis, opsional radius GPS, dan simpan ke tabel absensi)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

ensureQrSchema($pdo);
$currentUser = requireLogin();

$isAjax = !empty($_POST['ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

function respondQr(bool $ok, string $message, array $extra = [], int $httpCode = 200): void
{
    global $isAjax;
    if ($isAjax) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
        exit;
    }
    setFlash($ok ? 'success' : 'error', $message);
    redirect('pages/qr_absen.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    respondQr(false, 'Permintaan absensi QR Code tidak valid atau sesi kedaluwarsa.', [], 400);
}

$rawQr       = trim($_POST['qr_payload'] ?? '');
$jenis       = trim($_POST['jenis'] ?? 'MASUK');
$catatanUser = substr(trim($_POST['keterangan'] ?? ''), 0, 255);
$latRaw      = trim($_POST['latitude'] ?? '');
$lonRaw      = trim($_POST['longitude'] ?? '');

if (!in_array($jenis, ['MASUK', 'PULANG'], true)) {
    respondQr(false, 'Jenis absensi harus MASUK atau PULANG.', [], 400);
}

// Ekstrak token dari payload JSON {"app":"SIABDES","token":"..."} atau string token langsung
$token = $rawQr;
if ($rawQr !== '' && $rawQr[0] === '{') {
    $decoded = json_decode($rawQr, true);
    if (is_array($decoded) && !empty($decoded['token'])) {
        if (($decoded['app'] ?? 'SIABDES') !== 'SIABDES') {
            respondQr(false, 'QR Code bukan berasal dari sistem SIABDES.', [], 400);
        }
        $token = trim((string)$decoded['token']);
    }
}

if ($token === '' || !preg_match('/^[a-f0-9]{16,64}$/i', $token)) {
    respondQr(false, 'Format token QR Code tidak dikenali. Silakan pindai ulang QR Kantor Desa.', [], 400);
}

$hariIni = date('Y-m-d');
$waktu   = date('H:i:s');
$jadwal  = getJadwalKerja($pdo);

// 0. Validasi hari kerja aktif (sesuai pengaturan di pages/jadwal.php)
if (!isHariKerja($hariIni, $jadwal)) {
    respondQr(
        false,
        'Hari ini bukan hari kerja aktif Kantor Desa Neglasari (' . $jadwal['hari_kerja'] . '). Absensi QR Code hanya dibuka pada hari kerja.',
        [],
        400
    );
}

// 1. Validasi token QR aktif di database (belum expired & tanggal hari ini)
$stmtToken = $pdo->prepare(
    'SELECT id, expires_at FROM qr_tokens
     WHERE token = :token AND tanggal = :tgl AND expires_at >= NOW()
     LIMIT 1'
);
$stmtToken->execute([
    ':token' => $token,
    ':tgl'   => $hariIni,
]);
if (!$stmtToken->fetch()) {
    respondQr(false, 'QR Code sudah kadaluarsa atau tidak valid. Pindai QR Code terbaru di layar Kantor Desa.', [], 400);
}

// 2. Validasi GPS jika diaktifkan pada pengaturan Jadwal Kerja
$jarakNote = '';
if (!empty($jadwal['qr_wajib_gps'])) {
    if ($latRaw === '' || $lonRaw === '' || !is_numeric($latRaw) || !is_numeric($lonRaw)) {
        respondQr(false, 'Lokasi GPS wajib aktif dan terdeteksi untuk absensi QR Code.', [], 400);
    }
    $jarak = hitungJarakMeter((float)$latRaw, (float)$lonRaw, (float)$jadwal['latitude_kantor'], (float)$jadwal['longitude_kantor']);
    if ($jarak > (int)$jadwal['radius_meter']) {
        respondQr(
            false,
            "Absen QR ditolak! Jarak Anda ({$jarak} m) melebihi radius maksimal Kantor Desa ({$jadwal['radius_meter']} m).",
            ['jarak_meter' => $jarak],
            400
        );
    }
    $jarakNote = " (GPS {$jarak} m)";
}

$pegawaiId = (int)$currentUser['id'];

try {
    $stmtCek = $pdo->prepare('SELECT * FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
    $stmtCek->execute([':pid' => $pegawaiId, ':tgl' => $hariIni]);
    $existing = $stmtCek->fetch();

    if ($jenis === 'MASUK') {
        if ($existing && !empty($existing['jam_masuk'])) {
            respondQr(false, 'Absensi MASUK Anda hari ini sudah tercatat pada pukul ' . substr($existing['jam_masuk'], 0, 5) . ' WIB.', [], 409);
        }

        $eval = hitungStatusKehadiran($waktu, $jadwal);
        $ket  = 'Scan QR Code Kantor' . $jarakNote . ($catatanUser !== '' ? ' — Keterangan: ' . $catatanUser : '');

        if (!$existing) {
            $stmtIns = $pdo->prepare(
                'INSERT INTO absensi
                 (pegawai_id, tanggal, jam_masuk, metode, status_kehadiran, menit_terlambat, keterangan)
                 VALUES (:pid, :tgl, :masuk, "QR_CODE", :status, :telat, :ket)'
            );
            $stmtIns->execute([
                ':pid'    => $pegawaiId,
                ':tgl'    => $hariIni,
                ':masuk'  => $waktu,
                ':status' => $eval['status'],
                ':telat'  => $eval['menit_terlambat'],
                ':ket'    => $ket,
            ]);
        } else {
            $ketGabung = !empty($existing['keterangan']) ? ($ket . ' | ' . $existing['keterangan']) : $ket;
            $stmtUpd = $pdo->prepare(
                'UPDATE absensi SET
                    jam_masuk = :masuk,
                    metode = "QR_CODE",
                    status_kehadiran = :status,
                    menit_terlambat = :telat,
                    keterangan = :ket
                 WHERE id = :id'
            );
            $stmtUpd->execute([
                ':masuk'  => $waktu,
                ':status' => $eval['status'],
                ':telat'  => $eval['menit_terlambat'],
                ':ket'    => $ketGabung,
                ':id'     => $existing['id'],
            ]);
        }

        $statusText = $eval['status'] === 'TERLAMBAT'
            ? 'Terlambat (+' . $eval['menit_terlambat'] . ' menit)'
            : 'Tepat Waktu';

        respondQr(
            true,
            'Absen MASUK via QR Code berhasil dicatat pukul ' . substr($waktu, 0, 5) . " WIB ({$statusText}). Anda kini dapat melakukan Absen PULANG saat jam pulang.",
            ['jenis' => 'MASUK', 'waktu' => substr($waktu, 0, 5), 'status_kehadiran' => $eval['status']]
        );
    }

    // Jenis PULANG — boleh jika sudah absen MASUK sah ATAU sudah mengajukan Absen Manual MASUK hari ini (MENUNGGU/DISETUJUI)
    $hasMasukSah = $existing && !empty($existing['jam_masuk']);
    $hasManualMasuk = false;
    if (!$hasMasukSah) {
        $stmtManMasuk = $pdo->prepare(
            "SELECT id FROM absensi_manual
             WHERE pegawai_id = :pid AND tanggal = :tgl AND jenis = 'MASUK' AND status_approval IN ('MENUNGGU', 'DISETUJUI')
             LIMIT 1"
        );
        $stmtManMasuk->execute([':pid' => $pegawaiId, ':tgl' => $hariIni]);
        $hasManualMasuk = (bool)$stmtManMasuk->fetch();
    }

    if (!$hasMasukSah && !$hasManualMasuk) {
        respondQr(false, 'Anda belum melakukan absensi MASUK hari ini. Silakan lakukan absensi MASUK terlebih dahulu (bisa dilakukan kapan saja di hari kerja, termasuk di atas jam ' . substr($jadwal['jam_masuk'], 0, 5) . ') sebelum absen PULANG.', [], 400);
    }

    if ($existing && !empty($existing['jam_pulang'])) {
        respondQr(false, 'Absensi PULANG Anda hari ini sudah tercatat pada pukul ' . substr($existing['jam_pulang'], 0, 5) . ' WIB.', [], 409);
    }

    $ketPulang = 'Pulang Scan QR Code Kantor' . $jarakNote . ($catatanUser !== '' ? ' — Keterangan: ' . $catatanUser : '');
    if (!$existing) {
        // Kasus khusus: pegawai mengajukan Manual MASUK (masih MENUNGGU ACC), lalu scan QR PULANG
        $stmtInsPul = $pdo->prepare(
            'INSERT INTO absensi
             (pegawai_id, tanggal, jam_pulang, metode, metode_pulang, status_kehadiran, menit_terlambat, keterangan)
             VALUES (:pid, :tgl, :pulang, "MANUAL", "QR_CODE", "TEPAT_WAKTU", 0, :ket)'
        );
        $stmtInsPul->execute([
            ':pid'    => $pegawaiId,
            ':tgl'    => $hariIni,
            ':pulang' => $waktu,
            ':ket'    => $ketPulang,
        ]);
    } else {
        $stmtUpd = $pdo->prepare(
            'UPDATE absensi SET
                jam_pulang = :pulang,
                metode_pulang = "QR_CODE",
                keterangan = CONCAT(COALESCE(keterangan, ""), CASE WHEN keterangan IS NOT NULL AND keterangan <> "" THEN " | " ELSE "" END, :ket)
             WHERE id = :id'
        );
        $stmtUpd->execute([
            ':pulang' => $waktu,
            ':ket'    => $ketPulang,
            ':id'     => $existing['id'],
        ]);
    }

    respondQr(
        true,
        'Absen PULANG via QR Code berhasil dicatat pukul ' . substr($waktu, 0, 5) . ' WIB.',
        ['jenis' => 'PULANG', 'waktu' => substr($waktu, 0, 5)]
    );
} catch (Throwable $e) {
    respondQr(false, 'Gagal menyimpan absensi QR Code: ' . $e->getMessage(), [], 500);
}
