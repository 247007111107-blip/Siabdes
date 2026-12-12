<?php
// Pemroses pembaruan profil & penggantian password mandiri

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan pembaruan profil tidak valid.');
    redirect('pages/profil.php');
}

$aksi      = trim($_POST['aksi'] ?? '');
$pegawaiId = (int)$currentUser['id'];

if ($aksi === 'update_profil') {
    $noHp   = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    $stmtOld = $pdo->prepare('SELECT foto_profil FROM pegawai WHERE id = :id LIMIT 1');
    $stmtOld->execute([':id' => $pegawaiId]);
    $oldFoto = $stmtOld->fetchColumn();

    $newFoto = null;
    if (!empty($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = uploadFotoAman($_FILES['foto_profil'], 'profil', 'profil');
        if (!$up['ok']) {
            setFlash('error', 'Foto profil gagal: ' . $up['error']);
            redirect('pages/profil.php');
        }
        $newFoto = $up['filename'];
    }

    if ($newFoto !== null) {
        $stmt = $pdo->prepare('UPDATE pegawai SET no_hp = :hp, alamat = :alamat, foto_profil = :foto WHERE id = :id');
        $stmt->execute([
            ':hp'     => $noHp !== '' ? $noHp : null,
            ':alamat' => $alamat !== '' ? $alamat : null,
            ':foto'   => $newFoto,
            ':id'     => $pegawaiId,
        ]);
        if (!empty($oldFoto)) {
            @unlink(ROOT_PATH . '/assets/uploads/profil/' . basename((string)$oldFoto));
        }
        $_SESSION['user']['foto_profil'] = $newFoto;
    } else {
        $stmt = $pdo->prepare('UPDATE pegawai SET no_hp = :hp, alamat = :alamat WHERE id = :id');
        $stmt->execute([
            ':hp'     => $noHp !== '' ? $noHp : null,
            ':alamat' => $alamat !== '' ? $alamat : null,
            ':id'     => $pegawaiId,
        ]);
    }

    catatAudit($pdo, $currentUser, 'UPDATE_PROFIL', $currentUser['nama'], 'Pembaruan kontak/alamat/foto profil mandiri');
    setFlash('success', 'Data profil Anda berhasil diperbarui.');
    redirect('pages/profil.php');
}

if ($aksi === 'ganti_password') {
    $passLama = (string)($_POST['password_lama'] ?? '');
    $passBaru = (string)($_POST['password_baru'] ?? '');
    $passKonf = (string)($_POST['password_konfirmasi'] ?? '');

    if (strlen($passBaru) < 6) {
        setFlash('error', 'Password baru minimal 6 karakter.');
        redirect('pages/profil.php');
    }
    if ($passBaru !== $passKonf) {
        setFlash('error', 'Konfirmasi password baru tidak cocok.');
        redirect('pages/profil.php');
    }

    $stmt = $pdo->prepare('SELECT password FROM pegawai WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $pegawaiId]);
    $hashLama = $stmt->fetchColumn();

    if (!$hashLama || !password_verify($passLama, (string)$hashLama)) {
        setFlash('error', 'Password lama yang Anda masukkan salah.');
        redirect('pages/profil.php');
    }

    $stmtUpd = $pdo->prepare('UPDATE pegawai SET password = :p WHERE id = :id');
    $stmtUpd->execute([
        ':p'  => password_hash($passBaru, PASSWORD_BCRYPT),
        ':id' => $pegawaiId,
    ]);

    catatAudit($pdo, $currentUser, 'UBAH_PASSWORD_SENDIRI', $currentUser['nama'], 'Pengguna mengganti password akunnya');
    setFlash('success', 'Password akun Anda berhasil diperbarui.');
    redirect('pages/profil.php');
}

setFlash('error', 'Aksi tidak dikenali.');
redirect('pages/profil.php');
