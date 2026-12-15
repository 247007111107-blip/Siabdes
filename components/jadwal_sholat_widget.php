<?php
// File ini untuk widget Jadwal Sholat di halaman Dashboard SIABDES
// Mengusung tampilan background masjid elegan + panel kaca gelap (glassmorphism) + highlight emas sholat berikutnya

date_default_timezone_set('Asia/Jakarta');

require_once dirname(__DIR__) . '/config/jadwal_sholat_helper.php';

$jsWidgetData   = jsGetJadwalSholat(date('Y-m-d'));
$jsWidgetTimes  = $jsWidgetData['timings'];
$jsWidgetDaftar = jsDaftarWaktu();
$jsWidgetNowTs  = time();
$jsWidgetNowMs  = (int)round(microtime(true) * 1000);
$jsWidgetNext   = jsGetSholatBerikutnya($jsWidgetTimes, $jsWidgetNowTs);
$jsWidgetCfg    = $jsWidgetData['config'];

$jsWidgetEsc = static function (?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

$jsWidgetLink  = function_exists('url') ? url('jadwal_sholat.php') : 'jadwal_sholat.php';
$jsWidgetBgUrl = function_exists('url') ? url('assets/img/bg_masjid.jpg') : 'assets/img/bg_masjid.jpg';

// Data untuk hitung mundur live di browser (sinkron waktu server WIB, bukan jam laptop user)
$jsWidgetPayload = $jsWidgetEsc(json_encode([
    'serverMs' => $jsWidgetNowMs,
    'timings'  => [
        'subuh'   => $jsWidgetTimes['subuh'] ?? '04:20',
        'dzuhur'  => $jsWidgetTimes['dzuhur'] ?? '11:48',
        'ashar'   => $jsWidgetTimes['ashar'] ?? '15:08',
        'maghrib' => $jsWidgetTimes['maghrib'] ?? '17:55',
        'isya'    => $jsWidgetTimes['isya'] ?? '19:06',
    ],
], JSON_UNESCAPED_UNICODE));

$jsWidgetSisaHms = sprintf(
    '%02d:%02d:%02d',
    intdiv($jsWidgetNext['sisa_detik'], 3600),
    intdiv($jsWidgetNext['sisa_detik'] % 3600, 60),
    $jsWidgetNext['sisa_detik'] % 60
);
?>

<div class="no-print siabdes-sholat-widget mb-6 relative rounded-2xl overflow-hidden shadow-lg border border-slate-800/80 text-white bg-slate-950"
     data-sholat-config="<?= $jsWidgetPayload ?>">
    <!-- Background Foto Masjid -->
    <div class="absolute inset-0 bg-cover bg-center scale-[1.01]"
         style="background-image: url('<?= $jsWidgetEsc($jsWidgetBgUrl) ?>');"></div>
    <!-- Overlay Gelap Elegan agar Teks & Panel Kaca Kontras Tajam -->
    <div class="absolute inset-0 bg-gradient-to-b from-slate-950/70 via-slate-950/55 to-slate-950/90"></div>

    <!-- Konten Widget -->
    <div class="relative z-10 p-4 sm:p-6 space-y-4 sm:space-y-5">
        <!-- Baris Atas: Judul Lokasi & Tombol Halaman Lengkap -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h4 class="text-base sm:text-lg font-extrabold tracking-wide text-white drop-shadow">
                        Jadwal Sholat &bull; <?= $jsWidgetEsc($jsWidgetCfg['kota']) ?>
                    </h4>
                    <?php if ($jsWidgetData['sumber'] === 'fallback'): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-200 text-xs font-bold">Mode Fallback Offline</span>
                    <?php else: ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/20 border border-emerald-300/30 text-emerald-100 text-xs font-bold">API Aladhan &bull; Kemenag RI</span>
                    <?php endif; ?>
                </div>
                <p class="text-sm text-slate-100 mt-0.5 drop-shadow">
                    <?= $jsWidgetEsc($jsWidgetData['tanggal_indo']) ?><?= !empty($jsWidgetData['hijriah']) ? ' &bull; ' . $jsWidgetEsc($jsWidgetData['hijriah']) : '' ?>
                </p>
            </div>

            <a href="<?= $jsWidgetEsc($jsWidgetLink) ?>"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-950/65 hover:bg-slate-900/80 backdrop-blur-md border border-white/25 text-sm font-bold text-amber-300 hover:text-amber-200 transition shadow">
                Lihat Display Lengkap &rarr;
            </a>
        </div>

        <!-- Panel Utama: Spotlight Sholat Berikutnya (Gaya Glass Gelap + Emas) -->
        <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 rounded-2xl bg-slate-950/65 backdrop-blur-md border border-white/15 px-5 py-4 shadow-xl">
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex h-12 w-12 rounded-xl bg-amber-400/15 border border-amber-300/30 items-center justify-center text-amber-300 shrink-0" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
                    </svg>
                </div>
                <div>
                    <div class="text-xs font-bold uppercase tracking-[0.16em] text-slate-200">Sholat Berikutnya</div>
                    <div class="js-next-summary text-base sm:text-lg font-extrabold text-white mt-0.5">
                        Sholat Berikutnya: <?= $jsWidgetEsc($jsWidgetNext['nama']) ?><?= $jsWidgetNext['besok'] ? ' Besok' : '' ?> - <?= $jsWidgetEsc($jsWidgetNext['waktu']) ?> (<?= $jsWidgetEsc($jsWidgetNext['sisa_teks']) ?>)
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between md:justify-end gap-4 border-t md:border-t-0 border-white/10 pt-3 md:pt-0">
                <div class="text-left md:text-right">
                    <div class="js-next-time font-mono text-3xl sm:text-4xl font-extrabold text-amber-400 leading-none drop-shadow">
                        <?= $jsWidgetEsc($jsWidgetNext['waktu']) ?>
                    </div>
                    <div class="js-next-countdown font-mono text-sm sm:text-base font-bold text-slate-100 mt-1">
                        -<?= $jsWidgetEsc($jsWidgetSisaHms) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grid 7 Waktu Sholat (Imsak, Subuh, Terbit, Dzuhur, Ashar, Maghrib, Isya) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5">
            <?php foreach ($jsWidgetDaftar as $wKey => $wMeta): ?>
                <?php
                $isNext  = ($jsWidgetNext['key'] === $wKey);
                $isWajib = !empty($wMeta['wajib']);
                $cardCls = $isNext
                    ? 'bg-amber-400 text-slate-950 border-amber-300 shadow-lg shadow-amber-400/25 ring-2 ring-amber-200/70'
                    : ($isWajib
                        ? 'bg-slate-950/65 backdrop-blur-md text-white border-white/15 hover:bg-slate-900/75'
                        : 'bg-slate-950/45 backdrop-blur-sm text-slate-200 border-white/10 border-dashed');
                ?>
                <div class="js-prayer-card last:col-span-2 sm:last:col-span-1 rounded-xl border px-3 py-3 text-center transition <?= $cardCls ?>"
                     data-prayer-key="<?= $jsWidgetEsc($wKey) ?>"
                     data-is-wajib="<?= $isWajib ? '1' : '0' ?>">
                    <div class="js-prayer-label text-xs font-bold uppercase tracking-wider <?= $isNext ? 'text-slate-900' : ($isWajib ? 'text-slate-200' : 'text-slate-300') ?>">
                        <?= $jsWidgetEsc($wMeta['label']) ?>
                    </div>
                    <div class="js-prayer-time font-mono text-xl sm:text-2xl font-extrabold mt-1 <?= $isNext ? 'text-slate-950' : ($isWajib ? 'text-amber-300' : 'text-slate-100') ?>">
                        <?= $jsWidgetEsc($jsWidgetTimes[$wKey] ?? '--:--') ?>
                    </div>
                    <div class="js-prayer-badge mt-1 min-h-[16px]">
                        <?php if ($isNext): ?>
                            <span class="inline-block px-1.5 py-0.5 rounded bg-slate-950/90 text-amber-300 text-[9px] font-bold uppercase tracking-wide">Berikutnya</span>
                        <?php elseif (!$isWajib): ?>
                            <span class="text-[10px] text-slate-400">Info</span>
                        <?php else: ?>
                            <span class="text-[10px] text-slate-400">WIB</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Baris Footer Info Sumber -->
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300/90 pt-1 border-t border-white/10">
            <span>Wilayah Kantor Desa Neglasari &bull; <?= $jsWidgetEsc($jsWidgetData['metode_label']) ?></span>
            <span>Sumber: <strong class="text-white"><?= $jsWidgetEsc($jsWidgetData['sumber_label']) ?></strong></span>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__siabdesSholatWidgetInit) {
        return;
    }
    window.__siabdesSholatWidgetInit = true;

    var WIB_OFFSET_MS = 7 * 60 * 60 * 1000;
    var PRAYERS = [
        { key: 'subuh',   nama: 'Subuh' },
        { key: 'dzuhur',  nama: 'Dzuhur' },
        { key: 'ashar',   nama: 'Ashar' },
        { key: 'maghrib', nama: 'Maghrib' },
        { key: 'isya',    nama: 'Isya' }
    ];

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function parseHHMMToSec(str) {
        var p = String(str || '00:00').split(':');
        return ((parseInt(p[0], 10) || 0) * 3600) + ((parseInt(p[1], 10) || 0) * 60);
    }

    function formatSisaTeks(sec) {
        if (sec <= 0) return 'Sekarang';
        var h = Math.floor(sec / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;
        if (h > 0) {
            return m > 0 ? (h + ' jam ' + m + ' menit lagi') : (h + ' jam lagi');
        }
        if (m > 0) {
            return m + ' menit lagi';
        }
        return s + ' detik lagi';
    }

    function initWidgets() {
        var nodes = document.querySelectorAll('.siabdes-sholat-widget');
        if (!nodes.length) return;

        var list = [];
        nodes.forEach(function (el) {
            var raw = el.getAttribute('data-sholat-config');
            if (!raw) return;
            try {
                var cfg = JSON.parse(raw);
                list.push({
                    el: el,
                    offsetMs: (cfg.serverMs || Date.now()) - Date.now(),
                    timings: cfg.timings || {},
                    summaryEl: el.querySelector('.js-next-summary'),
                    nextTimeEl: el.querySelector('.js-next-time'),
                    countdownEl: el.querySelector('.js-next-countdown'),
                    cards: el.querySelectorAll('.js-prayer-card')
                });
            } catch (e) {}
        });

        function tick() {
            var nowClient = Date.now();
            list.forEach(function (w) {
                var wib = new Date(nowClient + w.offsetMs + WIB_OFFSET_MS);
                var nowSec = (wib.getUTCHours() * 3600) + (wib.getUTCMinutes() * 60) + wib.getUTCSeconds();

                var nextPrayer = null;
                var diffSec = 0;

                for (var i = 0; i < PRAYERS.length; i++) {
                    var pr = PRAYERS[i];
                    var tStr = w.timings[pr.key];
                    if (!tStr) continue;
                    var targetSec = parseHHMMToSec(tStr);
                    if (targetSec > nowSec) {
                        nextPrayer = { key: pr.key, nama: pr.nama, waktu: tStr, besok: false };
                        diffSec = targetSec - nowSec;
                        break;
                    }
                }

                if (!nextPrayer) {
                    var subuhStr = w.timings.subuh || '04:20';
                    nextPrayer = { key: 'subuh', nama: 'Subuh', waktu: subuhStr, besok: true };
                    diffSec = (86400 - nowSec) + parseHHMMToSec(subuhStr);
                }

                if (w.summaryEl) {
                    var labelBesok = nextPrayer.besok ? ' Besok' : '';
                    w.summaryEl.textContent = 'Sholat Berikutnya: ' + nextPrayer.nama + labelBesok +
                        ' - ' + nextPrayer.waktu + ' (' + formatSisaTeks(diffSec) + ')';
                }

                if (w.nextTimeEl) {
                    w.nextTimeEl.textContent = nextPrayer.waktu;
                }

                if (w.countdownEl) {
                    var hh = Math.floor(diffSec / 3600);
                    var mm = Math.floor((diffSec % 3600) / 60);
                    var ss = diffSec % 60;
                    w.countdownEl.textContent = '-' + pad2(hh) + ':' + pad2(mm) + ':' + pad2(ss);
                }

                if (w.cards && w.cards.length) {
                    w.cards.forEach(function (card) {
                        var k = card.getAttribute('data-prayer-key');
                        var isWajib = card.getAttribute('data-is-wajib') === '1';
                        var isNext = (k === nextPrayer.key);
                        var labelEl = card.querySelector('.js-prayer-label');
                        var timeEl = card.querySelector('.js-prayer-time');
                        var badgeEl = card.querySelector('.js-prayer-badge');

                        card.className = 'js-prayer-card last:col-span-2 sm:last:col-span-1 rounded-xl border px-3 py-3 text-center transition ' + (
                            isNext
                                ? 'bg-amber-400 text-slate-950 border-amber-300 shadow-lg shadow-amber-400/25 ring-2 ring-amber-200/70'
                                : (isWajib
                                    ? 'bg-slate-950/65 backdrop-blur-md text-white border-white/15 hover:bg-slate-900/75'
                                    : 'bg-slate-950/45 backdrop-blur-sm text-slate-200 border-white/10 border-dashed')
                        );

                        if (labelEl) {
                            labelEl.className = 'js-prayer-label text-xs font-bold uppercase tracking-wider ' + (
                                isNext ? 'text-slate-900' : (isWajib ? 'text-slate-200' : 'text-slate-300')
                            );
                        }
                        if (timeEl) {
                            timeEl.className = 'js-prayer-time font-mono text-xl sm:text-2xl font-extrabold mt-1 ' + (
                                isNext ? 'text-slate-950' : (isWajib ? 'text-amber-300' : 'text-slate-100')
                            );
                        }
                        if (badgeEl) {
                            if (isNext) {
                                badgeEl.innerHTML = '<span class="inline-block px-1.5 py-0.5 rounded bg-slate-950/90 text-amber-300 text-[9px] font-bold uppercase tracking-wide">Berikutnya</span>';
                            } else if (!isWajib) {
                                badgeEl.innerHTML = '<span class="text-[10px] text-slate-400">Info</span>';
                            } else {
                                badgeEl.innerHTML = '<span class="text-[10px] text-slate-400">WIB</span>';
                            }
                        }
                    });
                }
            });
        }

        tick();
        setInterval(tick, 1000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWidgets);
    } else {
        initWidgets();
    }
})();
</script>
