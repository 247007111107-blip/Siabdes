<?php
// File ini untuk komponen Jam Digital Real-Time WIB (Asia/Jakarta), tanggal lengkap Bahasa Indonesia, dan status Jam Kerja dari jadwal.php
// Dilengkapi variasi warna & ikon waktu dinamis (Pagi/Siang/Sore/Malam) agar tampilan hidup dan mudah dibaca.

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
$jamJamSekarang   = (int)date('G', $jamServerNowTs);

$jamMasukStr      = substr((string)($jamJadwalKerja['jam_masuk'] ?? '08:00:00'), 0, 5);
$jamPulangStr     = substr((string)($jamJadwalKerja['jam_pulang'] ?? '16:00:00'), 0, 5);
$jamHariKerjaList = array_values(array_filter(array_map('trim', explode(',', (string)($jamJadwalKerja['hari_kerja'] ?? 'Senin,Selasa,Rabu,Kamis,Jumat')))));

$jamMenitSekarang = ($jamJamSekarang * 60) + (int)date('i', $jamServerNowTs);
$jamMasukParts    = explode(':', $jamMasukStr);
$jamPulangParts   = explode(':', $jamPulangStr);
$jamMasukMenit    = ((int)($jamMasukParts[0] ?? 8) * 60) + (int)($jamMasukParts[1] ?? 0);
$jamPulangMenit   = ((int)($jamPulangParts[0] ?? 16) * 60) + (int)($jamPulangParts[1] ?? 0);

$jamLiburToday    = (isset($pdo) && function_exists('getHariLiburInfo')) ? getHariLiburInfo(date('Y-m-d', $jamServerNowTs), $pdo) : null;
$jamIsHariKerja   = in_array($jamHariIniIndo, $jamHariKerjaList, true) && $jamLiburToday === null;
$jamIsBerlangsung = $jamIsHariKerja && ($jamMenitSekarang >= $jamMasukMenit) && ($jamMenitSekarang <= $jamPulangMenit);

// Tema warna & ikon periode waktu awal (Pagi / Siang / Sore / Malam)
if ($jamJamSekarang >= 4 && $jamJamSekarang < 11) {
    $jamPeriodeKey   = 'pagi';
    $jamPeriodeLabel = 'Pagi Hari';
    $jamCardGrad     = 'from-emerald-50 via-white to-amber-50/70 border-emerald-200/80';
    $jamTopStrip     = 'from-emerald-500 via-teal-400 to-amber-400';
    $jamIconTile     = 'from-amber-400 to-orange-500 text-white shadow-amber-300/50';
    $jamPeriodeBadge = 'bg-amber-100 text-amber-800 border-amber-200';
} elseif ($jamJamSekarang >= 11 && $jamJamSekarang < 15) {
    $jamPeriodeKey   = 'siang';
    $jamPeriodeLabel = 'Siang Hari';
    $jamCardGrad     = 'from-sky-50/80 via-white to-emerald-50/70 border-sky-200/80';
    $jamTopStrip     = 'from-sky-500 via-teal-500 to-emerald-500';
    $jamIconTile     = 'from-sky-500 to-emerald-600 text-white shadow-sky-300/50';
    $jamPeriodeBadge = 'bg-sky-100 text-sky-800 border-sky-200';
} elseif ($jamJamSekarang >= 15 && $jamJamSekarang < 18) {
    $jamPeriodeKey   = 'sore';
    $jamPeriodeLabel = 'Sore Hari';
    $jamCardGrad     = 'from-amber-50/80 via-white to-orange-50/70 border-amber-200/80';
    $jamTopStrip     = 'from-amber-500 via-orange-500 to-emerald-600';
    $jamIconTile     = 'from-orange-500 to-amber-500 text-white shadow-orange-300/50';
    $jamPeriodeBadge = 'bg-orange-100 text-orange-800 border-orange-200';
} else {
    $jamPeriodeKey   = 'malam';
    $jamPeriodeLabel = 'Malam Hari';
    $jamCardGrad     = 'from-slate-900 via-emerald-950 to-teal-950 border-emerald-800/80 text-white';
    $jamTopStrip     = 'from-emerald-400 via-teal-400 to-amber-400';
    $jamIconTile     = 'from-indigo-500 to-emerald-500 text-white shadow-indigo-950/60';
    $jamPeriodeBadge = 'bg-indigo-500/25 text-amber-200 border-indigo-400/40';
}
$jamIsDarkCard = ($jamPeriodeKey === 'malam');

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

