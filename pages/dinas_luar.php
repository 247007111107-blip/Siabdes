<?php
// Halaman pengajuan Absensi Dinas Luar / Perjalanan Dinas Luar Kota (bebas radius kantor, wajib GPS lokasi tugas, SPT, & foto kegiatan)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureDinasLuarSchema($pdo);

$pageTitle  = 'Dinas Luar / Tugas Luar Kota';
$activeMenu = 'dinas_luar';

$jadwal  = getJadwalKerja($pdo);
$hariIni = date('Y-m-d');

$stmtRiwayat = $pdo->prepare(
    'SELECT dl.*, app.nama AS approver_nama
     FROM dinas_luar dl
     LEFT JOIN pegawai app ON app.id = dl.approved_by
     WHERE dl.pegawai_id = :pid
     ORDER BY dl.created_at DESC
     LIMIT 10'
);
$stmtRiwayat->execute([':pid' => $currentUser['id']]);
$riwayatDinas = $stmtRiwayat->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<?php include __DIR__ . '/../components/jam.php'; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Pengajuan Dinas Luar -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 bg-indigo-50 border-b border-indigo-200 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-indigo-950">Formulir Absensi Perjalanan Dinas (Luar Kota)</h3>
                <p class="text-xs text-indigo-800 mt-0.5">
                    Khusus perangkat desa yang bertugas di luar kantor/luar kota. <strong>Bebas batas radius kantor</strong>, tetap merekam GPS lokasi tugas dan wajib verifikasi Admin / Kepala Desa.
                </p>
            </div>
            <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-indigo-200 text-indigo-950 text-xs font-bold shrink-0">
                DINAS LUAR
            </span>
        </div>

        <form action="<?= e(url('proses/dinas_luar_simpan.php')) ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" id="latitude" name="latitude" value="">
            <input type="hidden" id="longitude" name="longitude" value="">

            <!-- Status GPS Realtime (Bebas Radius Kantor) -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-sm font-semibold text-slate-700">Koordinat GPS Lokasi Tugas (Wajib Aktif) *</label>
                    <button type="button"
                            onclick="initDinasLuarGPS(<?= (float)$jadwal['latitude_kantor'] ?>, <?= (float)$jadwal['longitude_kantor'] ?>, <?= (int)$jadwal['radius_meter'] ?>)"
                            class="text-xs font-semibold text-indigo-700 hover:underline">
                        Muat Ulang GPS
                    </button>
                </div>
                <div id="gps-status" class="p-4 rounded-xl border bg-sky-50 border-sky-200 text-sky-800 text-sm">
                    Menyiapkan deteksi koordinat GPS lokasi tugas...
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Mulai Dinas *</label>
                    <input type="date" name="tanggal_mulai" required value="<?= e($hariIni) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Selesai Dinas *</label>
                    <input type="date" name="tanggal_selesai" required value="<?= e($hariIni) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tujuan / Instansi / Lokasi Kegiatan *</label>
                    <input type="text" name="tujuan_instansi" required maxlength="150"
                           placeholder="Contoh: DPMD Kab. Tasikmalaya / Kantor Kec. Jatiwaras"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Kota / Wilayah *</label>
                    <input type="text" name="kota_lokasi" required maxlength="100"
                           placeholder="Contoh: Kab. Tasikmalaya / Bandung"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nomor Surat Tugas (SPT)</label>
                    <input type="text" name="nomor_spt" maxlength="100"
                           placeholder="Contoh: 094/12/DS-NGL/2026"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Keperluan / Uraian Perjalanan Dinas *</label>
                    <textarea name="keperluan" rows="2" required
                              placeholder="Jelaskan agenda rapat, bimtek, koordinasi, atau tugas luar kota..."
                              class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none"></textarea>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Upload Surat Perintah Tugas (SPT) *</label>
                    <input type="file" id="foto_spt" name="foto_spt" required accept="image/jpeg,image/png,image/webp,application/pdf"
                           class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-700 file:text-white file:font-semibold">
                    <p class="text-[11px] text-slate-500 mt-1">Format JPG, PNG, WEBP, atau PDF (Maks. 50 MB).</p>
                    <img id="preview_spt" alt="Preview SPT" class="hidden mt-3 w-full h-40 object-cover rounded-lg border border-slate-300">
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Upload Foto Selfie / Kegiatan di Lokasi *</label>
                    <input type="file" id="foto_kegiatan" name="foto_kegiatan" required accept="image/jpeg,image/png,image/webp" capture="user"
                           class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:text-white file:font-semibold">
                    <p class="text-[11px] text-slate-500 mt-1">Foto selfie/dokumentasi kegiatan di lokasi tugas luar kota (Maks. 50 MB).</p>
                    <img id="preview_kegiatan" alt="Preview Kegiatan" class="hidden mt-3 w-full h-40 object-cover rounded-lg border border-slate-300">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                <span class="text-xs text-slate-500">Jarak dari kantor: <strong id="gps-jarak-text">-</strong></span>
                <button type="submit" id="btn-submit-dinas" disabled
                        class="px-6 py-2.5 rounded-xl bg-indigo-700 hover:bg-indigo-800 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-bold shadow transition">
                    Kirim Pengajuan Dinas Luar
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Pengajuan Dinas Luar Saya -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-800">Riwayat Dinas Luar Saya</h3>
            <p class="text-xs text-slate-500">10 pengajuan perjalanan dinas terakhir Anda.</p>
        </div>

        <div class="divide-y divide-slate-200 max-h-[640px] overflow-y-auto">
            <?php if (empty($riwayatDinas)): ?>
                <div class="p-6 text-center text-xs text-slate-500">Belum pernah mengajukan absensi dinas luar.</div>
            <?php else: ?>
                <?php foreach ($riwayatDinas as $dl): ?>
                    <?php
                    $badge = [
                        'MENUNGGU'  => 'bg-sky-100 text-sky-800',
                        'DISETUJUI' => 'bg-emerald-100 text-emerald-800',
                        'DITOLAK'   => 'bg-rose-100 text-rose-800',
                    ][$dl['status_approval']] ?? 'bg-slate-100 text-slate-700';
                    $mapsUrl = 'https://www.google.com/maps?q=' . urlencode($dl['latitude'] . ',' . $dl['longitude']);
                    ?>
                    <div class="p-4 text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-800">
                                <?= e(formatTanggalIndo($dl['tanggal_mulai'])) ?>
                                <?php if ($dl['tanggal_selesai'] !== $dl['tanggal_mulai']): ?>
                                    &ndash; <?= e(formatTanggalIndo($dl['tanggal_selesai'])) ?>
                                <?php endif; ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] shrink-0 <?= $badge ?>">
                                <?= e($dl['status_approval']) ?>
                            </span>
                        </div>
                        <div class="font-semibold text-indigo-800">
                            <?= e($dl['tujuan_instansi']) ?> <span class="font-normal text-slate-500">(<?= e($dl['kota_lokasi']) ?>)</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed"><?= e($dl['keperluan']) ?></p>
                        <div class="text-[11px] text-slate-400">
                            Jarak dari kantor: <?= number_format((int)$dl['jarak_kantor_meter']) ?> m
                            <a href="<?= e($mapsUrl) ?>" target="_blank" class="text-sky-600 hover:underline ml-1">(Peta)</a>
                        </div>
                        <?php if (!empty($dl['catatan_approval'])): ?>
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 text-[11px]">
                                <strong>Catatan Verifikator (<?= e($dl['approver_nama'] ?? 'Admin') ?>):</strong>
                                <?= e($dl['catatan_approval']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/gps_camera.js')) ?>"></script>
<script>
    initDinasLuarGPS(<?= (float)$jadwal['latitude_kantor'] ?>, <?= (float)$jadwal['longitude_kantor'] ?>, <?= (int)$jadwal['radius_meter'] ?>);
    bindImagePreview('foto_kegiatan', 'preview_kegiatan');
    document.getElementById('foto_spt').addEventListener('change', function () {
        const preview = document.getElementById('preview_spt');
        const file = this.files && this.files[0];
        if (!file || file.type === 'application/pdf') {
            preview.classList.add('hidden');
            preview.src = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });
</script>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
