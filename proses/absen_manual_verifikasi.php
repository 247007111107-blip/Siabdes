<?php
// File ini untuk memproses Approve / Tolak pengajuan Absen Manual oleh Admin atau Kepala Desa serta memasukkan data sah ke tabel absensi (metode MANUAL)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Permintaan verifikasi tidak valid.');
    redirect('pages/absen_manual_approve.php');
}

$id      = (int)($_POST['id'] ?? 0);
$aksi    = trim($_POST['aksi'] ?? '');
$catatan = trim($_POST['catatan_approval'] ?? '');

if ($id <= 0 || !in_array($aksi, ['APPROVE', 'TOLAK'], true)) {
    setFlash('error', 'Parameter verifikasi tidak valid.');
    redirect('pages/absen_manual_approve.php');
}

if ($catatan === '') {
    setFlash('error', 'Catatan verifikasi wajib diisi.');
    redirect('pages/absen_manual_approve.php');
}

$stmt = $pdo->prepare('SELECT * FROM absensi_manual WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pengajuan = $stmt->fetch();

if (!$pengajuan) {
    setFlash('error', 'Data pengajuan absen manual tidak ditemukan.');
    redirect('pages/absen_manual_approve.php');
}

if ($pengajuan['status_approval'] !== 'MENUNGGU') {
    setFlash('warning', 'Pengajuan ini sudah pernah diverifikasi sebelumnya.');
    redirect('pages/absen_manual_approve.php');
}

// Cegah konflik kepentingan: Admin / Kepala Desa tidak boleh menyetujui atau menolak pengajuan miliknya sendiri
if ((int)$pengajuan['pegawai_id'] === (int)$currentUser['id']) {
    setFlash('error', 'Anda tidak dapat memverifikasi pengajuan absen manual milik Anda sendiri. Verifikasi wajib dilakukan oleh Admin atau Kepala Desa lain.');
    redirect('pages/absen_manual_approve.php');
}

$statusBaru = $aksi === 'APPROVE' ? 'DISETUJUI' : 'DITOLAK';

try {
    $pdo->beginTransaction();

    // 1. Update status pada absensi_manual
    $stmtUpd = $pdo->prepare(
        'UPDATE absensi_manual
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

    // 2. Jika APPROVE, masukkan/perbarui ke tabel absensi dengan metode = 'MANUAL'
    if ($aksi === 'APPROVE') {
        $jadwal = getJadwalKerja($pdo);
        $ketAbsen = 'Manual (' . $pengajuan['alasan'] . ') - Verifikasi: ' . $catatan;

        $stmtCek = $pdo->prepare('SELECT * FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
        $stmtCek->execute([
            ':pid' => $pengajuan['pegawai_id'],
            ':tgl' => $pengajuan['tanggal'],
        ]);
        $existing = $stmtCek->fetch();

        if ($pengajuan['jenis'] === 'MASUK') {
            $eval = hitungStatusKehadiran($pengajuan['waktu_pengajuan'], $jadwal);

            if (!$existing) {
                $stmtIns = $pdo->prepare(
                    'INSERT INTO absensi
                     (pegawai_id, tanggal, jam_masuk, metode, status_kehadiran, menit_terlambat, keterangan)
                     VALUES (:pid, :tgl, :masuk, "MANUAL", :status, :telat, :ket)'
                );
                $stmtIns->execute([
                    ':pid'    => $pengajuan['pegawai_id'],
                    ':tgl'    => $pengajuan['tanggal'],
                    ':masuk'  => $pengajuan['waktu_pengajuan'],
                    ':status' => $eval['status'],
                    ':telat'  => $eval['menit_terlambat'],
                    ':ket'    => $ketAbsen,
                ]);
            } else {
                $ketGabung = !empty($existing['keterangan']) ? ($ketAbsen . ' | ' . $existing['keterangan']) : $ketAbsen;
                $stmtUp = $pdo->prepare(
                    'UPDATE absensi SET
                        jam_masuk = :masuk,
                        metode = "MANUAL",
                        status_kehadiran = :status,
                        menit_terlambat = :telat,
                        keterangan = :ket
                     WHERE id = :id'
                );
                $stmtUp->execute([
                    ':masuk'  => $pengajuan['waktu_pengajuan'],
                    ':status' => $eval['status'],
                    ':telat'  => $eval['menit_terlambat'],
                    ':ket'    => $ketGabung,
                    ':id'     => $existing['id'],
                ]);
            }
        } else {
            // Jenis PULANG
            if (!$existing) {
                $stmtIns = $pdo->prepare(
                    'INSERT INTO absensi
                     (pegawai_id, tanggal, jam_pulang, metode, metode_pulang, status_kehadiran, menit_terlambat, keterangan)
                     VALUES (:pid, :tgl, :pulang, "MANUAL", "MANUAL", "TEPAT_WAKTU", 0, :ket)'
                );
                $stmtIns->execute([
                    ':pid'    => $pengajuan['pegawai_id'],
                    ':tgl'    => $pengajuan['tanggal'],
                    ':pulang' => $pengajuan['waktu_pengajuan'],
                    ':ket'    => $ketAbsen,
                ]);
            } else {
                $stmtUp = $pdo->prepare(
                    'UPDATE absensi SET
                        jam_pulang = :pulang,
                        metode_pulang = "MANUAL",
                        keterangan = CONCAT(COALESCE(keterangan, ""), " | Pulang ", :ket)
                     WHERE id = :id'
                );
                $stmtUp->execute([
                    ':pulang' => $pengajuan['waktu_pengajuan'],
                    ':ket'    => $ketAbsen,
                    ':id'     => $existing['id'],
                ]);
            }
        }
    }

    $pdo->commit();
    catatAudit($pdo, $currentUser, 'VERIFIKASI_MANUAL', "ID {$id} (Pegawai {$pengajuan['pegawai_id']})", "{$statusBaru} ({$pengajuan['jenis']} {$pengajuan['tanggal']}): {$catatan}");
    setFlash(
        'success',
        $aksi === 'APPROVE'
            ? 'Pengajuan absen manual berhasil DISETUJUI dan tercatat di rekap absensi dengan metode MANUAL.'
            : 'Pengajuan absen manual telah DITOLAK.'
    );
} catch (Throwable $e) {
    $pdo->rollBack();
    setFlash('error', 'Terjadi kesalahan saat memproses verifikasi: ' . $e->getMessage());
}

redirect('pages/absen_manual_approve.php');