$jamSvgMap = [
    'pagi'  => '<svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 sm:h-8 sm:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2M4.93 7.93l1.41 1.41m11.32 0l1.41-1.41M3 16h18M7 16a5 5 0 0110 0" /></svg>',
    'siang' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 sm:h-8 sm:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>',
    'sore'  => '<svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 sm:h-8 sm:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v2m5.657 1.343l-1.414 1.414M6.343 7.343l1.414 1.414M3 15h18M6 19h12M8 15a4 4 0 018 0" /></svg>',
    'malam' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 sm:h-8 sm:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" /><path stroke-linecap="round" stroke-linejoin="round" d="M17 5l.5 1.5L19 7l-1.5.5L17 9l-.5-1.5L15 7l1.5-.5L17 5z" /></svg>',
];
?>

<?php if ($jamVariant === 'compact'): ?>
    <!-- Komponen Jam Live WIB (Mode Ringkas untuk Login) -->
    <div class="no-print siabdes-jam-widget rounded-2xl bg-gradient-to-r from-emerald-950/95 via-teal-950/90 to-slate-950/95 text-white border border-emerald-600/40 px-4 py-3.5 shadow-lg"
         data-jam-variant="compact"
         data-jam-config="<?= $jamConfigAttr ?>">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-3">
                <div class="js-jam-icon-tile h-11 w-11 rounded-xl bg-gradient-to-br <?= $jamIconTile ?> flex items-center justify-center shrink-0 shadow-md" aria-hidden="true">
                    <?= $jamSvgMap[$jamPeriodeKey] ?>
                </div>
                <div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="js-jam-clock font-mono text-2xl font-extrabold tracking-wider text-white"><?= $jamEsc($jamWaktuAwal) ?></span>
                        <span class="text-xs font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-emerald-400/20 text-emerald-200 border border-emerald-400/30">WIB</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs sm:text-sm font-medium text-emerald-100 mt-0.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-amber-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span class="js-jam-date"><?= $jamEsc($jamTanggalFull) ?></span>
                    </div>
                </div>
            </div>
            <div class="text-right">
                <span class="js-jam-status inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold <?= $jamIsBerlangsung ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/40' : 'bg-amber-500/20 text-amber-200 border border-amber-400/40' ?>">
                    <span class="js-jam-dot h-2.5 w-2.5 rounded-full <?= $jamIsBerlangsung ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' ?>"></span>
                    <span class="js-jam-status-text"><?= $jamIsBerlangsung ? 'Jam Kerja Berlangsung' : 'Di Luar Jam Kerja' ?></span>
                </span>
                <div class="text-xs text-emerald-200 mt-1">Jam Kerja: <?= $jamEsc($jamMasukStr) ?> &ndash; <?= $jamEsc($jamPulangStr) ?> WIB</div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Komponen Jam Live WIB (Mode Kartu Berwarna Dinamis + Ikon Waktu) -->
    <div class="no-print siabdes-jam-widget mb-5 relative rounded-2xl border shadow-sm overflow-hidden bg-gradient-to-r <?= $jamCardGrad ?>"
         data-jam-variant="card"
         data-jam-config="<?= $jamConfigAttr ?>">
        <!-- Strip Gradasi Atas -->
        <div class="js-jam-topstrip h-1.5 w-full bg-gradient-to-r <?= $jamTopStrip ?>"></div>

        <div class="px-4 py-3.5 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
            <div class="flex items-center gap-3.5 sm:gap-4">
                <!-- Ikon Waktu Dinamis (Pagi/Siang/Sore/Malam) + Lencana Jam -->
                <div class="relative shrink-0">
                    <div class="js-jam-icon-tile h-14 w-14 sm:h-16 sm:w-16 rounded-2xl bg-gradient-to-br <?= $jamIconTile ?> flex items-center justify-center shadow-lg" aria-hidden="true">
                        <?= $jamSvgMap[$jamPeriodeKey] ?>
                    </div>
                    <span class="absolute -bottom-1.5 -right-1.5 h-6 w-6 rounded-full bg-white text-emerald-700 border-2 border-emerald-100 shadow flex items-center justify-center" title="Jam Server WIB">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l3.5 2" />
                        </svg>
                    </span>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="js-jam-clock font-mono text-2xl sm:text-4xl font-extrabold tracking-wider <?= $jamIsDarkCard ? 'text-amber-300' : 'text-slate-900' ?>"><?= $jamEsc($jamWaktuAwal) ?></span>
                        <span class="js-jam-wib-badge text-xs sm:text-sm font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-lg border <?= $jamIsDarkCard ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400/30' : 'bg-emerald-100 text-emerald-800 border-emerald-200' ?>">WIB</span>
                        <span class="js-jam-periode-badge hidden xs:inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold border <?= $jamPeriodeBadge ?>"><?= $jamEsc($jamPeriodeLabel) ?></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-base mt-1 <?= $jamIsDarkCard ? 'text-emerald-100' : 'text-slate-600' ?>">
                        <span class="inline-flex items-center gap-1.5 font-bold <?= $jamIsDarkCard ? 'text-white' : 'text-slate-800' ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 <?= $jamIsDarkCard ? 'text-amber-300' : 'text-emerald-600' ?> shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span class="js-jam-date"><?= $jamEsc($jamTanggalFull) ?></span>
                        </span>
                        <span class="hidden sm:inline-flex items-center gap-1 text-xs sm:text-sm <?= $jamIsDarkCard ? 'text-emerald-200/80' : 'text-slate-500' ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a10 10 0 100 20 10 10 0 000-20zm0 0c2.5 2.7 4 6.2 4 10s-1.5 7.3-4 10m0-20c-2.5 2.7-4 6.2-4 10s1.5 7.3 4 10M2 12h20" />
                            </svg>
                            Asia/Jakarta
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex flex-row sm:flex-col items-center sm:items-end justify-between gap-1.5 border-t sm:border-t-0 <?= $jamIsDarkCard ? 'border-emerald-800/70' : 'border-slate-200/70' ?> pt-2.5 sm:pt-0">
                <span class="js-jam-status inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs sm:text-sm font-bold border shadow-sm <?= $jamIsBerlangsung ? ($jamIsDarkCard ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400/40' : 'bg-emerald-100 text-emerald-900 border-emerald-300') : ($jamIsDarkCard ? 'bg-amber-500/20 text-amber-200 border-amber-400/40' : 'bg-amber-50 text-amber-900 border-amber-300') ?>">
                    <span class="js-jam-dot h-2.5 w-2.5 rounded-full <?= $jamIsBerlangsung ? 'bg-emerald-400 animate-pulse' : 'bg-amber-500' ?>"></span>
                    <span class="js-jam-status-text"><?= $jamIsBerlangsung ? 'Jam Kerja Berlangsung' : 'Di Luar Jam Kerja' ?></span>
                </span>
                <div class="inline-flex items-center gap-1.5 text-xs sm:text-sm <?= $jamIsDarkCard ? 'text-emerald-200' : 'text-slate-600' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 <?= $jamIsDarkCard ? 'text-amber-300' : 'text-emerald-600' ?> shrink-0 hidden sm:inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <span>Operasional: <strong class="<?= $jamIsDarkCard ? 'text-white' : 'text-slate-800' ?>"><?= $jamEsc($jamMasukStr) ?> &ndash; <?= $jamEsc($jamPulangStr) ?> WIB</strong><span class="js-jam-day-note"><?= $jamIsHariKerja ? '' : ' (Hari Libur)' ?></span></span>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    if (window.__siabdesJamLiveInitialized) {
        return;
    }
    window.__siabdesJamLiveInitialized = true;

    var NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    var NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    var WIB_OFFSET_MS = 7 * 60 * 60 * 1000;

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
                var offsetMs = (cfg.serverMs || Date.now()) - Date.now();
                items.push({
                    el: el,
                    isCompact: el.getAttribute('data-jam-variant') === 'compact',
                    isDark: el.classList.contains('text-white'),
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
            } catch (err) {}
        });

        function renderAll() {
            var clientNow = Date.now();
            items.forEach(function (item) {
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
                        item.statusEl.className = 'js-jam-status inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold ' +
                            (isBerlangsung
                                ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/40'
                                : 'bg-amber-500/20 text-amber-200 border border-amber-400/40');
                        item.dotEl.className = 'js-jam-dot h-2.5 w-2.5 rounded-full ' +
                            (isBerlangsung ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400');
                    } else if (item.isDark) {
                        item.statusEl.className = 'js-jam-status inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs sm:text-sm font-bold border shadow-sm ' +
                            (isBerlangsung
                                ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400/40'
                                : 'bg-amber-500/20 text-amber-200 border-amber-400/40');
                        item.dotEl.className = 'js-jam-dot h-2.5 w-2.5 rounded-full ' +
                            (isBerlangsung ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400');
                    } else {
                        item.statusEl.className = 'js-jam-status inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs sm:text-sm font-bold border shadow-sm ' +
                            (isBerlangsung
                                ? 'bg-emerald-100 text-emerald-900 border-emerald-300'
                                : 'bg-amber-50 text-amber-900 border-amber-300');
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
