<?php
// File ini untuk kumpulan fungsi bantu (keamanan, autentikasi, jadwal kerja dinamis, GPS Haversine, upload foto, dan format tampilan)

/**
 * Escape output HTML untuk mencegah XSS
 */
function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Membuat URL lengkap relatif dari root aplikasi
 */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Redirect ke path tertentu dan hentikan eksekusi
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Menyimpan pesan notifikasi (flash message) di session
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success, error, warning, info
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan notifikasi
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Generator & Validator CSRF Token untuk keamanan form POST
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Cek apakah user sudah login sekaligus verifikasi status aktif & role terbaru di database
 * (mencegah akun yang sudah dinonaktifkan/dihapus Admin tetap bisa masuk memakai session lama)
 */
function requireLogin(): array
{
    if (empty($_SESSION['user']['id'])) {
        setFlash('warning', 'Silakan login terlebih dahulu untuk mengakses SIABDES.');
        redirect('pages/login.php');
    }

    static $verifiedThisRequest = false;
    global $pdo;

    if (!$verifiedThisRequest && isset($pdo) && $pdo instanceof PDO) {
        $verifiedThisRequest = true;
        ensureFotoProfilColumn($pdo);
        $stmt = $pdo->prepare(
            'SELECT id, nik, nama, jabatan, sub_jabatan, fingerprint_id, username, role, status_aktif, foto_profil
             FROM pegawai
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int)$_SESSION['user']['id']]);
        $freshUser = $stmt->fetch();

        if (!$freshUser || (int)$freshUser['status_aktif'] !== 1) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            setFlash('error', 'Sesi dihentikan karena akun Anda telah dinonaktifkan atau dihapus oleh Admin Desa.');
            redirect('pages/login.php');
        }

        $_SESSION['user'] = [
            'id'             => (int)$freshUser['id'],
            'nik'            => $freshUser['nik'],
            'nama'           => $freshUser['nama'],
            'jabatan'        => $freshUser['jabatan'],
            'sub_jabatan'    => $freshUser['sub_jabatan'],
            'fingerprint_id' => $freshUser['fingerprint_id'],
            'username'       => $freshUser['username'],
            'role'           => $freshUser['role'],
            'foto_profil'    => $freshUser['foto_profil'] ?? null,
        ];
    }

    return $_SESSION['user'];
}

/**
 * Cek hak akses berdasarkan daftar role yang diizinkan
 */
function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $allowedRoles, true)) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
        redirect('pages/dashboard.php');
    }
    return $user;
}

/**
 * Mengambil pengaturan jadwal kerja aktif dari database (TIDAK hardcode!)
 */
function getJadwalKerja(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT * FROM jadwal_kerja ORDER BY id ASC LIMIT 1');
    $jadwal = $stmt->fetch();

    if (!$jadwal) {
        // Fallback darurat hanya jika tabel benar-benar kosong
        return [
            'id'               => 1,
            'nama_jadwal'      => 'Jam Kerja Kantor Desa Neglasari',
            'jam_masuk'        => '08:00:00',
            'jam_pulang'       => '16:00:00',
            'toleransi_telat'  => 15,
            'hari_kerja'       => 'Senin,Selasa,Rabu,Kamis,Jumat',
            'latitude_kantor'  => -7.46684070,
            'longitude_kantor' => 108.22251010,
            'radius_meter'     => 150,
            'qr_wajib_gps'     => 1,
            'retensi_tahun'    => 1,
            'last_cleanup_at'  => null,
        ];
    }
    if (!array_key_exists('qr_wajib_gps', $jadwal)) {
        $jadwal['qr_wajib_gps'] = 1;
    }
    if (!array_key_exists('retensi_tahun', $jadwal)) {
        $jadwal['retensi_tahun'] = 1;
    }
    if (!array_key_exists('last_cleanup_at', $jadwal)) {
        $jadwal['last_cleanup_at'] = null;
    }
    return $jadwal;
}

/**
 * Menghitung status TEPAT_WAKTU / TERLAMBAT dan menit keterlambatan
 * Sepenuhnya mengacu pada tabel jadwal_kerja di database.
 */
