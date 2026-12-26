<?php
// File ini untuk mengatur koneksi database MySQL menggunakan PDO (Prepared Statement) dan konfigurasi dasar aplikasi SIABDES

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Identitas Aplikasi
define('APP_NAME', 'SIABDES');
define('APP_FULL_NAME', 'SIABDES - Sistem Absensi Desa Neglasari');
define('INSTANSI_NAME', 'Kantor Desa Neglasari');
define('KOP_PEMERINTAH', 'PEMERINTAH DESA NEGLASARI');
define('APP_LOGO', 'assets/img/logo_desa_neglasari.png?v=2');

// Konfigurasi Database XAMPP (Default: root tanpa password)
define('DB_HOST', 'localhost');
define('DB_NAME', 'siabdesm_neglasari');
define('DB_USER', 'siabdesm_Neglasari');
define('DB_PASS', 'neglasari62');
define('DB_CHARSET', 'utf8mb4');

// Base URL otomatis (mendukung instalasi di subfolder htdocs/siabdes, root domain, maupun tunnel HTTPS seperti Cloudflare/ngrok/localhost.run)
$host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
if (strpos($host, ',') !== false) {
    $host = trim(explode(',', $host)[0]);
}
$forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$cfVisitorHttps = stripos((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"https"') !== false;
$isKnownHttpsTunnel = (bool)preg_match('/\.(trycloudflare\.com|lhr\.life|ngrok-free\.app|ngrok\.io|loca\.lt|pinggy\.link)$/i', preg_replace('/:\d+$/', '', $host));
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || $forwardedProto === 'https'
    || $cfVisitorHttps
    || $isKnownHttpsTunnel
    || strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on'
    || (int)($_SERVER['SERVER_PORT'] ?? 80) === 443;
$protocol = $isHttps ? 'https' : 'http';
$docRoot  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appRoot  = str_replace('\\', '/', realpath(dirname(__DIR__)));
$subPath  = '';
if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
    $subPath = substr($appRoot, strlen($docRoot));
}
define('BASE_URL', rtrim($protocol . '://' . $host . $subPath, '/'));
define('ROOT_PATH', dirname(__DIR__));

// Inisialisasi Koneksi PDO dengan Prepared Statement asli
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // Pastikan Prepared Statement native MySQL
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die(
        '<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:12px;">' .
        '<h2 style="margin-top:0;">Koneksi Database Gagal</h2>' .
        '<p>Pastikan layanan <strong>MySQL di XAMPP</strong> sudah aktif dan database <code>' . htmlspecialchars(DB_NAME) . '</code> sudah di-import dari file <code>database.sql</code>.</p>' .
        '<p style="font-size:13px;color:#7f1d1d;">Detail: ' . htmlspecialchars($e->getMessage()) . '</p>' .
        '</div>'
    );
}
