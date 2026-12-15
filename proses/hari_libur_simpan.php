<?php
// Pemroses tambah / hapus tanggal Hari Libur (khusus Admin) + pencatatan audit log

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);
ensureExtendedSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan hari libur tidak valid.');
    redirect('pages/hari_libur.php');
}

$aksi = trim($_POST['aksi'] ?? '');

if ($aksi === 'tambah') {
    $tanggal    = trim($_POST['tanggal'] ?? '');
    $jenis      = trim($_POST['jenis'] ?? 'NASIONAL');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
        setFlash('error', 'Format tanggal libur tidak valid.');
        redirect('pages/hari_libur.php');
    }
    if (!in_array($jenis, ['NASIONAL', 'CUTI_BERSAMA', 'DESA'], true) || $keterangan === '') {
        setFlash('error', 'Kategori dan keterangan hari libur wajib diisi.');
        redirect('pages/hari_libur.php');
    }

    $stmtCek = $pdo->prepare('SELECT id FROM hari_libur WHERE tanggal = :tgl LIMIT 1');
    $stmtCek->execute([':tgl' => $tanggal]);
    if ($stmtCek->fetch()) {
        setFlash('error', 'Tanggal ' . formatTanggalIndo($tanggal) . ' sudah terdaftar sebagai hari libur.');
        redirect('pages/hari_libur.php');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO hari_libur (tanggal, keterangan, jenis, created_by)
         VALUES (:tgl, :ket, :jenis, :uid)'
    );
    $stmt->execute([
        ':tgl'   => $tanggal,
        ':ket'   => $keterangan,
        ':jenis' => $jenis,
        ':uid'   => (int)$currentUser['id'],
    ]);

    catatAudit($pdo, $currentUser, 'TAMBAH_HARI_LIBUR', $tanggal, "{$jenis}: {$keterangan}");
    setFlash('success', 'Hari libur "' . $keterangan . '" (' . formatTanggalIndo($tanggal) . ') berhasil ditambahkan.');
    redirect('pages/hari_libur.php?tahun=' . date('Y', strtotime($tanggal)));
}

if ($aksi === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);
    $stOld = $pdo->prepare('SELECT tanggal, keterangan FROM hari_libur WHERE id = :id LIMIT 1');
    $stOld->execute([':id' => $id]);
    $old = $stOld->fetch();

    if ($old) {
        $pdo->prepare('DELETE FROM hari_libur WHERE id = :id')->execute([':id' => $id]);
        catatAudit($pdo, $currentUser, 'HAPUS_HARI_LIBUR', $old['tanggal'], $old['keterangan']);
        setFlash('success', 'Tanggal libur berhasil dihapus.');
    } else {
        setFlash('error', 'Data hari libur tidak ditemukan.');
    }
    redirect('pages/hari_libur.php');
}

setFlash('error', 'Aksi tidak valid.');
redirect('pages/hari_libur.php');