function hitungStatusKehadiran(string $waktuMasuk, array $jadwal): array
{
    $refDate      = '2000-01-01 ';
    $tsMasuk      = strtotime($refDate . $waktuMasuk);
    $tsJadwal     = strtotime($refDate . $jadwal['jam_masuk']);
    $toleransiSec = ((int)$jadwal['toleransi_telat']) * 60;
    $tsBatas      = $tsJadwal + $toleransiSec;

    if ($tsMasuk === false || $tsJadwal === false) {
        return ['status' => 'TEPAT_WAKTU', 'menit_terlambat' => 0];
    }

    if ($tsMasuk > $tsBatas) {
        $menitTelat = (int)ceil(($tsMasuk - $tsJadwal) / 60);
        return [
            'status'          => 'TERLAMBAT',
            'menit_terlambat' => $menitTelat,
        ];
    }

    return [
        'status'          => 'TEPAT_WAKTU',
        'menit_terlambat' => 0,
    ];
}

/**
 * Mengambil info hari libur nasional/desa jika tanggal terdaftar di tabel hari_libur
 */
function getHariLiburInfo(string $tanggal, ?PDO $pdo = null): ?array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        global $pdo;
        $db = func_num_args() >= 2 && func_get_arg(1) instanceof PDO ? func_get_arg(1) : ($pdo ?? null);
        if ($db instanceof PDO) {
            try {
                foreach ($db->query('SELECT tanggal, keterangan, jenis FROM hari_libur')->fetchAll() as $row) {
                    $cache[$row['tanggal']] = $row;
                }
            } catch (Throwable $e) {
                // Tabel belum dibuat atau query gagal
            }
        }
    }
    return $cache[$tanggal] ?? null;
}

/**
 * Mengecek apakah tanggal tertentu termasuk Hari Kerja yang diset di jadwal_kerja dan bukan Hari Libur
 */
function isHariKerja(string $tanggal, array $jadwal, ?PDO $pdo = null): bool
{
    $mapHari = [
        'Mon' => 'Senin',
        'Tue' => 'Selasa',
        'Wed' => 'Rabu',
        'Thu' => 'Kamis',
        'Fri' => 'Jumat',
        'Sat' => 'Sabtu',
        'Sun' => 'Minggu',
    ];
    $hariInggris = date('D', strtotime($tanggal));
    $hariIndo    = $mapHari[$hariInggris] ?? '';
    $daftarHari  = array_map('trim', explode(',', (string)$jadwal['hari_kerja']));
    if (!in_array($hariIndo, $daftarHari, true)) {
        return false;
    }
    return getHariLiburInfo($tanggal, $pdo) === null;
}

/**
 * Menghitung jarak antara 2 titik koordinat GPS dalam satuan meter (Rumus Haversine)
 */
function hitungJarakMeter(float $lat1, float $lon1, float $lat2, float $lon2): int
{
    $earthRadius = 6371000; // meter
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return (int)round($earthRadius * $c);
}

/**
 * Validasi dan upload file foto/dokumen secara aman
 */
function uploadLampiranAman(array $file, string $subFolder, string $prefix, bool $allowPdf = false, string $emptyMsg = 'File foto wajib diunggah.'): array
{
    if (!isset($file['error'])) {
        return ['ok' => false, 'error' => $emptyMsg];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Ukuran file melebihi batas maksimal 50 MB.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => $emptyMsg];
    }

    $maxBytes = 50 * 1024 * 1024; // 50 MB
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran file maksimal 50 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if ($allowPdf) {
        $allowedMimes['application/pdf'] = 'pdf';
    }

    if (!isset($allowedMimes[$mime])) {
        $label = $allowPdf ? 'JPG, PNG, WEBP, atau PDF' : 'JPG, PNG, atau WEBP';
        return ['ok' => false, 'error' => "Format file harus {$label}."];
    }

    $targetDir = ROOT_PATH . '/assets/uploads/' . trim($subFolder, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $ext      = $allowedMimes[$mime];
    $fileName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $targetDir . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file ke server.'];
    }

    // Kompresi otomatis gambar besar (> 350 KB) agar hemat penyimpanan hosting tanpa mengurangi keterbacaan
    if ($mime !== 'application/pdf') {
        kompresGambarHematHosting($destPath, $mime);
    }

    return ['ok' => true, 'filename' => $fileName];
}

/**
 * Memperkecil & mengompres foto ukuran besar secara aman (maks lebar 1600px) untuk menghemat ruang disk shared hosting
 */
