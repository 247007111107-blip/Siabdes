<?php
// Pemroses pengajuan Absensi Dinas Luar / Perjalanan Dinas (bebas radius kantor, wajib GPS, SPT, & foto kegiatan)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

ensureDinasLuarSchema($pdo);
$currentUser = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan pengajuan dinas luar tidak valid.');
    redirect('pages/dinas_luar.php');
}

$pegawaiId      = (int)$currentUser['id'];
$tglMulai       = trim($_POST['tanggal_mulai'] ?? '');
$tglSelesai     = trim($_POST['tanggal_selesai'] ?? '');
$tujuanInstansi = trim($_POST['tujuan_instansi'] ?? '');
$kotaLokasi     = trim($_POST['kota_lokasi'] ?? '');
$nomorSpt       = trim($_POST['nomor_spt'] ?? '');
$keperluan      = trim($_POST['keperluan'] ?? '');
$latRaw         = trim($_POST['latitude'] ?? '');
$lonRaw         = trim($_POST['longitude'] ?? '');

$dtMulai   = DateTime::createFromFormat('Y-m-d', $tglMulai);
$dtSelesai = DateTime::createFromFormat('Y-m-d', $tglSelesai);

if (
    !$dtMulai || $dtMulai->format('Y-m-d') !== $tglMulai ||
    !$dtSelesai || $dtSelesai->format('Y-m-d') !== $tglSelesai
) {
    setFlash('error', 'Format tanggal mulai dan selesai tidak valid.');
    redirect('pages/dinas_luar.php');
}

if ($dtSelesai < $dtMulai) {
    setFlash('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
    redirect('pages/dinas_luar.php');
}

$durasiHari = (int)$dtMulai->diff($dtSelesai)->days + 1;
if ($durasiHari > 30) {
    setFlash('error', 'Durasi perjalanan dinas maksimal 30 hari per pengajuan.');
    redirect('pages/dinas_luar.php');
}

if ($tujuanInstansi === '' || $kotaLokasi === '' || $keperluan === '') {
    setFlash('error', 'Tujuan/instansi, kota/wilayah, dan keperluan dinas wajib diisi.');
    redirect('pages/dinas_luar.php');
}

// Rekam koordinat GPS lokasi tugas sebenarnya (tanpa dibatasi radius kantor desa)
if ($latRaw === '' || $lonRaw === '' || !is_numeric($latRaw) || !is_numeric($lonRaw)) {
    setFlash('error', 'Koordinat GPS lokasi tugas wajib aktif dan terdeteksi sebelum mengirim pengajuan.');
    redirect('pages/dinas_luar.php');
}

$jadwal = getJadwalKerja($pdo);
$lat    = (float)$latRaw;
$lon    = (float)$lonRaw;
$jarak  = hitungJarakMeter($lat, $lon, (float)$jadwal['latitude_kantor'], (float)$jadwal['longitude_kantor']);

// Cek tumpang-tindih tanggal dengan pengajuan dinas luar yang aktif/menunggu
$stmtOverlap = $pdo->prepare(
    "SELECT id, tanggal_mulai, tanggal_selesai, status_approval
     FROM dinas_luar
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
        'Rentang tanggal bertabrakan dengan pengajuan Dinas Luar Anda (' .
        formatTanggalIndo($dup['tanggal_mulai']) . ' s/d ' . formatTanggalIndo($dup['tanggal_selesai']) .
        ' — Status: ' . $dup['status_approval'] . ').'
    );
    redirect('pages/dinas_luar.php');
}

// Validasi & upload Surat Tugas (SPT: JPG/PNG/WEBP/PDF) + Foto Kegiatan di lokasi (JPG/PNG/WEBP)
$upSpt = uploadLampiranAman($_FILES['foto_spt'] ?? [], 'spt', 'spt_p' . $pegawaiId, true, 'Lampiran Surat Tugas (SPT) wajib diunggah.');
if (!$upSpt['ok']) {
    setFlash('error', 'Surat Tugas (SPT) gagal: ' . $upSpt['error']);
    redirect('pages/dinas_luar.php');
}

$upKegiatan = uploadFotoAman($_FILES['foto_kegiatan'] ?? [], 'dinas_luar', 'dl_p' . $pegawaiId);
if (!$upKegiatan['ok']) {
    @unlink(ROOT_PATH . '/assets/uploads/spt/' . $upSpt['filename']);
    setFlash('error', 'Foto Kegiatan gagal: ' . $upKegiatan['error']);
    redirect('pages/dinas_luar.php');
}

$stmtIns = $pdo->prepare(
    'INSERT INTO dinas_luar
     (pegawai_id, tanggal_mulai, tanggal_selesai, tujuan_instansi, kota_lokasi, keperluan, nomor_spt, foto_spt, foto_kegiatan, latitude, longitude, jarak_kantor_meter, status_approval)
     VALUES
     (:pid, :mulai, :selesai, :tujuan, :kota, :keperluan, :spt_no, :spt_file, :keg_file, :lat, :lon, :jarak, "MENUNGGU")'
);
$stmtIns->execute([
    ':pid'       => $pegawaiId,
    ':mulai'     => $tglMulai,
    ':selesai'   => $tglSelesai,
    ':tujuan'    => $tujuanInstansi,
    ':kota'      => $kotaLokasi,
    ':keperluan' => $keperluan,
    ':spt_no'    => $nomorSpt !== '' ? $nomorSpt : null,
    ':spt_file'  => $upSpt['filename'],
    ':keg_file'  => $upKegiatan['filename'],
    ':lat'       => $lat,
    ':lon'       => $lon,
    ':jarak'     => $jarak,
]);

setFlash(
    'success',
    "Pengajuan Dinas Luar ({$durasiHari} hari ke {$tujuanInstansi}) berhasil dikirim! Status saat ini MENUNGGU persetujuan Admin atau Kepala Desa."
);
redirect('pages/dinas_luar.php');
