<?php
// File ini untuk memproses penyimpanan pengaturan jadwal kerja dan radius GPS Kantor Desa Neglasari (POST)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);
ensureQrSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan tidak valid.');
    redirect('pages/jadwal.php');
}

$id             = (int)($_POST['id'] ?? 1);
$namaJadwal     = trim($_POST['nama_jadwal'] ?? 'Jam Kerja Resmi Kantor Desa Neglasari');
$jamMasuk       = trim($_POST['jam_masuk'] ?? '08:00');
$jamPulang      = trim($_POST['jam_pulang'] ?? '16:00');
$toleransiTelat = (int)($_POST['toleransi_telat'] ?? 15);
$hariKerjaArr   = $_POST['hari_kerja'] ?? [];
$latKantor      = (float)($_POST['latitude_kantor'] ?? -6.91746390);
$lonKantor      = (float)($_POST['longitude_kantor'] ?? 107.61912280);
$radiusMeter    = (int)($_POST['radius_meter'] ?? 150);
$qrWajibGps     = isset($_POST['qr_wajib_gps']) ? 1 : 0;

$validHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$hariTerpilih = array_values(array_intersect($validHari, is_array($hariKerjaArr) ? $hariKerjaArr : []));

if (empty($hariTerpilih)) {
    setFlash('error', 'Pilih minimal 1 hari kerja.');
    redirect('pages/jadwal.php');
}

if ($toleransiTelat < 0 || $toleransiTelat > 180) {
    setFlash('error', 'Toleransi keterlambatan harus antara 0 sampai 180 menit.');
    redirect('pages/jadwal.php');
}

if ($radiusMeter < 20 || $radiusMeter > 5000) {
    setFlash('error', 'Radius GPS harus antara 20 sampai 5000 meter.');
    redirect('pages/jadwal.php');
}

// Normalisasi format waktu HH:MM:SS
$jamMasukSql  = strlen($jamMasuk) === 5 ? $jamMasuk . ':00' : $jamMasuk;
$jamPulangSql = strlen($jamPulang) === 5 ? $jamPulang . ':00' : $jamPulang;

$stmt = $pdo->prepare(
    'UPDATE jadwal_kerja SET
        nama_jadwal = :nama,
        jam_masuk = :masuk,
        jam_pulang = :pulang,
        toleransi_telat = :toleransi,
        hari_kerja = :hari,
        latitude_kantor = :lat,
        longitude_kantor = :lon,
        radius_meter = :radius,
        qr_wajib_gps = :qrgps,
        updated_by = :uid
     WHERE id = :id'
);
$stmt->execute([
    ':nama'      => $namaJadwal,
    ':masuk'     => $jamMasukSql,
    ':pulang'    => $jamPulangSql,
    ':toleransi' => $toleransiTelat,
    ':hari'      => implode(',', $hariTerpilih),
    ':lat'       => $latKantor,
    ':lon'       => $lonKantor,
    ':radius'    => $radiusMeter,
    ':qrgps'     => $qrWajibGps,
    ':uid'       => $currentUser['id'],
    ':id'        => $id,
]);

setFlash('success', 'Pengaturan jadwal kerja & radius GPS Kantor Desa Neglasari berhasil disimpan.');
redirect('pages/jadwal.php');