function kompresGambarHematHosting(string $filePath, string $mime, int $maxDim = 1600, int $quality = 80): void
{
    if (!is_file($filePath) || (@filesize($filePath) ?: 0) <= 350 * 1024) {
        return;
    }
    if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
        return;
    }
    try {
        $raw = @file_get_contents($filePath);
        if ($raw === false) {
            return;
        }
        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);
            return;
        }

        $scale = min(1.0, $maxDim / max($w, $h));
        $newW  = max(1, (int)round($w * $scale));
        $newH  = max(1, (int)round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $trans);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        $tmpOut = $filePath . '.opt';
        $saved  = false;
        if ($mime === 'image/jpeg' && function_exists('imagejpeg')) {
            $saved = @imagejpeg($dst, $tmpOut, $quality);
        } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
            $saved = @imagewebp($dst, $tmpOut, $quality);
        } elseif ($mime === 'image/png' && function_exists('imagepng')) {
            $saved = @imagepng($dst, $tmpOut, 7);
        }

        imagedestroy($dst);
        imagedestroy($src);

        if ($saved && is_file($tmpOut)) {
            if ((@filesize($tmpOut) ?: PHP_INT_MAX) < (@filesize($filePath) ?: 0)) {
                @rename($tmpOut, $filePath);
            } else {
                @unlink($tmpOut);
            }
        } elseif (is_file($tmpOut)) {
            @unlink($tmpOut);
        }
    } catch (Throwable $e) {
        // Biarkan file asli tetap utuh bila kompresi gagal
    }
}

/**
 * Validasi dan upload file foto (Selfie / Bukti) secara aman
 */
function uploadFotoAman(array $file, string $subFolder, string $prefix): array
{
    return uploadLampiranAman($file, $subFolder, $prefix, false, 'File foto wajib diunggah.');
}

/**
 * Format tanggal ke Bahasa Indonesia (contoh: 12 Mei 2026)
 */
function formatTanggalIndo(?string $tanggal): string
{
    if (empty($tanggal)) {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Label tampilan Role
 */
function labelRole(string $role): string
{
    $map = [
        'admin'       => 'Admin / Operator Desa',
        'kepala_desa' => 'Kepala Desa',
        'pegawai'     => 'Pegawai Desa',
    ];
    return $map[$role] ?? ucfirst($role);
}

/**
 * Memastikan kolom foto_profil tersedia di tabel pegawai (aman jika database belum di-import ulang)
 */
function ensureFotoProfilColumn(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM pegawai LIKE 'foto_profil'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec('ALTER TABLE pegawai ADD COLUMN foto_profil VARCHAR(255) DEFAULT NULL AFTER catatan_kondisi');
        }
    } catch (Throwable $e) {
        // Abaikan jika tidak ada izin ALTER
    }
}

/**
 * Sambutan khas Desa Sunda (Desa Neglasari, Kec. Jatiwaras, Kab. Tasikmalaya) sesuai jam WIB
 */
function sapaanSunda(?int $ts = null): array
{
    $jam = (int)date('G', $ts ?? time());
    if ($jam >= 4 && $jam < 11) {
        return [
            'pembuka' => 'Sampurasun, Wilujeng Sumping!',
            'waktu'   => 'Wilujeng Enjing',
            'doa'     => 'Mugi dinten ieu dipaparin kasehatan sareng kalancaran dina ngalayanan masarakat Desa Neglasari.',
        ];
    }
    if ($jam >= 11 && $jam < 15) {
        return [
            'pembuka' => 'Sampurasun, Wilujeng Sumping!',
            'waktu'   => 'Wilujeng Siang',
            'doa'     => 'Tetep sumanget dina ngalaksanakeun tugas palayanan warga Desa Neglasari, Kec. Jatiwaras.',
        ];
    }
    if ($jam >= 15 && $jam < 18) {
        return [
            'pembuka' => 'Sampurasun, Wilujeng Sumping!',
            'waktu'   => 'Wilujeng Sonten',
            'doa'     => 'Hatur nuhun kana pangabakti sareng kasatiaanana kanggo kamajuan Desa Neglasari.',
        ];
    }
    return [
        'pembuka' => 'Sampurasun, Wilujeng Sumping!',
        'waktu'   => 'Wilujeng Wengi',
        'doa'     => 'Hatur nuhun parantos ngajagi amanah sareng palayanan di Kantor Desa Neglasari.',
    ];
}

/**
 * Merapikan tampilan daftar hari kerja agar memiliki spasi setelah koma (misal: Senin, Selasa, Rabu, Kamis, Jumat)
 */
function formatHariKerja(?string $hariKerja): string
{
    $list = array_filter(array_map('trim', explode(',', (string)$hariKerja)));
    return !empty($list) ? implode(', ', $list) : '-';
}

/**
 * Mengembalikan URL file upload terproteksi melalui proses/lihat_file.php
 */
