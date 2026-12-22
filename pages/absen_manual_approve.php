<?php
// File ini untuk halaman verifikasi (Approve / Tolak + catatan) pengajuan Absen Manual oleh Admin atau Kepala Desa Neglasari

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
$pageTitle   = 'Verifikasi Absensi Manual';
$activeMenu  = 'absen_approve';

$filterStatus = trim($_GET['status'] ?? 'MENUNGGU');
$allowedStatus = ['MENUNGGU', 'DISETUJUI', 'DITOLAK', 'SEMUA'];
if (!in_array($filterStatus, $allowedStatus, true)) {
    $filterStatus = 'MENUNGGU';
}

$sql = 'SELECT am.*, p.nama AS pegawai_nama, p.jabatan, p.nik, app.nama AS approver_nama
        FROM absensi_manual am
        JOIN pegawai p ON p.id = am.pegawai_id
        LEFT JOIN pegawai app ON app.id = am.approved_by';
$params = [];
if ($filterStatus !== 'SEMUA') {
    $sql .= ' WHERE am.status_approval = :status';
    $params[':status'] = $filterStatus;
}
$sql .= ' ORDER BY FIELD(am.status_approval, "MENUNGGU", "DISETUJUI", "DITOLAK"), am.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pengajuanList = $stmt->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="space-y-5">
    <!-- Tab Filter Status -->
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2 text-xs font-semibold">
            <?php foreach (['MENUNGGU' => 'Menunggu Verifikasi', 'DISETUJUI' => 'Disetujui', 'DITOLAK' => 'Ditolak', 'SEMUA' => 'Semua Pengajuan'] as $key => $label): ?>
                <?php $active = $filterStatus === $key ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'; ?>
                <a href="<?= e(url('pages/absen_manual_approve.php?status=' . $key)) ?>" class="px-3.5 py-2 rounded-xl transition <?= $active ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="text-xs text-slate-500">
            Menampilkan <strong><?= count($pengajuanList) ?></strong> pengajuan.
        </div>
    </div>

    <?php if (empty($pengajuanList)): ?>
        <div class="bg-white rounded-2xl p-10 text-center border border-slate-200 text-slate-500 text-sm">
            Tidak ada pengajuan absen manual pada kategori <strong><?= e($filterStatus) ?></strong>.
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-5">
            <?php foreach ($pengajuanList as $item): ?>
                <?php
                $badgeCls = [
                    'MENUNGGU'  => 'bg-sky-100 text-sky-800 border-sky-200',
                    'DISETUJUI' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'DITOLAK'   => 'bg-rose-100 text-rose-800 border-rose-200',
                ][$item['status_approval']] ?? 'bg-slate-100 text-slate-700';

                $selfieUrl = urlUploadTerproteksi('selfie', $item['foto_selfie']) ?: url('assets/uploads/selfie/' . $item['foto_selfie']);
                $hasBukti  = !empty($item['foto_bukti']);
                $buktiUrl  = $hasBukti ? (urlUploadTerproteksi('bukti', $item['foto_bukti']) ?: url('assets/uploads/bukti/' . $item['foto_bukti'])) : null;
                $mapsUrl   = 'https://www.google.com/maps?q=' . urlencode($item['latitude'] . ',' . $item['longitude']);
                ?>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-slate-800"><?= e($item['pegawai_nama']) ?></span>
                            <span class="text-xs text-slate-500 ml-1">(<?= e($item['jabatan']) ?> &bull; NIPD: <?= e($item['nik']) ?>)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 text-xs font-bold">
                                <?= e($item['jenis']) ?> &bull; <?= e(substr($item['waktu_pengajuan'], 0, 5)) ?> WIB
                            </span>
                            <span class="px-2.5 py-1 rounded-full border text-xs font-bold <?= $badgeCls ?>">
                                <?= e($item['status_approval']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <!-- Foto Selfie & Bukti -->
                        <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                            <div>
                                <div class="text-[11px] font-semibold text-slate-500 mb-1">Foto Selfie</div>
                                <a href="<?= e($selfieUrl) ?>" target="_blank" title="Klik untuk perbesar">
                                    <img src="<?= e($selfieUrl) ?>" alt="Foto Selfie"
                                         class="w-full h-36 object-cover rounded-xl border border-slate-200 hover:opacity-90 transition">
                                </a>
                            </div>
                            <div>
                                <div class="text-[11px] font-semibold text-slate-500 mb-1">Foto Bukti Kendala</div>
                                <?php if ($hasBukti && $buktiUrl): ?>
                                    <a href="<?= e($buktiUrl) ?>" target="_blank" title="Klik untuk perbesar">
                                        <img src="<?= e($buktiUrl) ?>" alt="Foto Bukti"
                                             class="w-full h-36 object-cover rounded-xl border border-slate-200 hover:opacity-90 transition">
                                    </a>
                                <?php else: ?>
                                    <div class="w-full h-36 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center text-center p-3 text-[11px] text-slate-500">
                                        Tidak dilampirkan<br>(Opsional untuk Datang Terlambat)
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Detail Pengajuan & Aksi Verifikasi -->
                        <div class="lg:col-span-7 flex flex-col justify-between space-y-4">
                            <div class="space-y-2 text-xs">
                                <div class="grid grid-cols-2 gap-2">
                                    <div><span class="text-slate-500">Tanggal:</span> <strong><?= e(formatTanggalIndo($item['tanggal'])) ?></strong></div>
                                    <div>
                                        <span class="text-slate-500">Jarak GPS:</span>
                                        <strong class="text-emerald-700"><?= (int)$item['jarak_meter'] ?> meter</strong>
                                        <a href="<?= e($mapsUrl) ?>" target="_blank" class="text-sky-600 hover:underline ml-1">(Lihat Peta)</a>
                                    </div>
                                </div>
                                <div>
                                    <span class="text-slate-500">Alasan:</span>
                                    <span class="inline-block px-2 py-0.5 rounded bg-amber-50 text-amber-900 font-semibold border border-amber-200"><?= e($item['alasan']) ?></span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 leading-relaxed">
                                    <strong>Keterangan Pegawai:</strong><br><?= nl2br(e($item['keterangan'])) ?>
                                </div>
                            </div>

                            <?php if ($item['status_approval'] === 'MENUNGGU'): ?>
                                <?php if ((int)$item['pegawai_id'] === (int)$currentUser['id']): ?>
                                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                        <strong>Tidak Dapat Verifikasi Sendiri:</strong> Ini adalah pengajuan milik Anda sendiri. Demi transparansi, persetujuan wajib dilakukan oleh Admin atau Kepala Desa lainnya.
                                    </div>
                                <?php else: ?>
                                    <form action="<?= e(url('proses/absen_manual_verifikasi.php')) ?>" method="POST" class="space-y-3 pt-2 border-t border-slate-200">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikasi (Admin / Kepala Desa)</label>
                                            <input type="text" name="catatan_approval" required
                                                   placeholder="Contoh: Terverifikasi hadir di kantor / Bukti kurang jelas"
                                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 outline-none">
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <button type="submit" name="aksi" value="APPROVE"
                                                    onclick="return confirm('Setujui pengajuan absen manual ini? Data akan langsung masuk ke rekap absensi sah (metode MANUAL).');"
                                                    class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition">
                                                &#10003; APPROVE (Setujui)
                                            </button>
                                            <button type="submit" name="aksi" value="TOLAK"
                                                    onclick="return confirm('Tolak pengajuan absen manual ini?');"
                                                    class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition">
                                                &#10005; TOLAK
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                                    <div><strong>Diverifikasi oleh:</strong> <?= e($item['approver_nama'] ?? '-') ?> pada <?= e($item['approved_at'] ? date('d/m/Y H:i', strtotime($item['approved_at'])) : '-') ?></div>
                                    <div class="mt-1"><strong>Catatan:</strong> <?= e($item['catatan_approval'] ?: '-') ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
