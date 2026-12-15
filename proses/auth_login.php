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

$stmt = $pdo->prepare('SELECT * FROM pegawai WHERE (username = :u OR nik = :n) LIMIT 1');
$stmt->execute([
    ':u' => $username,
    ':n' => $username,
]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    setFlash('error', 'Username/NIPD atau password salah.');
    redirect('pages/login.php');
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

$sunda = sapaanSunda();
setFlash('success', 'Sampurasun, Wilujeng Sumping ' . $user['nama'] . '! ' . $sunda['waktu'] . ' — ' . $sunda['doa']);
redirect('pages/dashboard.php');
