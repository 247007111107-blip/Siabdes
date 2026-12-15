<?php
// File ini untuk memproses penyimpanan data pegawai baru (POST) dengan validasi keunikan NIPD dan Username

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan tidak valid.');
    redirect('pages/pegawai.php');
}

ensureFotoProfilColumn($pdo);

$nik        = trim($_POST['nik'] ?? '');
$nama       = trim($_POST['nama'] ?? '');
$jabatan    = trim($_POST['jabatan'] ?? 'Staff');
$subJabatan = trim($_POST['sub_jabatan'] ?? '');
$noHp       = trim($_POST['no_hp'] ?? '');
$alamat     = trim($_POST['alamat'] ?? '');
$username   = trim($_POST['username'] ?? '');
$password   = (string)($_POST['password'] ?? '');
$role       = trim($_POST['role'] ?? 'pegawai');

$allowedJabatan = ['Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff'];
$allowedRoles   = ['admin', 'kepala_desa', 'pegawai'];

if ($nik === '' || $nama === '' || $username === '' || strlen($password) < 6) {
    setFlash('error', 'NIPD, Nama, Username, dan Password (min. 6 karakter) wajib diisi.');
    redirect('pages/pegawai_tambah.php');
}
if (!in_array($jabatan, $allowedJabatan, true) || !in_array($role, $allowedRoles, true)) {
    setFlash('error', 'Pilihan jabatan atau role tidak valid.');
    redirect('pages/pegawai_tambah.php');
}

// Cek duplikasi NIPD / Username
$cek = $pdo->prepare('SELECT id FROM pegawai WHERE nik = :nik OR username = :username LIMIT 1');
$cek->execute([':nik' => $nik, ':username' => $username]);
if ($cek->fetch()) {
    setFlash('error', 'NIPD atau Username sudah digunakan pegawai lain.');
    redirect('pages/pegawai_tambah.php');
}

// Pas foto profil opsional saat ditambah Admin (pegawai dapat mengunggah/melengkapi sendiri setelah login)
$fotoProfil = null;
if (!empty($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload = uploadFotoAman($_FILES['foto_profil'], 'profil', 'profil');
    if (!$upload['ok']) {
        setFlash('error', 'Gagal mengunggah pas foto profil: ' . $upload['error']);
        redirect('pages/pegawai_tambah.php');
    }
    $fotoProfil = $upload['filename'];
}

$stmt = $pdo->prepare(
    'INSERT INTO pegawai
     (nik, nama, jabatan, sub_jabatan, no_hp, alamat, username, password, role, status_aktif, foto_profil)
     VALUES
     (:nik, :nama, :jabatan, :sub_jabatan, :no_hp, :alamat, :username, :password, :role, 1, :foto_profil)'
);
$stmt->execute([
    ':nik'         => $nik,
    ':nama'        => $nama,
    ':jabatan'     => $jabatan,
    ':sub_jabatan' => $subJabatan !== '' ? $subJabatan : null,
    ':no_hp'       => $noHp !== '' ? $noHp : null,
    ':alamat'      => $alamat !== '' ? $alamat : null,
    ':username'    => $username,
    ':password'    => password_hash($password, PASSWORD_BCRYPT),
    ':role'        => $role,
    ':foto_profil' => $fotoProfil,
]);

catatAudit($pdo, $currentUser, 'TAMBAH_PEGAWAI', $nama, "NIK: {$nik}, Role: {$role}, Jabatan: {$jabatan}");
setFlash('success', 'Data pegawai "' . $nama . '" berhasil ditambahkan.');
redirect('pages/pegawai.php');