function urlUploadTerproteksi(string $folder, ?string $filename): ?string
{
    if (empty($filename)) {
        return null;
    }
    $safe = basename($filename);
    $full = ROOT_PATH . '/assets/uploads/' . trim($folder, '/') . '/' . $safe;
    if (!is_file($full)) {
        return null;
    }
    return url('proses/lihat_file.php?folder=' . rawurlencode($folder) . '&file=' . rawurlencode($safe));
}

/**
 * Mengembalikan URL foto profil pegawai jika file ada di assets/uploads/profil/
 */
function urlFotoProfil(?string $filename): ?string
{
    return urlUploadTerproteksi('profil', $filename);
}

/**
 * Membuat inisial 1-2 huruf dari nama pegawai sebagai fallback avatar
 */
function inisialNama(string $nama): string
{
    $clean = trim(preg_replace('/^(H\.|Hj\.|Dr\.|Drs\.|Ir\.)\s+/i', '', trim($nama)));
    $parts = preg_split('/\s+/', $clean);
    if (empty($parts) || $parts[0] === '') {
        return 'P';
    }
    $first = strtoupper(substr($parts[0], 0, 1));
    $second = isset($parts[1]) && $parts[1] !== '' ? strtoupper(substr($parts[1], 0, 1)) : '';
    return $first . $second;
}

/**
 * Render HTML avatar foto profil formal (object-top agar wajah pas foto tidak terpotong) atau inisial elegan
 */
function renderAvatarProfil(?string $fotoProfil, string $nama, string $sizeClass = 'h-11 w-11', string $textClass = 'text-xs'): string
{
    $fotoUrl = urlFotoProfil($fotoProfil);
    if ($fotoUrl !== null) {
        return '<img src="' . e($fotoUrl) . '" alt="Foto ' . e($nama) . '" class="' . e($sizeClass) . ' rounded-full object-cover object-top border-2 border-white/80 shadow-sm shrink-0 bg-slate-200">';
    }
    return '<div class="' . e($sizeClass) . ' rounded-full bg-gradient-to-br from-emerald-600 to-teal-700 text-white font-bold ' . e($textClass) . ' flex items-center justify-center border-2 border-white/60 shadow-sm shrink-0">' . e(inisialNama($nama)) . '</div>';
}

/**
 * Memastikan struktur database untuk metode absensi QR_CODE tersedia (idempotent)
 */
function ensureQrSchema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $colMetode = $pdo->query("SHOW COLUMNS FROM absensi LIKE 'metode'")->fetch();
        if ($colMetode && (
            stripos((string)$colMetode['Type'], 'QR_CODE') === false ||
            stripos((string)$colMetode['Type'], 'DINAS_LUAR') === false ||
            stripos((string)$colMetode['Type'], 'IZIN') === false
        )) {
            $pdo->exec(
                "ALTER TABLE absensi
                 MODIFY COLUMN metode ENUM('FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR', 'IZIN', 'SAKIT', 'CUTI') NOT NULL DEFAULT 'FINGERPRINT',
                 MODIFY COLUMN metode_pulang ENUM('FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR', 'IZIN', 'SAKIT', 'CUTI') DEFAULT NULL,
                 MODIFY COLUMN status_kehadiran ENUM('TEPAT_WAKTU', 'TERLAMBAT', 'TIDAK_HADIR', 'IZIN', 'SAKIT', 'CUTI') NOT NULL DEFAULT 'TEPAT_WAKTU'"
            );
        }

        $colGps = $pdo->query("SHOW COLUMNS FROM jadwal_kerja LIKE 'qr_wajib_gps'")->fetch();
        if (!$colGps) {
            $pdo->exec('ALTER TABLE jadwal_kerja ADD COLUMN qr_wajib_gps TINYINT(1) NOT NULL DEFAULT 1 AFTER radius_meter');
        }

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS qr_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                token VARCHAR(64) NOT NULL UNIQUE,
                tanggal DATE NOT NULL,
                created_by INT DEFAULT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_qr_expires (expires_at),
                KEY idx_qr_tanggal (tanggal),
                CONSTRAINT fk_qr_creator FOREIGN KEY (created_by) REFERENCES pegawai(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        // Abaikan jika user DB tidak memiliki hak ALTER/CREATE
    }
}

/**
 * Daftar metode absensi sah beserta label & gaya tampilan seragam
 */
