<?php
// File ini untuk form pengajuan Absen Manual Darurat via Web (wajib Selfie, Foto Bukti, dan validasi GPS Radius Kantor Desa)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);
$pageTitle   = 'Absen Manual & Datang Terlambat';
$activeMenu  = 'absen_manual';

$jadwal         = getJadwalKerja($pdo);
$hariIni        = date('Y-m-d');
$isHariKerjaNow = isHariKerja($hariIni, $jadwal);

// Cek status masuk/pulang hari ini agar pilihan form mengikuti alur logis
$stmtTodayAbs = $pdo->prepare('SELECT jam_masuk, jam_pulang FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
$stmtTodayAbs->execute([':pid' => $currentUser['id'], ':tgl' => $hariIni]);
$todayAbs = $stmtTodayAbs->fetch();

$stmtTodayPend = $pdo->prepare(
    "SELECT jenis FROM absensi_manual
     WHERE pegawai_id = :pid AND tanggal = :tgl AND status_approval IN ('MENUNGGU', 'DISETUJUI')"
);
$stmtTodayPend->execute([':pid' => $currentUser['id'], ':tgl' => $hariIni]);
$todayManualJenis = array_column($stmtTodayPend->fetchAll(), 'jenis');

$sudahAtauPendingMasuk  = ($todayAbs && !empty($todayAbs['jam_masuk'])) || in_array('MASUK', $todayManualJenis, true);
$sudahAtauPendingPulang = ($todayAbs && !empty($todayAbs['jam_pulang'])) || in_array('PULANG', $todayManualJenis, true);

// Ambil riwayat pengajuan manual pegawai ini (10 terbaru)
$stmtRiwayat = $pdo->prepare(
    'SELECT am.*, app.nama AS approver_nama
     FROM absensi_manual am
     LEFT JOIN pegawai app ON app.id = am.approved_by
     WHERE am.pegawai_id = :pid
     ORDER BY am.created_at DESC
     LIMIT 10'
);
$stmtRiwayat->execute([':pid' => $currentUser['id']]);
$riwayatManual = $stmtRiwayat->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Pengajuan Absen Manual -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 bg-amber-50 border-b border-amber-200">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-amber-950">Formulir Absen Manual Darurat</h3>
                    <p class="text-xs text-amber-800 mt-0.5">
                        Khusus pegawai yang tidak dapat scan fingerprint (tangan luka, cacat, sidik jari tidak terbaca, atau mesin error). Status awal <strong>MENUNGGU</strong> verifikasi Admin / Kepala Desa.
                    </p>
                </div>
                <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-amber-200 text-amber-950 text-xs font-bold">
                    <?= e(date('H:i')) ?> WIB
                </span>
            </div>
        </div>

        <form action="<?= e(url('proses/absen_manual_simpan.php')) ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" id="latitude" name="latitude" value="">
            <input type="hidden" id="longitude" name="longitude" value="">

            <?php if (!$isHariKerjaNow): ?>
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs">
                    <strong>Hari Libur / Di Luar Hari Kerja:</strong> Hari ini bukan hari kerja aktif Kantor Desa Neglasari (<?= e(formatHariKerja($jadwal['hari_kerja'])) ?>). Pengajuan absen manual hanya dibuka pada hari kerja aktif.
                </div>
            <?php else: ?>
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed">
                    <strong>Datang lebih dari pukul <?= e(substr($jadwal['jam_masuk'], 0, 5)) ?> WIB (misalnya pukul 10:00 WIB)?</strong> Pilih <strong>MASUK</strong> lalu pilih alasan <strong>Datang Terlambat / Menyusul</strong> dan tuliskan keterangannya. Anda tetap bisa mencatat jam masuk aktual agar saat pulang tetap bisa melakukan Absen <strong>PULANG</strong> (Foto Bukti Kendala bersifat <em>opsional</em> untuk datang terlambat).
                </div>
            <?php endif; ?>

            <!-- Status GPS Realtime -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-sm font-semibold text-slate-700">Verifikasi Lokasi GPS (Otomatis) *</label>
                    <button type="button"
                            onclick="initAbsenGPS(<?= (float)$jadwal['latitude_kantor'] ?>, <?= (float)$jadwal['longitude_kantor'] ?>, <?= (int)$jadwal['radius_meter'] ?>)"
                            class="text-xs font-semibold text-emerald-700 hover:underline">
                        Muat Ulang GPS
                    </button>
                </div>
                <div id="gps-status" class="p-4 rounded-xl border bg-sky-50 border-sky-200 text-sky-800 text-sm">
                    Menyiapkan deteksi lokasi GPS...
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Jenis Absensi *</label>
                    <select name="jenis" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 outline-none">
                        <option value="MASUK" <?= !$sudahAtauPendingMasuk ? 'selected' : '' ?> <?= $sudahAtauPendingMasuk ? 'disabled' : '' ?>>
                            MASUK (Datang Kantor — Pagi / Siang)<?= $sudahAtauPendingMasuk ? ' — Sudah tercatat/diajukan' : '' ?>
                        </option>
                        <option value="PULANG" <?= ($sudahAtauPendingMasuk && !$sudahAtauPendingPulang) ? 'selected' : '' ?> <?= (!$sudahAtauPendingMasuk || $sudahAtauPendingPulang) ? 'disabled' : '' ?>>
                            PULANG (Kepulangan Kantor)<?= !$sudahAtauPendingMasuk ? ' — Wajib absen MASUK dulu' : ($sudahAtauPendingPulang ? ' — Sudah tercatat/diajukan' : '') ?>
                        </option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Jam Kehadiran Aktual (WIB) *</label>
                    <input type="time" name="waktu_aktual" required value="<?= e(date('H:i')) ?>" max="<?= e(date('H:i')) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:ring-2 focus:ring-amber-500 outline-none">
                    <p class="text-[11px] text-slate-500 mt-1">Misal datang jam 10:00, biarkan atau isi 10:00.</p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan Kendala / Kehadiran *</label>
                    <select id="alasan_manual" name="alasan" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 outline-none">
                        <option value="">-- Pilih Alasan --</option>
                        <option value="Datang Terlambat / Menyusul">Datang Terlambat / Menyusul (&gt; <?= e(substr($jadwal['jam_masuk'], 0, 5)) ?> WIB)</option>
                        <option value="Tangan Luka">Tangan Luka</option>
                        <option value="Sidik Jari Tidak Terbaca">Sidik Jari Tidak Terbaca</option>
                        <option value="Disabilitas / Tidak Bisa Menggunakan Tangan">Disabilitas / Tidak Bisa Menggunakan Tangan</option>
                        <option value="Mesin Error">Mesin Error</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Keterangan Detail *</label>
                <textarea name="keterangan" rows="3" required
                          placeholder="Contoh: Datang pukul 10:00 WIB karena ada urusan keluarga / antar anak ke puskesmas, sekarang sudah berada di ruang pelayanan kantor desa..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 outline-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Upload Foto Selfie di Kantor *</label>
                    <input type="file" id="foto_selfie" name="foto_selfie" required accept="image/jpeg,image/png,image/webp" capture="user"
                           class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:text-white file:font-semibold">
                    <p class="text-[11px] text-slate-500 mt-1">Wajib memperlihatkan wajah di area Kantor Desa (Maks. 50 MB, dikompres otomatis).</p>
                    <img id="preview_selfie" alt="Preview Selfie" class="hidden mt-3 w-full h-40 object-cover rounded-lg border border-slate-300">
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                    <label id="label_foto_bukti" class="block text-sm font-semibold text-slate-700 mb-1">Upload Foto Bukti Kendala *</label>
                    <input type="file" id="foto_bukti" name="foto_bukti" required accept="image/jpeg,image/png,image/webp" capture="environment"
                           class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-amber-600 file:text-white file:font-semibold">
                    <p id="hint_foto_bukti" class="text-[11px] text-slate-500 mt-1">Foto kondisi tangan luka / tampilan error mesin (Opsional jika alasan Datang Terlambat / Menyusul).</p>
                    <img id="preview_bukti" alt="Preview Bukti" class="hidden mt-3 w-full h-40 object-cover rounded-lg border border-slate-300">
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <span class="text-xs text-slate-500">Jarak terdeteksi: <strong id="gps-jarak-text">-</strong></span>
                <button type="submit" id="btn-submit-manual" disabled
                        class="px-6 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-bold shadow transition">
                    Kirim Pengajuan Absen Manual
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Pengajuan Manual Saya -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-800">Status Pengajuan Saya</h3>
            <p class="text-xs text-slate-500">10 pengajuan absensi manual terakhir Anda.</p>
        </div>

        <div class="divide-y divide-slate-200 max-h-[620px] overflow-y-auto">
            <?php if (empty($riwayatManual)): ?>
                <div class="p-6 text-center text-xs text-slate-500">Belum pernah mengajukan absen manual.</div>
            <?php else: ?>
                <?php foreach ($riwayatManual as $rm): ?>
                    <?php
                    $badge = [
                        'MENUNGGU'  => 'bg-sky-100 text-sky-800',
                        'DISETUJUI' => 'bg-emerald-100 text-emerald-800',
                        'DITOLAK'   => 'bg-rose-100 text-rose-800',
                    ][$rm['status_approval']] ?? 'bg-slate-100 text-slate-700';
                    ?>
                    <div class="p-4 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">
                                <?= e(formatTanggalIndo($rm['tanggal'])) ?> &bull; <?= e($rm['jenis']) ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $badge ?>">
                                <?= e($rm['status_approval']) ?>
                            </span>
                        </div>
                        <div class="text-slate-600">
                            Pukul <strong><?= e(substr($rm['waktu_pengajuan'], 0, 5)) ?> WIB</strong> &bull; Jarak <?= (int)$rm['jarak_meter'] ?> m
                        </div>
                        <div class="text-amber-800 font-medium">Alasan: <?= e($rm['alasan']) ?></div>
                        <?php if (!empty($rm['catatan_approval'])): ?>
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-600">
                                <strong>Catatan Verifikator<?= $rm['approver_nama'] ? ' (' . e($rm['approver_nama']) . ')' : '' ?>:</strong>
                                <?= e($rm['catatan_approval']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/gps_camera.js?v=2')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    initAbsenGPS(<?= (float)$jadwal['latitude_kantor'] ?>, <?= (float)$jadwal['longitude_kantor'] ?>, <?= (int)$jadwal['radius_meter'] ?>);
    bindImagePreview('foto_selfie', 'preview_selfie');
    bindImagePreview('foto_bukti', 'preview_bukti');

    const selAlasan = document.getElementById('alasan_manual');
    const inpBukti = document.getElementById('foto_bukti');
    const lblBukti = document.getElementById('label_foto_bukti');
    const hintBukti = document.getElementById('hint_foto_bukti');
    function syncBuktiRequirement() {
        if (!selAlasan || !inpBukti) return;
        const isTelat = selAlasan.value === 'Datang Terlambat / Menyusul';
        inpBukti.required = !isTelat;
        if (lblBukti) {
            lblBukti.textContent = isTelat
                ? 'Upload Foto Bukti Pendukung (Opsional)'
                : 'Upload Foto Bukti Kendala *';
        }
        if (hintBukti) {
            hintBukti.textContent = isTelat
                ? 'Opsional: boleh dikosongkan untuk alasan Datang Terlambat / Menyusul (cukup Foto Selfie & keterangan).'
                : 'Foto kondisi tangan luka / tampilan error mesin (Maks. 50 MB).';
        }
    }
    if (selAlasan) {
        selAlasan.addEventListener('change', syncBuktiRequirement);
        syncBuktiRequirement();
    }
});
</script>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
