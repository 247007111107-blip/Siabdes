<?php
// File ini untuk memproses penyimpanan pembaruan data profil mandiri oleh pegawai yang sedang login (POST)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan pembaruan profil tidak valid.');
    redirect('pages/profil_saya.php');
}

ensureFotoProfilColumn($pdo);

$id              = (int)$currentUser['id'];
$nama            = trim($_POST['nama'] ?? '');
$subJabatan      = trim($_POST['sub_jabatan'] ?? '');
$noHp            = trim($_POST['no_hp'] ?? '');
$alamat          = trim($_POST['alamat'] ?? '');
$username        = trim($_POST['username'] ?? '');
$password        = (string)($_POST['password'] ?? '');
$passwordConfirm = (string)($_POST['password_confirm'] ?? '');

if ($nama === '' || strlen($username) < 4) {
    setFlash('error', 'Nama lengkap dan username (minimal 4 karakter) wajib diisi.');
    redirect('pages/profil_saya.php');
}

// Cek keunikan username pada pegawai lain
$cek = $pdo->prepare('SELECT id FROM pegawai WHERE id <> :id AND username = :username LIMIT 1');
$cek->execute([':id' => $id, ':username' => $username]);
if ($cek->fetch()) {
    setFlash('error', 'Username tersebut sudah digunakan oleh pegawai lain.');
    redirect('pages/profil_saya.php');
}

$sql = 'UPDATE pegawai SET
            nama = :nama,
            sub_jabatan = :sub_jabatan,
            no_hp = :no_hp,
            alamat = :alamat,
            username = :username';

$params = [
    ':nama'        => $nama,
    ':sub_jabatan' => $subJabatan !== '' ? $subJabatan : null,
    ':no_hp'       => $noHp !== '' ? $noHp : null,
    ':alamat'      => $alamat !== '' ? $alamat : null,
    ':username'    => $username,
    ':id'          => $id,
];

if ($password !== '') {
    if (strlen($password) < 6) {
        setFlash('error', 'Password baru minimal 6 karakter.');
        redirect('pages/profil_saya.php');
    }
    if ($password !== $passwordConfirm) {
        setFlash('error', 'Konfirmasi password baru tidak cocok.');
        redirect('pages/profil_saya.php');
    }
    $sql .= ', password = :password';
    $params[':password'] = password_hash($password, PASSWORD_BCRYPT);
}

$newFotoProfil = null;
if (!empty($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload = uploadFotoAman($_FILES['foto_profil'], 'profil', 'profil');
    if (!$upload['ok']) {
        setFlash('error', 'Gagal mengunggah pas foto profil: ' . $upload['error']);
        redirect('pages/profil_saya.php');
    }
    $newFotoProfil = $upload['filename'];
    $sql .= ', foto_profil = :foto_profil';
    $params[':foto_profil'] = $newFotoProfil;
}

$sql .= ' WHERE id = :id';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// Perbarui data di session agar langsung tampil di sidebar, header, dan dashboard
$_SESSION['user']['nama']        = $nama;
$_SESSION['user']['sub_jabatan'] = $subJabatan !== '' ? $subJabatan : null;
$_SESSION['user']['username']    = $username;
if ($newFotoProfil !== null) {
    $_SESSION['user']['foto_profil'] = $newFotoProfil;
}

setFlash('success', 'Data profil Anda berhasil diperbarui.');
redirect('pages/pegawai.php');
