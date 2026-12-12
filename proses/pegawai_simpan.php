<?php
// File ini untuk memproses penyimpanan data pegawai baru (POST) dengan validasi keunikan NIK, Username, dan Fingerprint ID

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan tidak valid.');
    redirect('pages/pegawai.php');
}

ensureFotoProfilColumn($pdo);

$nik            = trim($_POST['nik'] ?? '');
$nama           = trim($_POST['nama'] ?? '');
$jabatan        = trim($_POST['jabatan'] ?? 'Staff');
$subJabatan     = trim($_POST['sub_jabatan'] ?? '');
$fingerprintId  = trim($_POST['fingerprint_id'] ?? '');
$noHp           = trim($_POST['no_hp'] ?? '');
$alamat         = trim($_POST['alamat'] ?? '');
$catatanKondisi = trim($_POST['catatan_kondisi'] ?? '');
$username       = trim($_POST['username'] ?? '');
$password       = (string)($_POST['password'] ?? '');
$role           = trim($_POST['role'] ?? 'pegawai');

$allowedJabatan = ['Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff'];
$allowedRoles   = ['admin', 'kepala_desa', 'pegawai'];

if ($nik === '' || $nama === '' || $username === '' || strlen($password) < 6) {
    setFlash('error', 'NIK, Nama, Username, dan Password (min. 6 karakter) wajib diisi.');
    redirect('pages/pegawai_tambah.php');
}
if (!in_array($jabatan, $allowedJabatan, true) || !in_array($role, $allowedRoles, true)) {
    setFlash('error', 'Pilihan jabatan atau role tidak valid.');
    redirect('pages/pegawai_tambah.php');
}

// Cek duplikasi NIK / Username / Fingerprint ID
$cekSql = 'SELECT id FROM pegawai WHERE nik = :nik OR username = :username';
$cekParams = [':nik' => $nik, ':username' => $username];
if ($fingerprintId !== '') {
    $cekSql .= ' OR fingerprint_id = :fp';
    $cekParams[':fp'] = $fingerprintId;
}
$cek = $pdo->prepare($cekSql . ' LIMIT 1');
$cek->execute($cekParams);
if ($cek->fetch()) {
    setFlash('error', 'NIK, Username, atau Fingerprint ID sudah digunakan pegawai lain.');
    redirect('pages/pegawai_tambah.php');
}

// Wajib unggah pas foto profil formal (latar biru atau merah)
if (empty($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] === UPLOAD_ERR_NO_FILE) {
    setFlash('error', 'Pas foto profil formal (latar biru atau merah) wajib diunggah saat menambahkan pegawai baru.');
    redirect('pages/pegawai_tambah.php');
}

$upload = uploadFotoAman($_FILES['foto_profil'], 'profil', 'profil');
if (!$upload['ok']) {
    setFlash('error', 'Gagal mengunggah pas foto profil: ' . $upload['error']);
    redirect('pages/pegawai_tambah.php');
}
$fotoProfil = $upload['filename'];

$stmt = $pdo->prepare(
    'INSERT INTO pegawai
     (nik, nama, jabatan, sub_jabatan, fingerprint_id, no_hp, alamat, username, password, role, status_aktif, catatan_kondisi, foto_profil)
     VALUES
     (:nik, :nama, :jabatan, :sub_jabatan, :fp, :no_hp, :alamat, :username, :password, :role, 1, :catatan, :foto_profil)'
);
$stmt->execute([
    ':nik'         => $nik,
    ':nama'        => $nama,
    ':jabatan'     => $jabatan,
    ':sub_jabatan' => $subJabatan !== '' ? $subJabatan : null,
    ':fp'          => $fingerprintId !== '' ? $fingerprintId : null,
    ':no_hp'       => $noHp !== '' ? $noHp : null,
    ':alamat'      => $alamat !== '' ? $alamat : null,
    ':username'    => $username,
    ':password'    => password_hash($password, PASSWORD_BCRYPT),
    ':role'        => $role,
    ':catatan'     => $catatanKondisi !== '' ? $catatanKondisi : null,
    ':foto_profil' => $fotoProfil,
]);

catatAudit($pdo, $currentUser, 'TAMBAH_PEGAWAI', $nama, "NIK: {$nik}, Role: {$role}, Jabatan: {$jabatan}");
setFlash('success', 'Data pegawai "' . $nama . '" berhasil ditambahkan.');
redirect('pages/pegawai.php');
