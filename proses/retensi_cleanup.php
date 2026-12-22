<?php
// File ini untuk memproses tombol "Bersihkan Data Lama Sekarang" oleh Admin di halaman Pengaturan Jadwal & Penyimpanan

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';
require_once __DIR__ . '/../config/retensi_helper.php';

$currentUser = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan pembersihan penyimpanan tidak valid.');
    redirect('pages/jadwal.php');
}

$jadwal       = getJadwalKerja($pdo);
$retensiTahun = (int)($jadwal['retensi_tahun'] ?? 1);

if ($retensiTahun <= 0) {
    setFlash('warning', 'Mode Hapus Otomatis saat ini sedang Nonaktif. Pilih batas retensi 1 Tahun atau 2 Tahun lalu simpan pengaturan terlebih dahulu.');
    redirect('pages/jadwal.php');
}

$res = jalankanAutoCleanup($pdo, $retensiTahun, true, $currentUser);

if ($res['rows_deleted'] > 0 || $res['files_deleted'] > 0) {
    setFlash(
        'success',
        "Pembersihan selesai (batas retensi {$retensiTahun} tahun / sebelum " . formatTanggalIndo($res['cutoff_date']) . "): "
        . "{$res['rows_deleted']} baris data lama & {$res['files_deleted']} file lampiran berhasil dihapus (menghemat " . formatUkuranByte($res['bytes_freed']) . ")."
    );
} else {
    setFlash(
        'info',
        "Penyimpanan sudah bersih! Tidak ditemukan data atau file lampiran yang lebih lama dari {$retensiTahun} tahun (sebelum " . formatTanggalIndo($res['cutoff_date']) . ")."
    );
}

redirect('pages/jadwal.php');
