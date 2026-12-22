<?php
// File ini untuk memproses validasi autentikasi login (POST) menggunakan Prepared Statement

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/login.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Token keamanan tidak valid. Silakan muat ulang halaman login.');
    redirect('pages/login.php');
}

$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    setFlash('error', 'Username/NIPD dan password wajib diisi.');
    redirect('pages/login.php');
}

ensureFotoProfilColumn($pdo);
ensureExtendedSchema($pdo);

$ipAddr     = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$identifier = strtolower($username);

// Rate Limit Login: cek apakah kombinasi username/NIPD + IP sedang terkunci (maks 5x gagal, kunci 5 menit)
$stmtLim = $pdo->prepare('SELECT * FROM login_attempts WHERE identifier = :id AND ip_address = :ip LIMIT 1');
$stmtLim->execute([':id' => $identifier, ':ip' => $ipAddr]);
$attempt = $stmtLim->fetch();

if ($attempt && !empty($attempt['locked_until']) && strtotime($attempt['locked_until']) > time()) {
    $sisaMenit = max(1, (int)ceil((strtotime($attempt['locked_until']) - time()) / 60));
    setFlash('error', "Terlalu banyak percobaan login gagal. Silakan tunggu sekitar {$sisaMenit} menit sebelum mencoba lagi.");
    redirect('pages/login.php');
}

$stmt = $pdo->prepare('SELECT * FROM pegawai WHERE (username = :u OR nik = :n) LIMIT 1');
$stmt->execute([
    ':u' => $username,
    ':n' => $username,
]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    $gagalBaru   = ($attempt && !empty($attempt['locked_until']) && strtotime($attempt['locked_until']) <= time())
        ? 1
        : ((int)($attempt['failed_count'] ?? 0) + 1);
    $lockedUntil = $gagalBaru >= 5 ? date('Y-m-d H:i:s', time() + 300) : null;

    $pdo->prepare(
        'INSERT INTO login_attempts (identifier, ip_address, failed_count, last_failed_at, locked_until)
         VALUES (:id, :ip, :cnt, NOW(), :lock)
         ON DUPLICATE KEY UPDATE failed_count = :cnt2, last_failed_at = NOW(), locked_until = :lock2'
    )->execute([
        ':id'    => $identifier,
        ':ip'    => $ipAddr,
        ':cnt'   => $gagalBaru,
        ':lock'  => $lockedUntil,
        ':cnt2'  => $gagalBaru,
        ':lock2' => $lockedUntil,
    ]);

    if ($lockedUntil !== null) {
        catatAudit($pdo, null, 'LOGIN_TERKUNCI', $username, "5x login gagal dari IP {$ipAddr}");
        setFlash('error', 'Terlalu banyak percobaan login gagal (5x). Akun sementara dikunci 5 menit untuk keamanan.');
    } else {
        $sisaCoba = max(0, 5 - $gagalBaru);
        setFlash('error', "Username/NIPD atau password salah. Sisa percobaan sebelum dikunci sementara: {$sisaCoba}x.");
    }
    redirect('pages/login.php');
}

// Reset catatan gagal setelah login berhasil
if ($attempt) {
    $pdo->prepare('DELETE FROM login_attempts WHERE id = :id')->execute([':id' => $attempt['id']]);
}

if ((int)$user['status_aktif'] !== 1) {
    setFlash('error', 'Akun Anda sedang dinonaktifkan. Hubungi Admin Kantor Desa Neglasari.');
    redirect('pages/login.php');
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id'             => (int)$user['id'],
    'nik'            => $user['nik'],
    'nama'           => $user['nama'],
    'jabatan'        => $user['jabatan'],
    'sub_jabatan'    => $user['sub_jabatan'],
    'fingerprint_id' => $user['fingerprint_id'],
    'username'       => $user['username'],
    'role'           => $user['role'],
    'foto_profil'    => $user['foto_profil'] ?? null,
];

// Jalankan pembersihan otomatis data > 1 atau 2 tahun (maks 1x per 24 jam, ringan untuk shared hosting)
require_once __DIR__ . '/../config/retensi_helper.php';
jalankanAutoCleanup($pdo, null, false, null);

$sunda = sapaanSunda();
setFlash('success', 'Sampurasun, Wilujeng Sumping ' . $user['nama'] . '! ' . $sunda['waktu'] . ' — ' . $sunda['doa']);
redirect('pages/dashboard.php');
