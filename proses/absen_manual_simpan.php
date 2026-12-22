<?php
// File ini untuk memproses pengajuan Absen Manual Darurat (validasi anti-duplikat, radius GPS Haversine, dan upload foto wajib)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan pengajuan tidak valid.');
    redirect('pages/absen_manual.php');
}

$pegawaiId   = (int)$currentUser['id'];
$tanggal     = date('Y-m-d');
$waktuServer = date('H:i:s');
$waktuInput  = trim($_POST['waktu_aktual'] ?? '');
$waktu       = $waktuServer;
$jenis       = trim($_POST['jenis'] ?? '');
$alasan      = trim($_POST['alasan'] ?? '');
$keterangan  = trim($_POST['keterangan'] ?? '');
$latRaw      = trim($_POST['latitude'] ?? '');
$lonRaw      = trim($_POST['longitude'] ?? '');

if ($waktuInput !== '' && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $waktuInput)) {
    $normWaktu = strlen($waktuInput) === 5 ? ($waktuInput . ':00') : $waktuInput;
    $tsInput   = strtotime('2000-01-01 ' . $normWaktu);
    $tsNow     = strtotime('2000-01-01 ' . $waktuServer);
    if ($tsInput !== false && $tsNow !== false) {
        if ($tsInput > $tsNow + 120) {
            setFlash('error', 'Jam kehadiran aktual tidak boleh melebihi waktu server saat ini (' . substr($waktuServer, 0, 5) . ' WIB).');
            redirect('pages/absen_manual.php');
        }
        $waktu = $normWaktu;
        if (($tsNow - $tsInput) > 300) {
            $keterangan .= ' [Jam aktual diinput: ' . substr($normWaktu, 0, 5) . ' WIB, dikirim pukul ' . substr($waktuServer, 0, 5) . ' WIB]';
        }
    }
}

$allowedJenis = ['MASUK', 'PULANG'];
$allowedAlasan = [
    'Datang Terlambat / Menyusul',
    'Tangan Luka',
    'Sidik Jari Tidak Terbaca',
    'Disabilitas / Tidak Bisa Menggunakan Tangan',
    'Mesin Error',
    'Lainnya',
];

if (!in_array($jenis, $allowedJenis, true) || !in_array($alasan, $allowedAlasan, true) || $keterangan === '') {
    setFlash('error', 'Jenis absensi, alasan kendala, dan keterangan wajib diisi.');
    redirect('pages/absen_manual.php');
}

// 1. Validasi GPS wajib dan cek radius Kantor Desa Neglasari dari tabel jadwal_kerja
if ($latRaw === '' || $lonRaw === '' || !is_numeric($latRaw) || !is_numeric($lonRaw)) {
    setFlash('error', 'Lokasi GPS wajib aktif dan terdeteksi sebelum mengirim pengajuan absen manual.');
    redirect('pages/absen_manual.php');
}

$jadwal = getJadwalKerja($pdo);

// 0. Validasi hari kerja aktif (sesuai pengaturan di pages/jadwal.php)
if (!isHariKerja($tanggal, $jadwal)) {
    setFlash('error', 'Hari ini bukan hari kerja aktif Kantor Desa Neglasari (' . $jadwal['hari_kerja'] . '). Pengajuan absen manual hanya dapat dilakukan pada hari kerja.');
    redirect('pages/absen_manual.php');
}

$lat    = (float)$latRaw;
$lon    = (float)$lonRaw;
$jarak  = hitungJarakMeter($lat, $lon, (float)$jadwal['latitude_kantor'], (float)$jadwal['longitude_kantor']);

if ($jarak > (int)$jadwal['radius_meter']) {
    setFlash(
        'error',
        "Pengajuan ditolak! Jarak Anda ({$jarak} m) melebihi radius maksimal Kantor Desa Neglasari ({$jadwal['radius_meter']} m)."
    );
    redirect('pages/absen_manual.php');
}

// 2. Cegah kecurangan: Tidak boleh ajukan 2x untuk jenis yang sama pada hari yang sama
$stmtDup = $pdo->prepare(
    "SELECT id, status_approval FROM absensi_manual
     WHERE pegawai_id = :pid AND tanggal = :tgl AND jenis = :jenis
       AND status_approval IN ('MENUNGGU', 'DISETUJUI')
     LIMIT 1"
);
$stmtDup->execute([
    ':pid'   => $pegawaiId,
    ':tgl'   => $tanggal,
    ':jenis' => $jenis,
]);
if ($dup = $stmtDup->fetch()) {
    setFlash(
        'error',
        "Anda sudah mengajukan absen manual {$jenis} hari ini (Status: {$dup['status_approval']}). Tidak dapat mengajukan 2 kali."
    );
    redirect('pages/absen_manual.php');
}

