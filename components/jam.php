<?php
// File ini untuk komponen Jam Digital Real-Time WIB (Asia/Jakarta), tanggal lengkap Bahasa Indonesia, dan status Jam Kerja dari jadwal.php
// Dapat di-include di Dashboard, Absen, Laporan, halaman Login, maupun halaman lainnya tanpa mengubah file lain.

date_default_timezone_set('Asia/Jakarta');

if (!isset($pdo) || !function_exists('getJadwalKerja')) {
    $jamRootDir = dirname(__DIR__);
    if (file_exists($jamRootDir . '/config/koneksi.php')) {
        require_once $jamRootDir . '/config/koneksi.php';
    }
    if (file_exists($jamRootDir . '/config/function.php')) {
        require_once $jamRootDir . '/config/function.php';
    }
}

// Ambil jadwal kerja aktif dari database (hasil pengaturan di pages/jadwal.php)
$jamJadwalKerja = [
    'jam_masuk'  => '08:00:00',
    'jam_pulang' => '16:00:00',
    'hari_kerja' => 'Senin,Selasa,Rabu,Kamis,Jumat',
];
if (isset($pdo) && function_exists('getJadwalKerja')) {
    try {
        $jamJadwalKerja = getJadwalKerja($pdo);
    } catch (Throwable $e) {
        // Tetap gunakan fallback default jika koneksi sedang bermasalah
    }
}

$jamServerNowTs   = time();
$jamServerNowMs   = (int)round(microtime(true) * 1000);
$jamHariMap       = [
    0 => 'Minggu',
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
];
$jamBulanMap      = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

$jamHariIniIndo   = $jamHariMap[(int)date('w', $jamServerNowTs)];
$jamTanggalFull   = $jamHariIniIndo . ', ' . (int)date('j', $jamServerNowTs) . ' ' . $jamBulanMap[(int)date('n', $jamServerNowTs)] . ' ' . date('Y', $jamServerNowTs);
$jamWaktuAwal     = date('H:i:s', $jamServerNowTs);

$jamMasukStr      = substr((string)($jamJadwalKerja['jam_masuk'] ?? '08:00:00'), 0, 5);
$jamPulangStr     = substr((string)($jamJadwalKerja['jam_pulang'] ?? '16:00:00'), 0, 5);
$jamHariKerjaList = array_values(array_filter(array_map('trim', explode(',', (string)($jamJadwalKerja['hari_kerja'] ?? 'Senin,Selasa,Rabu,Kamis,Jumat')))));

$jamMenitSekarang = ((int)date('H', $jamServerNowTs) * 60) + (int)date('i', $jamServerNowTs);
$jamMasukParts    = explode(':', $jamMasukStr);
$jamPulangParts   = explode(':', $jamPulangStr);
$jamMasukMenit    = ((int)($jamMasukParts[0] ?? 8) * 60) + (int)($jamMasukParts[1] ?? 0);
$jamPulangMenit   = ((int)($jamPulangParts[0] ?? 16) * 60) + (int)($jamPulangParts[1] ?? 0);

$jamLiburToday    = (isset($pdo) && function_exists('getHariLiburInfo')) ? getHariLiburInfo(date('Y-m-d', $jamServerNowTs), $pdo) : null;
$jamIsHariKerja   = in_array($jamHariIniIndo, $jamHariKerjaList, true) && $jamLiburToday === null;
$jamIsBerlangsung = $jamIsHariKerja && ($jamMenitSekarang >= $jamMasukMenit) && ($jamMenitSekarang <= $jamPulangMenit);

// Mode tampilan opsional sebelum include: 'card' (default) atau 'compact' (cocok untuk Login / header sempit)
$jamVariant = (isset($jamMode) && $jamMode === 'compact') ? 'compact' : 'card';

