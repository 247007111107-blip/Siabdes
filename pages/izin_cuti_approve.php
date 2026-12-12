<?php
// Halaman verifikasi (Approve / Tolak) pengajuan Izin, Sakit, & Cuti oleh Admin atau Kepala Desa

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
ensureExtendedSchema($pdo);

$pageTitle  = 'Verifikasi Izin & Cuti';
$activeMenu = 'izin_approve';

$filterStatus  = trim($_GET['status'] ?? 'MENUNGGU');
$allowedStatus = ['MENUNGGU', 'DISETUJUI', 'DITOLAK', 'SEMUA'];
if (!in_array($filterStatus, $allowedStatus, true)) {
    $filterStatus = 'MENUNGGU';
}

$sql = 'SELECT ic.*, p.nama AS pegawai_nama, p.jabatan, p.nik, app.nama AS approver_nama
        FROM izin_cuti ic
        JOIN pegawai p ON p.id = ic.pegawai_id
        LEFT JOIN pegawai app ON app.id = ic.approved_by';
$params = [];
if ($filterStatus !== 'SEMUA') {
    $sql .= ' WHERE ic.status_approval = :status';
    $params[':status'] = $filterStatus;
}
$sql .= ' ORDER BY FIELD(ic.status_approval, "MENUNGGU", "DISETUJUI", "DITOLAK"), ic.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pengajuanList = $stmt->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="space-y-5">
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2 text-xs font-semibold">
            <?php foreach (['MENUNGGU' => 'Menunggu Verifikasi', 'DISETUJUI' => 'Disetujui', 'DITOLAK' => 'Ditolak', 'SEMUA' => 'Semua Pengajuan'] as $key => $label): ?>
                <?php $active = $filterStatus === $key ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'; ?>
                <a href="<?= e(url('pages/izin_cuti_approve.php?status=' . $key)) ?>" class="px-3.5 py-2 rounded-xl transition <?= $active ?>">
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
            Tidak ada pengajuan izin/cuti pada kategori <strong><?= e($filterStatus) ?></strong>.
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
                $mInfo  = infoMetodeAbsensi($item['jenis']);
                $durasi = (int)(new DateTime($item['tanggal_mulai']))->diff(new DateTime($item['tanggal_selesai']))->days + 1;
                $lampUrl = !empty($item['lampiran']) ? urlUploadTerproteksi('izin_cuti', $item['lampiran']) : null;
                $isPdf   = $lampUrl && strtolower(pathinfo((string)$item['lampiran'], PATHINFO_EXTENSION)) === 'pdf';
                ?>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-slate-800"><?= e($item['pegawai_nama']) ?></span>
                            <span class="text-xs text-slate-500 ml-1">(<?= e($item['jabatan']) ?> &bull; NIK: <?= e($item['nik']) ?>)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full border text-xs font-bold <?= $mInfo['badgeClass'] ?>">
                                <?= e($item['jenis']) ?> &bull; <?= $durasi ?> Hari
                            </span>
                            <span class="px-2.5 py-1 rounded-full border text-xs font-bold <?= $badgeCls ?>">
                                <?= e($item['status_approval']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-4">
                            <div class="text-[11px] font-semibold text-slate-500 mb-1">Lampiran Surat</div>
                            <?php if (!$lampUrl): ?>
                                <div class="h-36 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center text-xs text-slate-400">
                                    Tidak ada lampiran
                                </div>
                            <?php elseif ($isPdf): ?>
                                <a href="<?= e($lampUrl) ?>" target="_blank"
                                   class="h-36 flex flex-col items-center justify-center rounded-xl border border-teal-200 bg-teal-50 text-teal-800 text-xs font-bold hover:bg-teal-100 transition p-3 text-center">
                                    <span>Buka Lampiran (PDF)</span>
                                    <span class="text-[10px] font-normal text-teal-600 mt-1">Klik untuk lihat</span>
                                </a>
                            <?php else: ?>
                                <a href="<?= e($lampUrl) ?>" target="_blank">
                                    <img src="<?= e($lampUrl) ?>" alt="Lampiran Izin/Sakit"
                                         class="w-full h-36 object-cover rounded-xl border border-slate-200 hover:opacity-90 transition">
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="lg:col-span-8 flex flex-col justify-between space-y-4">
                            <div class="space-y-2 text-xs">
                                <div>
                                    <span class="text-slate-500">Periode:</span>
                                    <strong>
                                        <?= e(formatTanggalIndo($item['tanggal_mulai'])) ?>
                                        <?php if ($item['tanggal_selesai'] !== $item['tanggal_mulai']): ?>
                                            s/d <?= e(formatTanggalIndo($item['tanggal_selesai'])) ?>
                                        <?php endif; ?>
                                    </strong>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 leading-relaxed">
                                    <strong>Alasan / Keterangan:</strong><br><?= nl2br(e($item['alasan'])) ?>
                                </div>
                            </div>

                            <?php if ($item['status_approval'] === 'MENUNGGU'): ?>
                                <?php if ((int)$item['pegawai_id'] === (int)$currentUser['id']): ?>
                                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                        <strong>Tidak Dapat Verifikasi Sendiri:</strong> Pengajuan milik Anda sendiri wajib diverifikasi oleh Admin atau Kepala Desa lainnya.
                                    </div>
                                <?php else: ?>
                                    <form action="<?= e(url('proses/izin_cuti_verifikasi.php')) ?>" method="POST" class="space-y-3 pt-2 border-t border-slate-200">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikasi</label>
                                            <input type="text" name="catatan_approval" required
                                                   placeholder="Contoh: Izin disetujui / Surat dokter terverifikasi"
                                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-teal-500 outline-none">
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <button type="submit" name="aksi" value="APPROVE"
                                                    onclick="return confirm('Setujui pengajuan ini? Hari kerja pada rentang tanggal akan otomatis tercatat di rekap absensi.');"
                                                    class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition">
                                                &#10003; APPROVE (Setujui)
                                            </button>
                                            <button type="submit" name="aksi" value="TOLAK"
                                                    onclick="return confirm('Tolak pengajuan ini?');"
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