function infoMetodeAbsensi(string $metode): array
{
    $map = [
        'FINGERPRINT' => [
            'label'      => 'FINGERPRINT',
            'badgeClass' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'rowClass'   => 'hover:bg-slate-50',
            'printClass' => 'bg-emerald-100 text-emerald-900',
            'excelClass' => 'fp',
        ],
        'MANUAL' => [
            'label'      => 'MANUAL',
            'badgeClass' => 'bg-amber-100 text-amber-800 border-amber-300',
            'rowClass'   => 'bg-amber-50/40 hover:bg-amber-50',
            'printClass' => 'bg-amber-100 text-amber-900',
            'excelClass' => 'mn',
        ],
        'QR_CODE' => [
            'label'      => 'QR_CODE',
            'badgeClass' => 'bg-sky-100 text-sky-800 border-sky-300',
            'rowClass'   => 'bg-sky-50/40 hover:bg-sky-50',
            'printClass' => 'bg-sky-100 text-sky-900',
            'excelClass' => 'qr',
        ],
        'DINAS_LUAR' => [
            'label'      => 'DINAS LUAR',
            'badgeClass' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
            'rowClass'   => 'bg-indigo-50/40 hover:bg-indigo-50',
            'printClass' => 'bg-indigo-100 text-indigo-900',
            'excelClass' => 'dl',
        ],
        'IZIN' => [
            'label'      => 'IZIN',
            'badgeClass' => 'bg-teal-100 text-teal-800 border-teal-300',
            'rowClass'   => 'bg-teal-50/40 hover:bg-teal-50',
            'printClass' => 'bg-teal-100 text-teal-900',
            'excelClass' => 'iz',
        ],
        'SAKIT' => [
            'label'      => 'SAKIT',
            'badgeClass' => 'bg-purple-100 text-purple-800 border-purple-300',
            'rowClass'   => 'bg-purple-50/40 hover:bg-purple-50',
            'printClass' => 'bg-purple-100 text-purple-900',
            'excelClass' => 'sk',
        ],
        'CUTI' => [
            'label'      => 'CUTI',
            'badgeClass' => 'bg-slate-200 text-slate-800 border-slate-300',
            'rowClass'   => 'bg-slate-50 hover:bg-slate-100',
            'printClass' => 'bg-slate-200 text-slate-900',
            'excelClass' => 'ct',
        ],
    ];
    return $map[$metode] ?? $map['FINGERPRINT'];
}

/**
 * Memastikan tabel lanjutan (izin_cuti, hari_libur, login_attempts, audit_log) tersedia
 */
