<?php
// Halaman pengajuan Izin, Sakit, atau Cuti pegawai dengan lampiran opsional & verifikasi Admin/Kepala Desa

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);

$pageTitle  = 'Izin, Sakit & Cuti';
$activeMenu = 'izin_cuti';
$hariIni    = date('Y-m-d');

$stmtRiwayat = $pdo->prepare(
    'SELECT ic.*, app.nama AS approver_nama
     FROM izin_cuti ic
     LEFT JOIN pegawai app ON app.id = ic.approved_by
     WHERE ic.pegawai_id = :pid
     ORDER BY ic.created_at DESC
     LIMIT 10'
);
$stmtRiwayat->execute([':pid' => (int)$currentUser['id']]);
$riwayatIzin = $stmtRiwayat->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Pengajuan Izin / Sakit / Cuti -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 bg-teal-50 border-b border-teal-200 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-teal-950">Formulir Pengajuan Izin / Sakit / Cuti</h3>
                <p class="text-xs text-teal-800 mt-0.5">
                    Agar ketidakhadiran tidak tercatat sebagai Alpa, ajukan izin, sakit, atau cuti untuk diverifikasi Admin / Kepala Desa.
                </p>
            </div>
            <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-teal-200 text-teal-950 text-xs font-bold shrink-0">
                IZIN / CUTI
            </span>
        </div>

        <form action="<?= e(url('proses/izin_cuti_simpan.php')) ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Jenis Pengajuan *</label>
                    <select name="jenis" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-teal-500 outline-none">
                        <option value="IZIN">Izin Keperluan</option>
                        <option value="SAKIT">Sakit</option>
                        <option value="CUTI">Cuti Tahunan / Khusus</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Mulai *</label>
                    <input type="date" name="tanggal_mulai" required value="<?= e($hariIni) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-teal-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Selesai *</label>
                    <input type="date" name="tanggal_selesai" required value="<?= e($hariIni) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-teal-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan / Keterangan Lengkap *</label>
                <textarea name="alasan" rows="3" required
                          placeholder="Jelaskan alasan izin, keluhan sakit, atau keperluan cuti secara jelas..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-teal-500 outline-none"></textarea>
            </div>

            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                <label class="block text-sm font-semibold text-slate-700 mb-1">Lampiran Surat Dokter / Surat Izin (Opsional)</label>
                <input type="file" name="lampiran" accept="image/jpeg,image/png,image/webp,application/pdf"
                       class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-teal-700 file:text-white file:font-semibold">
                <p class="text-[11px] text-slate-500 mt-1">Format JPG, PNG, WEBP, atau PDF (Maks 3 MB). Disarankan melampirkan surat dokter untuk pengajuan Sakit.</p>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold shadow transition">
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Pengajuan Saya -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-800">Riwayat Izin &amp; Cuti Saya</h3>
            <p class="text-xs text-slate-500">10 pengajuan terakhir Anda.</p>
        </div>

        <div class="divide-y divide-slate-200 max-h-[560px] overflow-y-auto">
            <?php if (empty($riwayatIzin)): ?>
                <div class="p-6 text-center text-xs text-slate-500">Belum ada pengajuan izin, sakit, atau cuti.</div>
            <?php else: ?>
                <?php foreach ($riwayatIzin as $ic): ?>
                    <?php
                    $badge = [
                        'MENUNGGU'  => 'bg-sky-100 text-sky-800',
                        'DISETUJUI' => 'bg-emerald-100 text-emerald-800',
                        'DITOLAK'   => 'bg-rose-100 text-rose-800',
                    ][$ic['status_approval']] ?? 'bg-slate-100 text-slate-700';
                    $mInfo = infoMetodeAbsensi($ic['jenis']);
                    ?>
                    <div class="p-4 text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-full border font-bold text-[10px] <?= $mInfo['badgeClass'] ?>">
                                <?= e($ic['jenis']) ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $badge ?>">
                                <?= e($ic['status_approval']) ?>
                            </span>
                        </div>
                        <div class="font-bold text-slate-800">
                            <?= e(formatTanggalIndo($ic['tanggal_mulai'])) ?>
                            <?php if ($ic['tanggal_selesai'] !== $ic['tanggal_mulai']): ?>
                                &ndash; <?= e(formatTanggalIndo($ic['tanggal_selesai'])) ?>
                            <?php endif; ?>
                        </div>
                        <p class="text-slate-600 leading-relaxed"><?= e($ic['alasan']) ?></p>
                        <?php if (!empty($ic['lampiran'])): ?>
                            <div>
                                <a href="<?= e(urlUploadTerproteksi('izin_cuti', $ic['lampiran'])) ?>" target="_blank"
                                   class="text-teal-700 font-semibold hover:underline">
                                    Lihat Lampiran &rarr;
                                </a>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($ic['catatan_approval'])): ?>
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 text-[11px]">
                                <strong>Catatan (<?= e($ic['approver_nama'] ?? 'Admin') ?>):</strong>
                                <?= e($ic['catatan_approval']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
