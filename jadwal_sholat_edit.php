<?php
// File ini untuk bagian EDIT FALLBACK MANUAL khusus Admin (dipanggil oleh jadwal_sholat.php)
// Digunakan untuk mengisi jadwal sholat default per hari (Senin-Minggu) dan per tanggal spesifik sebagai cadangan saat API offline.

if (!isset($isAdmin) || !$isAdmin || !isset($manualData)) {
    header('Location: jadwal_sholat.php');
    exit;
}

$timingsHariIni = $jadwalData['timings'] ?? jsDefaultTimingsBase();
$tglEditKhusus  = $tanggalDipilih;
$nilaiTglKhusus = $manualData['per_tanggal'][$tglEditKhusus] ?? $timingsHariIni;
?>

<div class="space-y-6">
    <!-- Form 1: Edit Jadwal Fallback Default Per Hari (Senin - Minggu) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-800">Edit Jadwal Sholat Fallback Default Per Hari (Senin &ndash; Minggu)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Jadwal ini otomatis ditampilkan bila API Aladhan error atau server kantor tidak memiliki koneksi internet.
                    <?php if (!empty($manualData['updated_at'])): ?>
                        <span class="block text-[11px] text-emerald-700 mt-1">
                            Terakhir diperbarui: <strong><?= e($manualData['updated_at']) ?></strong>
                            <?= !empty($manualData['updated_by']) ? ' oleh ' . e($manualData['updated_by']) : '' ?>
                        </span>
                    <?php endif; ?>
                </p>
            </div>
            <button type="button" onclick="salinJadwalApiKeSemuaHari()"
                    class="px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-xs font-semibold shrink-0 transition">
                Salin dari Jadwal API Hari Ini
            </button>
        </div>

        <form method="POST" action="<?= e(url('jadwal_sholat.php?tab=edit')) ?>" class="p-5">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="aksi" value="simpan_harian">

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-3 py-3">Hari</th>
                            <?php foreach ($daftarWaktu as $wMeta): ?>
                                <th class="px-2 py-3 text-center"><?= e($wMeta['label']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach ($daftarHari as $hari): ?>
                            <?php $row = $manualData['default_harian'][$hari] ?? jsDefaultTimingsBase(); ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5 font-bold text-slate-800 whitespace-nowrap"><?= e($hari) ?></td>
                                <?php foreach ($daftarWaktu as $wKey => $wMeta): ?>
                                    <td class="px-1.5 py-2 text-center">
                                        <input type="time"
                                               name="harian[<?= e($hari) ?>][<?= e($wKey) ?>]"
                                               value="<?= e($row[$wKey] ?? '00:00') ?>"
                                               required
                                               data-api-key="<?= e($wKey) ?>"
                                               class="js-input-harian w-full min-w-[92px] px-2 py-1.5 rounded-lg border border-slate-300 font-mono text-xs text-center focus:ring-2 focus:ring-emerald-500 outline-none">
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                    Simpan Jadwal Fallback Per Hari
                </button>
            </div>
        </form>
    </div>

    <!-- Form 2: Edit Jadwal Fallback Khusus Per Tanggal Spesifik -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200">
                <h3 class="text-base font-bold text-slate-800">Tambah / Edit Fallback Khusus Tanggal Tertentu</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Opsional: gunakan jika Admin ingin menetapkan jadwal fallback khusus untuk tanggal tertentu (misal bulan Ramadhan).
                </p>
            </div>

            <form method="POST" action="<?= e(url('jadwal_sholat.php?tab=edit')) ?>" class="p-5 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="aksi" value="simpan_tanggal">

                <div>
                    <label for="tanggal_manual" class="block text-xs font-semibold text-slate-700 mb-1">Pilih Tanggal *</label>
                    <input type="date" id="tanggal_manual" name="tanggal_manual" required value="<?= e($tglEditKhusus) ?>"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <?php foreach ($daftarWaktu as $wKey => $wMeta): ?>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1"><?= e($wMeta['label']) ?> *</label>
                            <input type="time" name="waktu[<?= e($wKey) ?>]" required
                                   value="<?= e($nilaiTglKhusus[$wKey] ?? '00:00') ?>"
                                   class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-mono text-xs focus:ring-2 focus:ring-emerald-500 outline-none">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm transition">
                        Simpan Jadwal Tanggal Ini
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar Jadwal Khusus Per Tanggal yang Tersimpan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200">
                <h3 class="text-base font-bold text-slate-800">Daftar Fallback Khusus Tanggal Tersimpan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Diprioritaskan saat offline sebelum memakai jadwal default hari (Senin&ndash;Minggu).</p>
            </div>
            <div class="divide-y divide-slate-200 max-h-96 overflow-y-auto">
                <?php if (empty($manualData['per_tanggal'])): ?>
                    <div class="p-6 text-center text-xs text-slate-500">
                        Belum ada jadwal fallback khusus per tanggal. Saat offline, sistem akan menggunakan jadwal default Senin &ndash; Minggu di atas.
                    </div>
                <?php else: ?>
                    <?php foreach ($manualData['per_tanggal'] as $tglKey => $tglRow): ?>
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-slate-800"><?= e(jsFormatHariTanggalIndo($tglKey)) ?></div>
                                <div class="font-mono text-[11px] text-slate-600 mt-1">
                                    Imsak <?= e($tglRow['imsak'] ?? '-') ?> &bull;
                                    Subuh <?= e($tglRow['subuh'] ?? '-') ?> &bull;
                                    Dzuhur <?= e($tglRow['dzuhur'] ?? '-') ?> &bull;
                                    Ashar <?= e($tglRow['ashar'] ?? '-') ?> &bull;
                                    Maghrib <?= e($tglRow['maghrib'] ?? '-') ?> &bull;
                                    Isya <?= e($tglRow['isya'] ?? '-') ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="<?= e(url('jadwal_sholat.php?tab=edit&tanggal=' . urlencode($tglKey))) ?>"
                                   class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                                    Edit
                                </a>
                                <form method="POST" action="<?= e(url('jadwal_sholat.php?tab=edit')) ?>"
                                      onsubmit="return confirm('Hapus jadwal fallback tanggal <?= e($tglKey) ?>?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="aksi" value="hapus_tanggal">
                                    <input type="hidden" name="tanggal_hapus" value="<?= e($tglKey) ?>">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function salinJadwalApiKeSemuaHari() {
    var apiTimings = <?= json_encode($timingsHariIni, JSON_UNESCAPED_UNICODE) ?>;
    var inputs = document.querySelectorAll('.js-input-harian');
    inputs.forEach(function (inp) {
        var key = inp.getAttribute('data-api-key');
        if (key && apiTimings[key]) {
            inp.value = apiTimings[key];
        }
    });
}
</script>
