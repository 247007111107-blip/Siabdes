<?php
// Halaman verifikasi (Approve / Tolak) pengajuan Perjalanan Dinas Luar oleh Admin atau Kepala Desa

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
ensureDinasLuarSchema($pdo);

$pageTitle  = 'Verifikasi Dinas Luar';
$activeMenu = 'dinas_approve';

$filterStatus  = trim($_GET['status'] ?? 'MENUNGGU');
$allowedStatus = ['MENUNGGU', 'DISETUJUI', 'DITOLAK', 'SEMUA'];
if (!in_array($filterStatus, $allowedStatus, true)) {
    $filterStatus = 'MENUNGGU';
}

$sql = 'SELECT dl.*, p.nama AS pegawai_nama, p.jabatan, p.nik, app.nama AS approver_nama
        FROM dinas_luar dl
        JOIN pegawai p ON p.id = dl.pegawai_id
        LEFT JOIN pegawai app ON app.id = dl.approved_by';
$params = [];
if ($filterStatus !== 'SEMUA') {
    $sql .= ' WHERE dl.status_approval = :status';
    $params[':status'] = $filterStatus;
}
$sql .= ' ORDER BY FIELD(dl.status_approval, "MENUNGGU", "DISETUJUI", "DITOLAK"), dl.created_at DESC';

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
                <?php $active = $filterStatus === $key ? 'bg-indigo-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'; ?>
                <a href="<?= e(url('pages/dinas_luar_approve.php?status=' . $key)) ?>" class="px-3.5 py-2 rounded-xl transition <?= $active ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="text-xs text-slate-500">
            Menampilkan <strong><?= count($pengajuanList) ?></strong> pengajuan dinas luar.
        </div>
    </div>

    <?php if (empty($pengajuanList)): ?>
        <div class="bg-white rounded-2xl p-10 text-center border border-slate-200 text-slate-500 text-sm">
            Tidak ada pengajuan dinas luar pada kategori <strong><?= e($filterStatus) ?></strong>.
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

                $sptUrl      = urlUploadTerproteksi('spt', $item['foto_spt']) ?: url('assets/uploads/spt/' . $item['foto_spt']);
                $isSptPdf    = strtolower(pathinfo((string)$item['foto_spt'], PATHINFO_EXTENSION)) === 'pdf';
                $kegiatanUrl = urlUploadTerproteksi('dinas_luar', $item['foto_kegiatan']) ?: url('assets/uploads/dinas_luar/' . $item['foto_kegiatan']);
                $mapsUrl     = 'https://www.google.com/maps?q=' . urlencode($item['latitude'] . ',' . $item['longitude']);
                $durasi      = (int)(new DateTime($item['tanggal_mulai']))->diff(new DateTime($item['tanggal_selesai']))->days + 1;
                $jarakKm     = $item['jarak_kantor_meter'] >= 1000
                    ? number_format($item['jarak_kantor_meter'] / 1000, 2) . ' km'
                    : (int)$item['jarak_kantor_meter'] . ' m';
                ?>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-slate-800"><?= e($item['pegawai_nama']) ?></span>
                            <span class="text-xs text-slate-500 ml-1">(<?= e($item['jabatan']) ?> &bull; NIPD: <?= e($item['nik']) ?>)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-900 text-xs font-bold">
                                <?= $durasi ?> Hari &bull; <?= e($item['kota_lokasi']) ?>
                            </span>
                            <span class="px-2.5 py-1 rounded-full border text-xs font-bold <?= $badgeCls ?>">
                                <?= e($item['status_approval']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <!-- Lampiran SPT & Foto Kegiatan -->
                        <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                            <div>
                                <div class="text-[11px] font-semibold text-slate-500 mb-1">Surat Tugas (SPT)</div>
                                <?php if ($isSptPdf): ?>
                                    <a href="<?= e($sptUrl) ?>" target="_blank"
                                       class="h-36 flex flex-col items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-800 text-xs font-bold hover:bg-indigo-100 transition p-3 text-center">
                                        <span>Buka Dokumen SPT (PDF)</span>
                                        <span class="text-[10px] font-normal text-indigo-600 mt-1">Klik untuk lihat</span>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= e($sptUrl) ?>" target="_blank" title="Klik untuk perbesar">
                                        <img src="<?= e($sptUrl) ?>" alt="Surat Tugas"
                                             class="w-full h-36 object-cover rounded-xl border border-slate-200 hover:opacity-90 transition">
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="text-[11px] font-semibold text-slate-500 mb-1">Foto Kegiatan Lokasi</div>
                                <a href="<?= e($kegiatanUrl) ?>" target="_blank" title="Klik untuk perbesar">
                                    <img src="<?= e($kegiatanUrl) ?>" alt="Foto Kegiatan"
                                         class="w-full h-36 object-cover rounded-xl border border-slate-200 hover:opacity-90 transition">
                                </a>
                            </div>
                        </div>

                        <!-- Detail Pengajuan & Aksi Verifikasi -->
                        <div class="lg:col-span-7 flex flex-col justify-between space-y-4">
                            <div class="space-y-2 text-xs">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <span class="text-slate-500">Periode Dinas:</span>
                                        <strong>
                                            <?= e(formatTanggalIndo($item['tanggal_mulai'])) ?>
                                            <?php if ($item['tanggal_selesai'] !== $item['tanggal_mulai']): ?>
                                                s/d <?= e(formatTanggalIndo($item['tanggal_selesai'])) ?>
                                            <?php endif; ?>
                                        </strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-500">Lokasi GPS:</span>
                                        <strong class="text-indigo-700"><?= e($jarakKm) ?> dari kantor</strong>
                                        <a href="<?= e($mapsUrl) ?>" target="_blank" class="text-sky-600 hover:underline ml-1">(Lihat Peta)</a>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 items-center">
                                    <span class="text-slate-500">Tujuan:</span>
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-900 font-semibold border border-indigo-200">
                                        <?= e($item['tujuan_instansi']) ?>
                                    </span>
                                    <?php if (!empty($item['nomor_spt'])): ?>
                                        <span class="text-slate-500">No. SPT: <strong class="font-mono text-slate-700"><?= e($item['nomor_spt']) ?></strong></span>
                                    <?php endif; ?>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 leading-relaxed">
                                    <strong>Keperluan Perjalanan Dinas:</strong><br><?= nl2br(e($item['keperluan'])) ?>
                                </div>
                            </div>

                            <?php if ($item['status_approval'] === 'MENUNGGU'): ?>
                                <?php if ((int)$item['pegawai_id'] === (int)$currentUser['id']): ?>
                                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                        <strong>Tidak Dapat Verifikasi Sendiri:</strong> Ini adalah pengajuan Dinas Luar milik Anda sendiri. Demi transparansi, persetujuan wajib dilakukan oleh Admin atau Kepala Desa lainnya.
                                    </div>
                                <?php else: ?>
                                    <form action="<?= e(url('proses/dinas_luar_verifikasi.php')) ?>" method="POST" class="space-y-3 pt-2 border-t border-slate-200">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikasi (Admin / Kepala Desa)</label>
                                            <input type="text" name="catatan_approval" required
                                                   placeholder="Contoh: SPT dan foto kegiatan di lokasi valid, disetujui"
                                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-indigo-500 outline-none">
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <button type="submit" name="aksi" value="APPROVE"
                                                    onclick="return confirm('Setujui perjalanan dinas ini? Semua tanggal dalam rentang dinas akan otomatis tercatat di rekap absensi dengan metode DINAS LUAR.');"
                                                    class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition">
                                                &#10003; APPROVE (Setujui)
                                            </button>
                                            <button type="submit" name="aksi" value="TOLAK"
                                                    onclick="return confirm('Tolak pengajuan dinas luar ini?');"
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
