<?php
// Endpoint JSON untuk membuat token QR dinamis Kantor Desa (berlaku 60 detik) dan daftar absen QR terbaru hari ini

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['user']['id'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Akses ditolak. Silakan login terlebih dahulu.']);
    exit;
}

// Verifikasi ulang status aktif & role langsung ke database
$stmtAuth = $pdo->prepare('SELECT id, role, status_aktif FROM pegawai WHERE id = :id LIMIT 1');
$stmtAuth->execute([':id' => (int)$_SESSION['user']['id']]);
$authRow = $stmtAuth->fetch();
if (!$authRow || (int)$authRow['status_aktif'] !== 1 || !in_array($authRow['role'], ['admin', 'kepala_desa'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Akses ditolak. Hanya Admin atau Kepala Desa aktif yang diizinkan.']);
    exit;
}

ensureQrSchema($pdo);
$currentUser = $_SESSION['user'];
$hariIni     = date('Y-m-d');
$ttlSeconds  = 60;

try {
    // Bersihkan token yang sudah kadaluarsa lebih dari 1 hari
    $pdo->exec('DELETE FROM qr_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');

    $token     = bin2hex(random_bytes(16));
    $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

    $stmtIns = $pdo->prepare(
        'INSERT INTO qr_tokens (token, tanggal, created_by, expires_at)
         VALUES (:token, :tgl, :uid, :exp)'
    );
    $stmtIns->execute([
        ':token' => $token,
        ':tgl'   => $hariIni,
        ':uid'   => (int)$currentUser['id'],
        ':exp'   => $expiresAt,
    ]);

    // Ambil 6 aktivitas absensi QR Code terbaru hari ini untuk ditampilkan di layar Display
    $stmtRecent = $pdo->prepare(
        "SELECT p.nama, p.jabatan, a.jam_masuk, a.jam_pulang, a.status_kehadiran, a.metode, a.metode_pulang
         FROM absensi a
         JOIN pegawai p ON p.id = a.pegawai_id
         WHERE a.tanggal = :tgl AND (a.metode = 'QR_CODE' OR a.metode_pulang = 'QR_CODE')
         ORDER BY a.updated_at DESC
         LIMIT 6"
    );
    $stmtRecent->execute([':tgl' => $hariIni]);
    $recent = $stmtRecent->fetchAll();

    $payload = json_encode([
        'app'   => 'SIABDES',
        'token' => $token,
    ], JSON_UNESCAPED_SLASHES);

    echo json_encode([
        'ok'          => true,
        'token'       => $token,
        'payload'     => $payload,
        'expires_in'  => $ttlSeconds,
        'refresh_in'  => 30,
        'expires_at'  => $expiresAt,
        'server_time' => date('H:i:s'),
        'recent'      => $recent,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Gagal membuat token QR: ' . $e->getMessage()]);
}