// Cek apakah sudah tercatat di absensi sah (misal sudah scan fingerprint / QR) untuk jenis yang sama hari ini
$kolomCek = $jenis === 'MASUK' ? 'jam_masuk' : 'jam_pulang';
$stmtSudah = $pdo->prepare("SELECT id FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl AND {$kolomCek} IS NOT NULL LIMIT 1");
$stmtSudah->execute([':pid' => $pegawaiId, ':tgl' => $tanggal]);
if ($stmtSudah->fetch()) {
    setFlash('error', "Absensi {$jenis} Anda hari ini sudah tercatat sah di sistem.");
    redirect('pages/absen_manual.php');
}

// Alur logis: Tidak bisa mengajukan PULANG jika belum absen MASUK (sah maupun sedang MENUNGGU ACC hari ini)
if ($jenis === 'PULANG') {
    $stmtHasMasuk = $pdo->prepare('SELECT id FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl AND jam_masuk IS NOT NULL LIMIT 1');
    $stmtHasMasuk->execute([':pid' => $pegawaiId, ':tgl' => $tanggal]);

    $stmtHasPendingMasuk = $pdo->prepare(
        "SELECT id FROM absensi_manual
         WHERE pegawai_id = :pid AND tanggal = :tgl AND jenis = 'MASUK' AND status_approval IN ('MENUNGGU', 'DISETUJUI')
         LIMIT 1"
    );
    $stmtHasPendingMasuk->execute([':pid' => $pegawaiId, ':tgl' => $tanggal]);

    if (!$stmtHasMasuk->fetch() && !$stmtHasPendingMasuk->fetch()) {
        setFlash('error', 'Anda belum memiliki catatan absen MASUK hari ini. Silakan ajukan/lakukan absen MASUK terlebih dahulu sebelum mengajukan PULANG.');
        redirect('pages/absen_manual.php');
    }
}

// 3. Validasi & upload Foto Selfie (wajib) + Foto Bukti (opsional khusus alasan Datang Terlambat / Menyusul)
$upSelfie = uploadFotoAman($_FILES['foto_selfie'] ?? [], 'selfie', 'selfie_p' . $pegawaiId);
if (!$upSelfie['ok']) {
    setFlash('error', 'Foto Selfie gagal: ' . $upSelfie['error']);
    redirect('pages/absen_manual.php');
}

$fotoBuktiName = null;
$buktiFile     = $_FILES['foto_bukti'] ?? [];
$buktiDiunggah = isset($buktiFile['error']) && $buktiFile['error'] !== UPLOAD_ERR_NO_FILE;
$buktiOpsional = ($alasan === 'Datang Terlambat / Menyusul');

if ($buktiDiunggah || !$buktiOpsional) {
    $upBukti = uploadFotoAman($buktiFile, 'bukti', 'bukti_p' . $pegawaiId);
    if (!$upBukti['ok']) {
        // Hapus file selfie yang sempat tersimpan agar tidak jadi sampah
        @unlink(ROOT_PATH . '/assets/uploads/selfie/' . $upSelfie['filename']);
        setFlash('error', 'Foto Bukti gagal: ' . $upBukti['error']);
        redirect('pages/absen_manual.php');
    }
    $fotoBuktiName = $upBukti['filename'];
}

// 4. Simpan ke tabel absensi_manual dengan status MENUNGGU
$stmtInsert = $pdo->prepare(
    'INSERT INTO absensi_manual
     (pegawai_id, tanggal, waktu_pengajuan, jenis, alasan, keterangan, foto_selfie, foto_bukti, latitude, longitude, jarak_meter, status_approval)
     VALUES
     (:pid, :tgl, :waktu, :jenis, :alasan, :ket, :selfie, :bukti, :lat, :lon, :jarak, "MENUNGGU")'
);
$stmtInsert->execute([
    ':pid'    => $pegawaiId,
    ':tgl'    => $tanggal,
    ':waktu'  => $waktu,
    ':jenis'  => $jenis,
    ':alasan' => $alasan,
    ':ket'    => $keterangan,
    ':selfie' => $upSelfie['filename'],
    ':bukti'  => $fotoBuktiName,
    ':lat'    => $lat,
    ':lon'    => $lon,
    ':jarak'  => $jarak,
]);

setFlash(
    'success',
    "Pengajuan Absen Manual ({$jenis}) berhasil dikirim! Status saat ini MENUNGGU persetujuan Admin atau Kepala Desa Neglasari."
);
redirect('pages/absen_manual.php');
