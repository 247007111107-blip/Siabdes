<?php
// File ini untuk memproses pembaruan data pegawai (POST) menggunakan Prepared Statement

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan tidak valid.');
    redirect('pages/pegawai.php');
}

ensureFotoProfilColumn($pdo);

$id             = (int)($_POST['id'] ?? 0);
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
$statusAktif    = (int)($_POST['status_aktif'] ?? 1) === 1 ? 1 : 0;

if ($id <= 0 || $nik === '' || $nama === '' || $username === '') {
    setFlash('error', 'Data wajib tidak boleh kosong.');
    redirect('pages/pegawai.php');
}

$allowedJabatan = ['Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff'];
$allowedRoles   = ['admin', 'kepala_desa', 'pegawai'];
if (!in_array($jabatan, $allowedJabatan, true) || !in_array($role, $allowedRoles, true)) {
    setFlash('error', 'Pilihan jabatan atau role tidak valid.');
    redirect('pages/pegawai_edit.php?id=' . $id);
}

// Proteksi logis: Admin tidak boleh menonaktifkan atau menurunkan role akunnya sendiri
if ($id === (int)$currentUser['id'] && ($statusAktif !== 1 || $role !== 'admin')) {
    setFlash('error', 'Anda tidak dapat menonaktifkan akun sendiri atau mengubah role Anda dari Admin.');
    redirect('pages/pegawai_edit.php?id=' . $id);
}

// Pastikan minimal selalu tersisa 1 Admin aktif di sistem
$stmtTarget = $pdo->prepare('SELECT role, status_aktif FROM pegawai WHERE id = :id LIMIT 1');
$stmtTarget->execute([':id' => $id]);
$targetRow = $stmtTarget->fetch();
if ($targetRow && $targetRow['role'] === 'admin' && (int)$targetRow['status_aktif'] === 1 && ($role !== 'admin' || $statusAktif !== 1)) {
    $stmtAdminCnt = $pdo->prepare("SELECT COUNT(*) FROM pegawai WHERE role = 'admin' AND status_aktif = 1 AND id <> :id");
    $stmtAdminCnt->execute([':id' => $id]);
    if ((int)$stmtAdminCnt->fetchColumn() === 0) {
        setFlash('error', 'Sistem harus memiliki minimal 1 Admin aktif. Tidak dapat menonaktifkan atau menurunkan Admin terakhir.');
        redirect('pages/pegawai_edit.php?id=' . $id);
    }
}

// Cek duplikasi pada pegawai lain
$cekSql = 'SELECT id FROM pegawai WHERE id <> :id AND (nik = :nik OR username = :username';
$cekParams = [':id' => $id, ':nik' => $nik, ':username' => $username];
if ($fingerprintId !== '') {
    $cekSql .= ' OR fingerprint_id = :fp';
    $cekParams[':fp'] = $fingerprintId;
}
$cekSql .= ') LIMIT 1';
$cek = $pdo->prepare($cekSql);
$cek->execute($cekParams);
if ($cek->fetch()) {
    setFlash('error', 'NIK, Username, atau Fingerprint ID sudah dipakai pegawai lain.');
    redirect('pages/pegawai_edit.php?id=' . $id);
}

$sql = 'UPDATE pegawai SET
            nik = :nik,
            nama = :nama,
            jabatan = :jabatan,
            sub_jabatan = :sub_jabatan,
            fingerprint_id = :fp,
            no_hp = :no_hp,
            alamat = :alamat,
            username = :username,
            role = :role,
            status_aktif = :status_aktif,
            catatan_kondisi = :catatan';

$params = [
    ':nik'          => $nik,
    ':nama'         => $nama,
    ':jabatan'      => $jabatan,
    ':sub_jabatan'  => $subJabatan !== '' ? $subJabatan : null,
    ':fp'           => $fingerprintId !== '' ? $fingerprintId : null,
    ':no_hp'        => $noHp !== '' ? $noHp : null,
    ':alamat'       => $alamat !== '' ? $alamat : null,
    ':username'     => $username,
    ':role'         => $role,
    ':status_aktif' => $statusAktif,
    ':catatan'      => $catatanKondisi !== '' ? $catatanKondisi : null,
    ':id'           => $id,
];

if ($password !== '') {
    if (strlen($password) < 6) {
        setFlash('error', 'Password baru minimal 6 karakter.');
        redirect('pages/pegawai_edit.php?id=' . $id);
    }
    $sql .= ', password = :password';
    $params[':password'] = password_hash($password, PASSWORD_BCRYPT);
}

$newFotoProfil = null;
if (!empty($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload = uploadFotoAman($_FILES['foto_profil'], 'profil', 'profil');
    if (!$upload['ok']) {
        setFlash('error', 'Gagal mengunggah pas foto profil: ' . $upload['error']);
        redirect('pages/pegawai_edit.php?id=' . $id);
    }
    $newFotoProfil = $upload['filename'];
    $sql .= ', foto_profil = :foto_profil';
    $params[':foto_profil'] = $newFotoProfil;
}

$sql .= ' WHERE id = :id';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// Jika Admin mengubah fotonya sendiri, perbarui session agar langsung tampil di sidebar & dashboard
if ($newFotoProfil !== null && isset($_SESSION['user']['id']) && (int)$_SESSION['user']['id'] === $id) {
    $_SESSION['user']['foto_profil'] = $newFotoProfil;
}

catatAudit($pdo, $currentUser, 'EDIT_PEGAWAI', $nama, "ID: {$id}, Role: {$role}, Status Aktif: {$statusAktif}");
setFlash('success', 'Data pegawai "' . $nama . '" berhasil diperbarui.');
redirect('pages/pegawai.php');
