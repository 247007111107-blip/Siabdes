<?php
// File ini untuk memproses penyimpanan pengaturan jadwal kerja dan radius GPS Kantor Desa Neglasari (POST)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);
ensureExtendedSchema($pdo);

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
$latRaw         = trim((string)($_POST['latitude_kantor'] ?? ''));
$lonRaw         = trim((string)($_POST['longitude_kantor'] ?? ''));
$latKantor      = is_numeric($latRaw) ? (float)$latRaw : -7.46684070;
$lonKantor      = is_numeric($lonRaw) ? (float)$lonRaw : 108.22251010;
$radiusMeter    = (int)($_POST['radius_meter'] ?? 150);
$qrWajibGps     = isset($_POST['qr_wajib_gps']) ? 1 : 0;
$retensiTahun   = (int)($_POST['retensi_tahun'] ?? 1);
if (!in_array($retensiTahun, [0, 1, 2], true)) {
    $retensiTahun = 1;
}

if (!is_numeric($latRaw) || !is_numeric($lonRaw) || $latKantor < -90 || $latKantor > 90 || $lonKantor < -180 || $lonKantor > 180 || ($latKantor == 0.0 && $lonKantor == 0.0)) {
    setFlash('error', 'Format koordinat Latitude / Longitude Kantor Desa tidak valid.');
    redirect('pages/jadwal.php');
}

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

// Normalisasi format waktu HH:MM:SS dan validasi jam pulang > jam masuk
$jamMasukSql  = strlen($jamMasuk) === 5 ? $jamMasuk . ':00' : $jamMasuk;
$jamPulangSql = strlen($jamPulang) === 5 ? $jamPulang . ':00' : $jamPulang;

if (strtotime('2000-01-01 ' . $jamPulangSql) <= strtotime('2000-01-01 ' . $jamMasukSql)) {
    setFlash('error', 'Jam pulang harus lebih akhir daripada jam masuk.');
    redirect('pages/jadwal.php');
}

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
        retensi_tahun = :retensi,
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
    ':retensi'   => $retensiTahun,
    ':uid'       => $currentUser['id'],
    ':id'        => $id,
]);

$retensiLabel = $retensiTahun > 0 ? ($retensiTahun . ' Tahun') : 'Nonaktif';
catatAudit($pdo, $currentUser, 'UBAH_JADWAL', $namaJadwal, "Jam: {$jamMasukSql}-{$jamPulangSql}, Radius: {$radiusMeter}m, QR GPS: {$qrWajibGps}, Retensi: {$retensiLabel}");
setFlash('success', "Pengaturan jadwal kerja, radius GPS, dan retensi otomatis ({$retensiLabel}) berhasil disimpan.");
redirect('pages/jadwal.php');