$jamEsc = static function (?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

$jamConfigAttr = $jamEsc(json_encode([
    'serverMs'    => $jamServerNowMs,
    'jamMasuk'    => $jamMasukStr,
    'jamPulang'   => $jamPulangStr,
    'hariKerja'   => $jamLiburToday ? [] : $jamHariKerjaList,
], JSON_UNESCAPED_UNICODE));
?>

<?php if ($jamVariant === 'compact'): ?>
    <!-- Komponen Jam Live WIB (Mode Ringkas) -->
    <div class="no-print siabdes-jam-widget rounded-xl bg-emerald-950/90 text-white border border-emerald-700/60 px-4 py-3 shadow-sm"
         data-jam-variant="compact"
         data-jam-config="<?= $jamConfigAttr ?>">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="js-jam-clock font-mono text-xl font-extrabold tracking-wider text-white"><?= $jamEsc($jamWaktuAwal) ?></span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">WIB</span>
                </div>
                <div class="js-jam-date text-xs text-emerald-100 mt-0.5"><?= $jamEsc($jamTanggalFull) ?></div>
            </div>
            <div class="text-right">
                <span class="js-jam-status inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold <?= $jamIsBerlangsung ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/40' : 'bg-amber-500/20 text-amber-200 border border-amber-400/40' ?>">
                    <span class="js-jam-dot h-2 w-2 rounded-full <?= $jamIsBerlangsung ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' ?>"></span>
                    <span class="js-jam-status-text"><?= $jamIsBerlangsung ? 'Jam Kerja Berlangsung' : 'Di Luar Jam Kerja' ?></span>
                </span>
                <div class="text-[10px] text-emerald-300/90 mt-1">Jam Kerja: <?= $jamEsc($jamMasukStr) ?> &ndash; <?= $jamEsc($jamPulangStr) ?> WIB</div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Komponen Jam Live WIB (Mode Kartu Standar) -->
    <div class="no-print siabdes-jam-widget mb-5 bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-4"
         data-jam-variant="card"
         data-jam-config="<?= $jamConfigAttr ?>">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <div class="h-12 w-12 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0 text-emerald-700" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="js-jam-clock font-mono text-2xl sm:text-3xl font-extrabold tracking-wider text-slate-900"><?= $jamEsc($jamWaktuAwal) ?></span>
                        <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800">WIB</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-600 mt-0.5">
                        <span class="js-jam-date font-semibold text-slate-700"><?= $jamEsc($jamTanggalFull) ?></span>
                        <span class="text-slate-300">&bull;</span>
                        <span class="text-slate-500">Zona Waktu Server: Asia/Jakarta</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:items-end gap-1">
                <span class="js-jam-status inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold border <?= $jamIsBerlangsung ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                    <span class="js-jam-dot h-2.5 w-2.5 rounded-full <?= $jamIsBerlangsung ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' ?>"></span>
                    <span class="js-jam-status-text"><?= $jamIsBerlangsung ? 'Jam Kerja Berlangsung' : 'Di Luar Jam Kerja' ?></span>
                </span>
                <div class="text-[11px] text-slate-500">
                    Jadwal Operasional: <strong class="text-slate-700"><?= $jamEsc($jamMasukStr) ?> &ndash; <?= $jamEsc($jamPulangStr) ?> WIB</strong>
                    <span class="js-jam-day-note"><?= $jamIsHariKerja ? '' : ' (Hari Libur)' ?></span>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    // Guard agar script tidak didaftarkan ganda bila components/jam.php dipanggil lebih dari sekali
    if (window.__siabdesJamLiveInitialized) {
        return;
    }
    window.__siabdesJamLiveInitialized = true;

    var NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    var NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    var WIB_OFFSET_MS = 7 * 60 * 60 * 1000; // Asia/Jakarta selalu UTC+7 (tanpa DST)

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function toMinutes(hhmm) {
        var parts = String(hhmm || '00:00').split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function initJamWidgets() {
        var widgets = document.querySelectorAll('.siabdes-jam-widget');
        if (!widgets.length) return;

        var items = [];
        widgets.forEach(function (el) {
            var raw = el.getAttribute('data-jam-config');
            if (!raw) return;
            try {
                var cfg = JSON.parse(raw);
                // Selisih waktu server (UTC epoch) dengan waktu perangkat user
                // Sehingga meskipun jam / timezone laptop user salah, jam tetap akurat Asia/Jakarta (WIB)
                var offsetMs = (cfg.serverMs || Date.now()) - Date.now();
                items.push({
                    el: el,
                    isCompact: el.getAttribute('data-jam-variant') === 'compact',
                    offsetMs: offsetMs,
                    jamMasukMenit: toMinutes(cfg.jamMasuk),
                    jamPulangMenit: toMinutes(cfg.jamPulang),
                    hariKerja: Array.isArray(cfg.hariKerja) ? cfg.hariKerja : [],
                    clockEl: el.querySelector('.js-jam-clock'),
                    dateEl: el.querySelector('.js-jam-date'),
                    statusEl: el.querySelector('.js-jam-status'),
                    statusTextEl: el.querySelector('.js-jam-status-text'),
                    dotEl: el.querySelector('.js-jam-dot'),
                    dayNoteEl: el.querySelector('.js-jam-day-note')
                });
            } catch (err) {
                // Abaikan jika JSON tidak valid
            }
        });

        function renderAll() {
            var clientNow = Date.now();
            items.forEach(function (item) {
                // Konversi ke komponen dinding waktu Asia/Jakarta (UTC+7)
                var wib = new Date(clientNow + item.offsetMs + WIB_OFFSET_MS);
                var hariNama = NAMA_HARI[wib.getUTCDay()];
                var tanggal = wib.getUTCDate();
                var bulanNama = NAMA_BULAN[wib.getUTCMonth()];
                var tahun = wib.getUTCFullYear();
                var jam = wib.getUTCHours();
                var menit = wib.getUTCMinutes();
                var detik = wib.getUTCSeconds();

                if (item.clockEl) {
                    item.clockEl.textContent = pad2(jam) + ':' + pad2(menit) + ':' + pad2(detik);
                }
                if (item.dateEl) {
                    item.dateEl.textContent = hariNama + ', ' + tanggal + ' ' + bulanNama + ' ' + tahun;
                }

                var menitSekarang = jam * 60 + menit;
                var isHariKerja = item.hariKerja.indexOf(hariNama) !== -1;
                var isBerlangsung = isHariKerja && menitSekarang >= item.jamMasukMenit && menitSekarang <= item.jamPulangMenit;

                if (item.statusTextEl) {
                    item.statusTextEl.textContent = isBerlangsung ? 'Jam Kerja Berlangsung' : 'Di Luar Jam Kerja';
                }
                if (item.dayNoteEl) {
                    item.dayNoteEl.textContent = isHariKerja ? '' : ' (Hari Libur)';
                }
                if (item.statusEl && item.dotEl) {
                    if (item.isCompact) {
                        item.statusEl.className = 'js-jam-status inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold ' +
                            (isBerlangsung
                                ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/40'
                                : 'bg-amber-500/20 text-amber-200 border border-amber-400/40');
                        item.dotEl.className = 'js-jam-dot h-2 w-2 rounded-full ' +
                            (isBerlangsung ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400');
                    } else {
                        item.statusEl.className = 'js-jam-status inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold border ' +
                            (isBerlangsung
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                : 'bg-slate-100 text-slate-700 border-slate-200');
                        item.dotEl.className = 'js-jam-dot h-2.5 w-2.5 rounded-full ' +
                            (isBerlangsung ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500');
                    }
                }
            });
        }

        renderAll();
        setInterval(renderAll, 1000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initJamWidgets);
    } else {
        initJamWidgets();
    }
})();
</script>
