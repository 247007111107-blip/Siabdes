<?php
// File ini untuk memproses pendaftaran akun pegawai baru (POST) dengan wajib unggah pas foto formal

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/register.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
    redirect('pages/register.php');
}

ensureFotoProfilColumn($pdo);

$nik             = trim($_POST['nik'] ?? '');
$nama            = trim($_POST['nama'] ?? '');
$jabatan         = trim($_POST['jabatan'] ?? 'Staff');
$username        = trim($_POST['username'] ?? '');
$noHp            = trim($_POST['no_hp'] ?? '');
$password        = (string)($_POST['password'] ?? '');
$passwordConfirm = (string)($_POST['password_confirm'] ?? '');

$allowedJabatan = ['Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff'];
if (!in_array($jabatan, $allowedJabatan, true)) {
    $jabatan = 'Staff';
}

if ($nik === '' || $nama === '' || $username === '' || strlen($password) < 6) {
    setFlash('error', 'Lengkapi semua kolom wajib dan pastikan password minimal 6 karakter.');
    redirect('pages/register.php');
}

if ($password !== $passwordConfirm) {
    setFlash('error', 'Konfirmasi password tidak cocok.');
    redirect('pages/register.php');
}

// Cek duplikasi NIK atau Username terlebih dahulu sebelum upload file
$cek = $pdo->prepare('SELECT id FROM pegawai WHERE nik = :nik OR username = :username LIMIT 1');
$cek->execute([':nik' => $nik, ':username' => $username]);
if ($cek->fetch()) {
    setFlash('error', 'NIK atau Username sudah terdaftar. Gunakan data lain atau hubungi Admin Desa.');
    redirect('pages/register.php');
}

// Wajib unggah pas foto profil formal (latar biru/merah)
if (empty($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] === UPLOAD_ERR_NO_FILE) {
    setFlash('error', 'Pas foto profil formal (latar biru atau merah) wajib diunggah saat registrasi.');
    redirect('pages/register.php');
}

$upload = uploadFotoAman($_FILES['foto_profil'], 'profil', 'profil');
if (!$upload['ok']) {
    setFlash('error', 'Gagal mengunggah pas foto profil: ' . $upload['error']);
    redirect('pages/register.php');
}

$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare(
    'INSERT INTO pegawai (nik, nama, jabatan, no_hp, username, password, role, status_aktif, foto_profil)
     VALUES (:nik, :nama, :jabatan, :no_hp, :username, :password, :role, 1, :foto_profil)'
);
$stmt->execute([
    ':nik'         => $nik,
    ':nama'        => $nama,
    ':jabatan'     => $jabatan,
    ':no_hp'       => $noHp !== '' ? $noHp : null,
    ':username'    => $username,
    ':password'    => $hash,
    ':role'        => 'pegawai',
    ':foto_profil' => $upload['filename'],
]);

setFlash('success', 'Hatur nuhun! Registrasi sareng pas foto profil parantos kasimpen. Mangga login nganggo username sareng password anjeun.');
redirect('pages/login.php');
