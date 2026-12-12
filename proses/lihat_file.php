<?php
// Proxy terautentikasi untuk menyajikan file upload (profil, selfie, bukti, SPT, dinas luar, izin/cuti) secara aman

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);

$folder = trim($_GET['folder'] ?? '');
$file   = basename(trim($_GET['file'] ?? ''));

$allowedFolders = ['profil', 'selfie', 'bukti', 'spt', 'dinas_luar', 'izin_cuti'];
if (!in_array($folder, $allowedFolders, true) || $file === '') {
    http_response_code(400);
    exit('Parameter file tidak valid.');
}

$fullPath = ROOT_PATH . '/assets/uploads/' . $folder . '/' . $file;
if (!is_file($fullPath)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

// Hak akses: selain Admin/Kades & foto profil umum, pegawai hanya boleh melihat file miliknya sendiri
$isAdminOrKades = in_array($currentUser['role'], ['admin', 'kepala_desa'], true);
if (!$isAdminOrKades && $folder !== 'profil') {
    $pid = (int)$currentUser['id'];
    $owned = false;

    if (in_array($folder, ['selfie', 'bukti'], true)) {
        $col = $folder === 'selfie' ? 'foto_selfie' : 'foto_bukti';
        $st = $pdo->prepare("SELECT id FROM absensi_manual WHERE pegawai_id = :pid AND {$col} = :f LIMIT 1");
        $st->execute([':pid' => $pid, ':f' => $file]);
        $owned = (bool)$st->fetch();
    } elseif (in_array($folder, ['spt', 'dinas_luar'], true)) {
        $col = $folder === 'spt' ? 'foto_spt' : 'foto_kegiatan';
        $st = $pdo->prepare("SELECT id FROM dinas_luar WHERE pegawai_id = :pid AND {$col} = :f LIMIT 1");
        $st->execute([':pid' => $pid, ':f' => $file]);
        $owned = (bool)$st->fetch();
    } elseif ($folder === 'izin_cuti') {
        $st = $pdo->prepare('SELECT id FROM izin_cuti WHERE pegawai_id = :pid AND lampiran = :f LIMIT 1');
        $st->execute([':pid' => $pid, ':f' => $file]);
        $owned = (bool)$st->fetch();
    }

    if (!$owned) {
        http_response_code(403);
        exit('Anda tidak memiliki izin melihat file ini.');
    }
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($fullPath) ?: 'application/octet-stream';
$allowedMimes = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/svg+xml',
    'application/pdf',
];
if (!in_array($mime, $allowedMimes, true)) {
    $mime = 'application/octet-stream';
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . rawurlencode($file) . '"');
readfile($fullPath);
exit;