function ensureExtendedSchema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    ensureDinasLuarSchema($pdo);
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS izin_cuti (
                id INT AUTO_INCREMENT PRIMARY KEY,
                pegawai_id INT NOT NULL,
                jenis ENUM('IZIN', 'SAKIT', 'CUTI') NOT NULL,
                tanggal_mulai DATE NOT NULL,
                tanggal_selesai DATE NOT NULL,
                alasan TEXT NOT NULL,
                lampiran VARCHAR(255) DEFAULT NULL,
                status_approval ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
                approved_by INT DEFAULT NULL,
                catatan_approval TEXT DEFAULT NULL,
                approved_at DATETIME DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_ic_status (status_approval),
                KEY idx_ic_tanggal (tanggal_mulai, tanggal_selesai),
                CONSTRAINT fk_ic_pegawai FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
                CONSTRAINT fk_ic_approver FOREIGN KEY (approved_by) REFERENCES pegawai(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS hari_libur (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tanggal DATE NOT NULL UNIQUE,
                keterangan VARCHAR(150) NOT NULL,
                jenis ENUM('NASIONAL', 'CUTI_BERSAMA', 'DESA') NOT NULL DEFAULT 'NASIONAL',
                created_by INT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_libur_creator FOREIGN KEY (created_by) REFERENCES pegawai(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                identifier VARCHAR(100) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                failed_count INT NOT NULL DEFAULT 0,
                last_failed_at DATETIME DEFAULT NULL,
                locked_until DATETIME DEFAULT NULL,
                UNIQUE KEY uniq_login_attempt (identifier, ip_address)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS audit_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT DEFAULT NULL,
                user_nama VARCHAR(100) NOT NULL,
                aksi VARCHAR(80) NOT NULL,
                target VARCHAR(120) DEFAULT NULL,
                detail TEXT DEFAULT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_audit_created (created_at),
                KEY idx_audit_aksi (aksi)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Kolom retensi otomatis (1 atau 2 tahun) & waktu pembersihan terakhir pada jadwal_kerja
        $colRet = $pdo->query("SHOW COLUMNS FROM jadwal_kerja LIKE 'retensi_tahun'")->fetch();
        if (!$colRet) {
            $pdo->exec('ALTER TABLE jadwal_kerja ADD COLUMN retensi_tahun TINYINT NOT NULL DEFAULT 1 COMMENT "0=Nonaktif, 1=1 Tahun, 2=2 Tahun" AFTER qr_wajib_gps');
        }
        $colClean = $pdo->query("SHOW COLUMNS FROM jadwal_kerja LIKE 'last_cleanup_at'")->fetch();
        if (!$colClean) {
            $pdo->exec('ALTER TABLE jadwal_kerja ADD COLUMN last_cleanup_at DATETIME DEFAULT NULL AFTER retensi_tahun');
        }

        // Perbarui ENUM alasan & buat foto_bukti boleh NULL agar pegawai datang terlambat/menyusul bisa absen manual tanpa wajib foto luka/mesin error
        $colAlasan = $pdo->query("SHOW COLUMNS FROM absensi_manual LIKE 'alasan'")->fetch();
        if ($colAlasan && stripos((string)$colAlasan['Type'], 'Datang Terlambat') === false) {
            $pdo->exec(
                "ALTER TABLE absensi_manual
                 MODIFY COLUMN alasan ENUM(
                    'Datang Terlambat / Menyusul',
                    'Tangan Luka',
                    'Sidik Jari Tidak Terbaca',
                    'Disabilitas / Tidak Bisa Menggunakan Tangan',
                    'Mesin Error',
                    'Lainnya'
                 ) NOT NULL"
            );
        }
        $colBukti = $pdo->query("SHOW COLUMNS FROM absensi_manual LIKE 'foto_bukti'")->fetch();
        if ($colBukti && strtoupper((string)$colBukti['Null']) === 'NO') {
            $pdo->exec('ALTER TABLE absensi_manual MODIFY COLUMN foto_bukti VARCHAR(255) DEFAULT NULL');
        }
    } catch (Throwable $e) {
        // Abaikan jika user DB tidak memiliki hak CREATE/ALTER
    }
}

/**
 * Mencatat aktivitas penting ke tabel audit_log
 */
function catatAudit(PDO $pdo, ?array $user, string $aksi, ?string $target = null, ?string $detail = null): void
{
    try {
        ensureExtendedSchema($pdo);
        $stmt = $pdo->prepare(
            'INSERT INTO audit_log (user_id, user_nama, aksi, target, detail, ip_address)
             VALUES (:uid, :unama, :aksi, :target, :detail, :ip)'
        );
        $stmt->execute([
            ':uid'    => $user['id'] ?? null,
            ':unama'  => $user['nama'] ?? 'Sistem / Tamu',
            ':aksi'   => $aksi,
            ':target' => $target,
            ':detail' => $detail,
            ':ip'     => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Logging tidak boleh menggagalkan transaksi utama
    }
}

/**
 * Memastikan tabel & kolom untuk fitur Perjalanan Dinas Luar (DINAS_LUAR) tersedia
 */
function ensureDinasLuarSchema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    ensureQrSchema($pdo);
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS dinas_luar (
                id INT AUTO_INCREMENT PRIMARY KEY,
                pegawai_id INT NOT NULL,
                tanggal_mulai DATE NOT NULL,
                tanggal_selesai DATE NOT NULL,
                tujuan_instansi VARCHAR(150) NOT NULL,
                kota_lokasi VARCHAR(100) NOT NULL,
                keperluan TEXT NOT NULL,
                nomor_spt VARCHAR(100) DEFAULT NULL,
                foto_spt VARCHAR(255) NOT NULL,
                foto_kegiatan VARCHAR(255) NOT NULL,
                latitude DECIMAL(10, 8) NOT NULL,
                longitude DECIMAL(11, 8) NOT NULL,
                jarak_kantor_meter INT NOT NULL DEFAULT 0,
                status_approval ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
                approved_by INT DEFAULT NULL,
                catatan_approval TEXT DEFAULT NULL,
                approved_at DATETIME DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_dl_status (status_approval),
                KEY idx_dl_tanggal (tanggal_mulai, tanggal_selesai),
                CONSTRAINT fk_dl_pegawai FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
                CONSTRAINT fk_dl_approver FOREIGN KEY (approved_by) REFERENCES pegawai(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        // Abaikan jika user DB tidak memiliki hak CREATE
    }
}
