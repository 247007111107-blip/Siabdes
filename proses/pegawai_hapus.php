<?php
// File ini untuk memproses penghapusan data pegawai (POST) dengan proteksi agar Admin tidak menghapus akunnya sendiri

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan hapus tidak valid.');
    redirect('pages/pegawai.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'ID pegawai tidak valid.');
    redirect('pages/pegawai.php');
}

if ($id === (int)$currentUser['id']) {
    setFlash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
    redirect('pages/pegawai.php');
}

$stmt = $pdo->prepare('DELETE FROM pegawai WHERE id = :id');
$stmt->execute([':id' => $id]);

setFlash('success', 'Data pegawai berhasil dihapus dari sistem.');
redirect('pages/pegawai.php');
