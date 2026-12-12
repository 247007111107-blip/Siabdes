<?php
// Pemroses pengajuan Izin / Sakit / Cuti (POST + CSRF + cek bentrok tanggal + lampiran opsional)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan pengajuan izin/cuti tidak valid.');
    redirect('pages/izin_cuti.php');
}

$pegawaiId  = (int)$currentUser['id'];
$jenis      = trim($_POST['jenis'] ?? '');
$tglMulai   = trim($_POST['tanggal_mulai'] ?? '');
$tglSelesai = trim($_POST['tanggal_selesai'] ?? '');
$alasan     = trim($_POST['alasan'] ?? '');

if (!in_array($jenis, ['IZIN', 'SAKIT', 'CUTI'], true) || $alasan === '') {
    setFlash('error', 'Jenis pengajuan dan alasan wajib diisi.');
    redirect('pages/izin_cuti.php');
}

$dtMulai   = DateTime::createFromFormat('Y-m-d', $tglMulai);
$dtSelesai = DateTime::createFromFormat('Y-m-d', $tglSelesai);
if (
    !$dtMulai || $dtMulai->format('Y-m-d') !== $tglMulai ||
    !$dtSelesai || $dtSelesai->format('Y-m-d') !== $tglSelesai
) {
    setFlash('error', 'Format tanggal pengajuan tidak valid.');
    redirect('pages/izin_cuti.php');
}
if ($dtSelesai < $dtMulai) {
    setFlash('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
    redirect('pages/izin_cuti.php');
}

$durasi = (int)$dtMulai->diff($dtSelesai)->days + 1;
if ($durasi > 30) {
    setFlash('error', 'Durasi pengajuan maksimal 30 hari per pengajuan.');
    redirect('pages/izin_cuti.php');
}

// Pastikan minimal terdapat 1 hari kerja aktif pada rentang yang diajukan
$jadwal = getJadwalKerja($pdo);
$adaHariKerja = false;
$period = new DatePeriod($dtMulai, new DateInterval('P1D'), (clone $dtSelesai)->modify('+1 day'));
foreach ($period as $dt) {
    if (isHariKerja($dt->format('Y-m-d'), $jadwal, $pdo)) {
        $adaHariKerja = true;
        break;
    }
}
if (!$adaHariKerja) {
    setFlash('error', 'Rentang tanggal yang dipilih seluruhnya jatuh pada hari libur / di luar hari kerja.');
    redirect('pages/izin_cuti.php');
}

// Cegah pengajuan bentrok tanggal dengan izin_cuti lain
$stmtOverlap = $pdo->prepare(
    "SELECT id, tanggal_mulai, tanggal_selesai, status_approval
     FROM izin_cuti
     WHERE pegawai_id = :pid
       AND status_approval IN ('MENUNGGU', 'DISETUJUI')
       AND NOT (tanggal_selesai < :mulai OR tanggal_mulai > :selesai)
     LIMIT 1"
);
$stmtOverlap->execute([
    ':pid'     => $pegawaiId,
    ':mulai'   => $tglMulai,
    ':selesai' => $tglSelesai,
]);
if ($dup = $stmtOverlap->fetch()) {
    setFlash(
        'error',
        'Rentang tanggal bertabrakan dengan pengajuan Anda sebelumnya (' .
        formatTanggalIndo($dup['tanggal_mulai']) . ' s/d ' . formatTanggalIndo($dup['tanggal_selesai']) .
        ' — Status: ' . $dup['status_approval'] . ').'
    );
    redirect('pages/izin_cuti.php');
}

$lampiranFile = null;
if (!empty($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
    $up = uploadLampiranAman($_FILES['lampiran'], 'izin_cuti', 'ic_p' . $pegawaiId, true);
    if (!$up['ok']) {
        setFlash('error', 'Lampiran gagal diunggah: ' . $up['error']);
        redirect('pages/izin_cuti.php');
    }
    $lampiranFile = $up['filename'];
}

$stmt = $pdo->prepare(
    'INSERT INTO izin_cuti (pegawai_id, jenis, tanggal_mulai, tanggal_selesai, alasan, lampiran, status_approval)
     VALUES (:pid, :jenis, :mulai, :selesai, :alasan, :lampiran, "MENUNGGU")'
);
$stmt->execute([
    ':pid'      => $pegawaiId,
    ':jenis'    => $jenis,
    ':mulai'    => $tglMulai,
    ':selesai'  => $tglSelesai,
    ':alasan'   => $alasan,
    ':lampiran' => $lampiranFile,
]);

setFlash('success', "Pengajuan {$jenis} berhasil dikirim! Menunggu persetujuan Admin atau Kepala Desa.");
redirect('pages/izin_cuti.php');
