<?php
// Pemroses Approve / Tolak pengajuan Dinas Luar oleh Admin atau Kepala Desa serta pencatatan otomatis ke tabel absensi (DINAS_LUAR)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

ensureDinasLuarSchema($pdo);
$currentUser = requireRole(['admin', 'kepala_desa']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan verifikasi dinas luar tidak valid.');
    redirect('pages/dinas_luar_approve.php');
}

$id      = (int)($_POST['id'] ?? 0);
$aksi    = trim($_POST['aksi'] ?? '');
$catatan = trim($_POST['catatan_approval'] ?? '');

if ($id <= 0 || !in_array($aksi, ['APPROVE', 'TOLAK'], true)) {
    setFlash('error', 'Parameter verifikasi tidak valid.');
    redirect('pages/dinas_luar_approve.php');
}

if ($catatan === '') {
    setFlash('error', 'Catatan verifikasi wajib diisi.');
    redirect('pages/dinas_luar_approve.php');
}

$stmt = $pdo->prepare('SELECT * FROM dinas_luar WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pengajuan = $stmt->fetch();

if (!$pengajuan) {
    setFlash('error', 'Data pengajuan dinas luar tidak ditemukan.');
    redirect('pages/dinas_luar_approve.php');
}

if ($pengajuan['status_approval'] !== 'MENUNGGU') {
    setFlash('warning', 'Pengajuan dinas luar ini sudah diverifikasi sebelumnya.');
    redirect('pages/dinas_luar_approve.php');
}

// Cegah konflik kepentingan: Admin / Kepala Desa tidak boleh menyetujui atau menolak pengajuan miliknya sendiri
if ((int)$pengajuan['pegawai_id'] === (int)$currentUser['id']) {
    setFlash('error', 'Anda tidak dapat memverifikasi pengajuan Dinas Luar milik Anda sendiri. Verifikasi wajib dilakukan oleh Admin atau Kepala Desa lain.');
    redirect('pages/dinas_luar_approve.php');
}

$statusBaru = $aksi === 'APPROVE' ? 'DISETUJUI' : 'DITOLAK';

try {
    $pdo->beginTransaction();

    $stmtUpd = $pdo->prepare(
        'UPDATE dinas_luar
         SET status_approval = :status,
             approved_by = :approver,
             catatan_approval = :catatan,
             approved_at = NOW()
         WHERE id = :id'
    );
    $stmtUpd->execute([
        ':status'   => $statusBaru,
        ':approver' => $currentUser['id'],
        ':catatan'  => $catatan,
        ':id'       => $id,
    ]);

    if ($aksi === 'APPROVE') {
        $jadwal = getJadwalKerja($pdo);
        $ketDl  = 'Dinas Luar: ' . $pengajuan['tujuan_instansi'] . ' (' . $pengajuan['kota_lokasi'] . ')'
            . (!empty($pengajuan['nomor_spt']) ? ' | SPT: ' . $pengajuan['nomor_spt'] : '')
            . ' - Verifikasi: ' . $catatan;

        $stmtCek = $pdo->prepare('SELECT id, metode, keterangan FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
        $stmtIns = $pdo->prepare(
            'INSERT INTO absensi
             (pegawai_id, tanggal, jam_masuk, jam_pulang, metode, metode_pulang, status_kehadiran, menit_terlambat, keterangan)
             VALUES (:pid, :tgl, :masuk, :pulang, "DINAS_LUAR", "DINAS_LUAR", "TEPAT_WAKTU", 0, :ket)'
        );
        $stmtUpAbs = $pdo->prepare(
            'UPDATE absensi SET
                jam_masuk = :masuk,
                jam_pulang = :pulang,
                metode = "DINAS_LUAR",
                metode_pulang = "DINAS_LUAR",
                status_kehadiran = "TEPAT_WAKTU",
                menit_terlambat = 0,
                keterangan = :ket
             WHERE id = :id'
        );
        $stmtAppendKet = $pdo->prepare(
            'UPDATE absensi SET keterangan = CONCAT(COALESCE(keterangan, ""), " | ", :ket) WHERE id = :id'
        );

        $period = new DatePeriod(
            new DateTime($pengajuan['tanggal_mulai']),
            new DateInterval('P1D'),
            (new DateTime($pengajuan['tanggal_selesai']))->modify('+1 day')
        );

        foreach ($period as $dt) {
            $tglStr = $dt->format('Y-m-d');
            $stmtCek->execute([
                ':pid' => $pengajuan['pegawai_id'],
                ':tgl' => $tglStr,
            ]);
            $existing = $stmtCek->fetch();

            if (!$existing) {
                $stmtIns->execute([
                    ':pid'    => $pengajuan['pegawai_id'],
                    ':tgl'    => $tglStr,
                    ':masuk'  => $jadwal['jam_masuk'],
                    ':pulang' => $jadwal['jam_pulang'],
                    ':ket'    => $ketDl,
                ]);
            } elseif ($existing['metode'] !== 'FINGERPRINT') {
                $stmtUpAbs->execute([
                    ':masuk'  => $jadwal['jam_masuk'],
                    ':pulang' => $jadwal['jam_pulang'],
                    ':ket'    => $ketDl,
                    ':id'     => $existing['id'],
                ]);
            } else {
                $stmtAppendKet->execute([
                    ':ket' => $ketDl,
                    ':id'  => $existing['id'],
                ]);
            }
        }
    }

    $pdo->commit();
    catatAudit($pdo, $currentUser, 'VERIFIKASI_DINAS_LUAR', "ID {$id} (Pegawai {$pengajuan['pegawai_id']})", "{$statusBaru} ({$pengajuan['tujuan_instansi']} {$pengajuan['tanggal_mulai']} s/d {$pengajuan['tanggal_selesai']}): {$catatan}");
    setFlash(
        'success',
        $aksi === 'APPROVE'
            ? 'Pengajuan Dinas Luar DISETUJUI dan otomatis tercatat pada rekap absensi dengan metode DINAS_LUAR.'
            : 'Pengajuan Dinas Luar telah DITOLAK.'
    );
} catch (Throwable $e) {
    $pdo->rollBack();
    setFlash('error', 'Terjadi kesalahan saat memproses verifikasi dinas luar: ' . $e->getMessage());
}

redirect('pages/dinas_luar_approve.php');
