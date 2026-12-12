<?php
// Pemroses Approve / Tolak pengajuan Izin / Sakit / Cuti oleh Admin atau Kepala Desa

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
ensureExtendedSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan verifikasi izin/cuti tidak valid.');
    redirect('pages/izin_cuti_approve.php');
}

$id      = (int)($_POST['id'] ?? 0);
$aksi    = trim($_POST['aksi'] ?? '');
$catatan = trim($_POST['catatan_approval'] ?? '');

if ($id <= 0 || !in_array($aksi, ['APPROVE', 'TOLAK'], true) || $catatan === '') {
    setFlash('error', 'Parameter dan catatan verifikasi wajib diisi.');
    redirect('pages/izin_cuti_approve.php');
}

$stmt = $pdo->prepare('SELECT ic.*, p.nama AS pegawai_nama FROM izin_cuti ic JOIN pegawai p ON p.id = ic.pegawai_id WHERE ic.id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pengajuan = $stmt->fetch();

if (!$pengajuan) {
    setFlash('error', 'Data pengajuan izin/cuti tidak ditemukan.');
    redirect('pages/izin_cuti_approve.php');
}
if ($pengajuan['status_approval'] !== 'MENUNGGU') {
    setFlash('warning', 'Pengajuan ini sudah diverifikasi sebelumnya.');
    redirect('pages/izin_cuti_approve.php');
}
if ((int)$pengajuan['pegawai_id'] === (int)$currentUser['id']) {
    setFlash('error', 'Anda tidak dapat memverifikasi pengajuan milik Anda sendiri.');
    redirect('pages/izin_cuti_approve.php');
}

$statusBaru = $aksi === 'APPROVE' ? 'DISETUJUI' : 'DITOLAK';
$jenis      = $pengajuan['jenis'];

try {
    $pdo->beginTransaction();

    $pdo->prepare(
        'UPDATE izin_cuti
         SET status_approval = :status, approved_by = :app, catatan_approval = :cat, approved_at = NOW()
         WHERE id = :id'
    )->execute([
        ':status' => $statusBaru,
        ':app'    => (int)$currentUser['id'],
        ':cat'    => $catatan,
        ':id'     => $id,
    ]);

    if ($aksi === 'APPROVE') {
        $jadwal = getJadwalKerja($pdo);
        $ket    = "{$jenis}: {$pengajuan['alasan']} - Verifikasi: {$catatan}";

        $stmtCek = $pdo->prepare('SELECT id, metode FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
        $stmtIns = $pdo->prepare(
            'INSERT INTO absensi
             (pegawai_id, tanggal, jam_masuk, jam_pulang, metode, metode_pulang, status_kehadiran, menit_terlambat, keterangan)
             VALUES (:pid, :tgl, NULL, NULL, :metode, :mpulang, :status, 0, :ket)'
        );
        $stmtUpd = $pdo->prepare(
            'UPDATE absensi SET
                jam_masuk = NULL, jam_pulang = NULL,
                metode = :metode, metode_pulang = :mpulang,
                status_kehadiran = :status, menit_terlambat = 0, keterangan = :ket
             WHERE id = :id'
        );

        $period = new DatePeriod(
            new DateTime($pengajuan['tanggal_mulai']),
            new DateInterval('P1D'),
            (new DateTime($pengajuan['tanggal_selesai']))->modify('+1 day')
        );

        foreach ($period as $dt) {
            $tglStr = $dt->format('Y-m-d');
            if (!isHariKerja($tglStr, $jadwal, $pdo)) {
                continue;
            }
            $stmtCek->execute([':pid' => $pengajuan['pegawai_id'], ':tgl' => $tglStr]);
            $existing = $stmtCek->fetch();

            if (!$existing) {
                $stmtIns->execute([
                    ':pid'     => $pengajuan['pegawai_id'],
                    ':tgl'     => $tglStr,
                    ':metode'  => $jenis,
                    ':mpulang' => $jenis,
                    ':status'  => $jenis,
                    ':ket'     => $ket,
                ]);
            } elseif (!in_array($existing['metode'], ['FINGERPRINT', 'DINAS_LUAR'], true)) {
                $stmtUpd->execute([
                    ':metode'  => $jenis,
                    ':mpulang' => $jenis,
                    ':status'  => $jenis,
                    ':ket'     => $ket,
                    ':id'      => $existing['id'],
                ]);
            }
        }
    }

    $pdo->commit();
    catatAudit($pdo, $currentUser, 'VERIFIKASI_IZIN_CUTI', $pengajuan['pegawai_nama'], "{$statusBaru} ({$jenis} {$pengajuan['tanggal_mulai']} s/d {$pengajuan['tanggal_selesai']}): {$catatan}");
    setFlash('success', $aksi === 'APPROVE' ? "Pengajuan {$jenis} DISETUJUI dan tercatat di rekap absensi." : "Pengajuan {$jenis} DITOLAK.");
} catch (Throwable $e) {
    $pdo->rollBack();
    setFlash('error', 'Gagal memproses verifikasi: ' . $e->getMessage());
}

redirect('pages/izin_cuti_approve.php');
