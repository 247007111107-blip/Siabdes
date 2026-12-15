<?php
// File ini untuk bagian TAMPILAN halaman khusus Jadwal Sholat (dipanggil oleh jadwal_sholat.php)
// Menggunakan tampilan Display Masjid elegan (background masjid HD, jam emas besar di tengah, panel jadwal kaca gelap di samping kanan)

if (!isset($jadwalData) || !isset($daftarWaktu)) {
    header('Location: jadwal_sholat.php');
    exit;
}

$tNowTs  = time();
$tNowMs  = (int)round(microtime(true) * 1000);
$timings = $jadwalData['timings'];
$bgUrl   = url('assets/img/bg_masjid.jpg');
$sisaHms = sprintf(
    '%02d:%02d:%02d',
    intdiv($sholatNext['sisa_detik'], 3600),
    intdiv($sholatNext['sisa_detik'] % 3600, 60),
    $sholatNext['sisa_detik'] % 60
);
?>

<div class="space-y-6">
    <?php if ($jadwalData['sumber'] === 'fallback'): ?>
        <!-- Peringatan saat API Offline / Error -->
        <div class="rounded-2xl bg-amber-50 border border-amber-300 p-4 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="font-bold text-sm">Mode Fallback Aktif (API Aladhan Tidak Terjangkau)</div>
                <p class="mt-0.5">
                    Jadwal di bawah menggunakan <strong><?= e($jadwalData['sumber_label']) ?></strong> karena server API tidak dapat diakses atau tidak ada koneksi internet.
                    <?php if (!empty($jadwalData['api_error'])): ?>
                        <span class="block text-[11px] text-amber-700 mt-0.5">Detail: <?= e($jadwalData['api_error']) ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($isAdmin): ?>
                <a href="<?= e(url('jadwal_sholat.php?tab=edit&tanggal=' . urlencode($tanggalDipilih))) ?>"
                   class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold shrink-0 text-center transition">
                    Edit Jadwal Fallback
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- HERO DISPLAY MASJID (Terinspirasi Display Masjid Modern: Background Masjid + Jam Emas + Sidebar Jadwal Kaca Gelap) -->
    <div id="js-mosque-hero"
         class="relative rounded-3xl overflow-hidden shadow-2xl border border-slate-800 bg-slate-950 text-white min-h-[470px] flex flex-col justify-between"
         data-server-ms="<?= $tNowMs ?>"
         data-is-today="<?= $isHariIni ? '1' : '0' ?>"
         data-timings="<?= e(json_encode([
             'subuh'   => $timings['subuh'] ?? '04:20',
             'dzuhur'  => $timings['dzuhur'] ?? '11:48',
             'ashar'   => $timings['ashar'] ?? '15:08',
             'maghrib' => $timings['maghrib'] ?? '17:55',
             'isya'    => $timings['isya'] ?? '19:06',
         ])) ?>">
        <!-- Foto Background Masjid -->
        <div class="absolute inset-0 bg-cover bg-center"
             style="background-image: url('<?= e($bgUrl) ?>');"></div>
        <!-- Vignette Overlay Gelap agar Jam Emas & Teks Sangat Jelas -->
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950/70 via-slate-950/45 to-slate-950/88"></div>

        <!-- Konten Hero -->
        <div class="relative z-10 p-5 sm:p-8 flex-1 flex flex-col justify-between gap-6">
            <!-- Header Tengah Atas -->
            <div class="text-center">
                <h3 class="text-xl sm:text-2xl font-extrabold tracking-wide text-white drop-shadow-md">
                    <?= e(INSTANSI_NAME) ?>
                </h3>
                <p class="text-xs text-slate-200/90 mt-0.5 drop-shadow">
                    Jadwal Sholat Wilayah <?= e($sholatConfig['kota']) ?> &bull; <?= e($jadwalData['metode_label']) ?>
                </p>
            </div>

            <!-- Area Tengah + Kolom Kanan Jadwal Sholat -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <!-- Kolom Kiri (Info Lokasi & Filter Tanggal) -->
                <div class="lg:col-span-3 order-3 lg:order-1">
                    <div class="rounded-2xl bg-slate-950/65 backdrop-blur-md border border-white/15 p-4 shadow-xl space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Pilih Tanggal</div>
                        <form method="GET" action="<?= e(url('jadwal_sholat.php')) ?>" class="space-y-2.5">
                            <input type="hidden" name="tab" value="tampil">
                            <input type="date" id="tanggal" name="tanggal" value="<?= e($tanggalDipilih) ?>"
                                   class="w-full px-3 py-2 rounded-xl bg-white/95 text-slate-900 text-xs font-bold outline-none">
                            <div class="flex gap-2">
                                <button type="submit"
                                        class="flex-1 px-3 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-extrabold transition">
                                    Tampilkan
                                </button>
                                <?php if (!$isHariIni): ?>
                                    <a href="<?= e(url('jadwal_sholat.php')) ?>"
                                       class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-semibold transition">
                                        Hari Ini
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                        <div class="pt-2 border-t border-white/10 text-[11px] text-slate-300 space-y-1">
                            <div>Koordinat: <span class="font-mono text-white"><?= e((string)$sholatConfig['latitude']) ?>, <?= e((string)$sholatConfig['longitude']) ?></span></div>
                            <div>Status:
                                <span class="font-bold <?= $jadwalData['sumber'] === 'api' ? 'text-emerald-300' : 'text-amber-300' ?>">
                                    <?= $jadwalData['sumber'] === 'api' ? 'Online (Aladhan)' : 'Offline (Fallback)' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Tengah (Tanggal + Jam Digital Emas Besar + Kartu Sholat Berikutnya) -->
                <div class="lg:col-span-6 order-1 lg:order-2 flex flex-col items-center text-center">
                    <div class="text-xs sm:text-sm font-semibold text-slate-100 drop-shadow">
                        <?= e($jadwalData['tanggal_indo']) ?>
                        <?php if (!empty($jadwalData['hijriah'])): ?>
                            <span class="text-amber-200/90"> &bull; <?= e($jadwalData['hijriah']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Jam Digital Emas Besar (Sinkron WIB Server) -->
                    <div id="js-hero-clock"
                         class="font-mono text-4xl sm:text-6xl md:text-7xl font-black tracking-wider text-amber-400 mt-1 drop-shadow-[0_4px_18px_rgba(0,0,0,0.75)]">
                        <?= e(date('H:i:s', $tNowTs)) ?>
                    </div>
                    <div class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-200/90 mt-1">
                        Waktu Indonesia Barat (Asia/Jakarta)
                    </div>

                    <!-- Kartu Gelap Transparan: Sholat Berikutnya -->
                    <?php if ($isHariIni): ?>
                        <div class="mt-5 w-full max-w-md rounded-2xl bg-slate-950/70 backdrop-blur-md border border-white/15 px-5 py-4 shadow-2xl">
                            <div class="flex items-center justify-between gap-4">
                                <div class="text-left">
                                    <div class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-300">Sholat Berikutnya</div>
                                    <div id="js-page-next-name" class="text-2xl sm:text-3xl font-extrabold text-white mt-0.5">
                                        <?= e($sholatNext['nama']) ?><?= $sholatNext['besok'] ? ' Besok' : '' ?>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div id="js-page-next-time" class="font-mono text-2xl sm:text-3xl font-extrabold text-amber-400 leading-none">
                                        <?= e($sholatNext['waktu']) ?>
                                    </div>
                                    <div id="js-page-next-timer" class="font-mono text-xs sm:text-sm font-bold text-slate-200 mt-1">
                                        -<?= e($sisaHms) ?>
                                    </div>
                                </div>
                            </div>
                            <div id="js-page-next-text" class="mt-2.5 pt-2 border-t border-white/10 text-xs font-semibold text-amber-200">
                                Sholat Berikutnya: <?= e($sholatNext['nama']) ?><?= $sholatNext['besok'] ? ' Besok' : '' ?> - <?= e($sholatNext['waktu']) ?> (<?= e($sholatNext['sisa_teks']) ?>)
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="mt-5 w-full max-w-md rounded-2xl bg-slate-950/70 backdrop-blur-md border border-white/15 px-5 py-3.5 text-xs text-amber-200 font-semibold">
                            Menampilkan arsip/rencana jadwal untuk tanggal <strong><?= e($jadwalData['tanggal_indo']) ?></strong>.
                        </div>
                    <?php endif; ?>

                    <!-- Pesan Pengingat Ringkas -->
                    <div class="mt-4 w-full max-w-md rounded-xl bg-slate-950/60 backdrop-blur-md border border-white/10 px-4 py-2.5 text-[11px] text-slate-200/95">
                        Mari jaga ketepatan waktu sholat dan pelayanan masyarakat di <strong class="text-amber-300"><?= e(INSTANSI_NAME) ?></strong>.
                    </div>
                </div>

                <!-- Kolom Kanan: Panel Vertikal 7 Waktu Sholat (Highlight Emas untuk Sholat Berikutnya) -->
                <div class="lg:col-span-3 order-2 lg:order-3">
                    <div class="rounded-2xl bg-slate-950/70 backdrop-blur-md border border-white/15 p-3 shadow-2xl grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-1 gap-2">
                        <?php foreach ($daftarWaktu as $wKey => $wMeta): ?>
                            <?php
                            $isWajib = !empty($wMeta['wajib']);
                            $isNext  = $isHariIni && ($sholatNext['key'] === $wKey);
                            $itemCls = $isNext
                                ? 'bg-amber-400 text-slate-950 shadow-lg shadow-amber-400/30'
                                : ($isWajib
                                    ? 'bg-white/5 text-white hover:bg-white/10 border border-white/10'
                                    : 'bg-white/[0.03] text-slate-300 border border-dashed border-white/10');
                            ?>
                            <div class="js-hero-prayer-item last:col-span-2 sm:last:col-span-1 rounded-xl px-3.5 py-2 flex lg:flex-row flex-col items-center justify-between transition <?= $itemCls ?>"
                                 data-prayer-key="<?= e($wKey) ?>"
                                 data-is-wajib="<?= $isWajib ? '1' : '0' ?>">
                                <span class="js-hero-prayer-label text-[10px] font-bold uppercase tracking-wider <?= $isNext ? 'text-slate-900' : ($isWajib ? 'text-slate-300' : 'text-slate-400') ?>">
                                    <?= e($wMeta['label']) ?>
                                </span>
                                <span class="js-hero-prayer-time font-mono text-lg font-extrabold <?= $isNext ? 'text-slate-950' : ($isWajib ? 'text-amber-400' : 'text-slate-200') ?>">
                                    <?= e($timings[$wKey] ?? '--:--') ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Baris Running Info Bawah -->
        <div class="relative z-10 bg-slate-950/85 border-t border-white/10 px-5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300">
            <span>SIABDES &bull; <?= e(INSTANSI_NAME) ?> &bull; Zona Waktu Asia/Jakarta (WIB)</span>
            <span>Sumber Data: <strong class="text-amber-300"><?= e($jadwalData['sumber_label']) ?></strong></span>
        </div>
    </div>

    <!-- Panel Ringkasan Konfigurasi & Cadangan Fallback Per Hari -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h4 class="text-sm font-bold text-slate-800">Informasi Konfigurasi Lokasi</h4>
            <dl class="space-y-2 text-xs">
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <dt class="text-slate-500">Kota / Kabupaten</dt>
                    <dd class="font-bold text-slate-800"><?= e($sholatConfig['kota']) ?></dd>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <dt class="text-slate-500">Latitude / Longitude</dt>
                    <dd class="font-mono font-semibold text-slate-800"><?= e((string)$sholatConfig['latitude']) ?>, <?= e((string)$sholatConfig['longitude']) ?></dd>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <dt class="text-slate-500">Metode Perhitungan</dt>
                    <dd class="font-semibold text-emerald-700"><?= e($jadwalData['metode_label']) ?></dd>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <dt class="text-slate-500">Status Data</dt>
                    <dd class="font-semibold <?= $jadwalData['sumber'] === 'api' ? 'text-emerald-700' : 'text-amber-700' ?>">
                        <?= $jadwalData['sumber'] === 'api' ? 'Online (Aladhan API)' : 'Offline (Fallback Manual)' ?>
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">File Konfigurasi</dt>
                    <dd class="font-mono text-[11px] text-slate-700">config/jadwal_sholat_config.php</dd>
                </div>
            </dl>
            <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-xl p-3">
                Untuk mengganti kota atau koordinat Desa Neglasari, Admin cukup mengedit file <code>config/jadwal_sholat_config.php</code> lalu klik <strong>Refresh dari API Aladhan</strong>.
            </p>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Jadwal Fallback Cadangan Per Hari (Mode Offline)</h4>
                    <p class="text-[11px] text-slate-500">Digunakan otomatis apabila koneksi internet mati atau server Aladhan API sedang error.</p>
                </div>
                <?php if ($isAdmin): ?>
                    <a href="<?= e(url('jadwal_sholat.php?tab=edit')) ?>"
                       class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition">
                        Ubah Jadwal Fallback
                    </a>
                <?php endif; ?>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-3 py-2.5">Hari</th>
                            <?php foreach ($daftarWaktu as $wMeta): ?>
                                <th class="px-3 py-2.5 text-center"><?= e($wMeta['label']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php $hariIniNama = jsNamaHariIndo($tanggalDipilih); ?>
                        <?php foreach ($daftarHari as $hari): ?>
                            <?php $row = $manualData['default_harian'][$hari] ?? jsDefaultTimingsBase(); ?>
                            <tr class="<?= $hari === $hariIniNama ? 'bg-emerald-50/70 font-semibold' : 'hover:bg-slate-50' ?>">
                                <td class="px-3 py-2.5 font-semibold text-slate-800"><?= e($hari) ?></td>
                                <?php foreach ($daftarWaktu as $wKey => $wMeta): ?>
                                    <td class="px-3 py-2.5 text-center font-mono text-slate-700"><?= e($row[$wKey] ?? '-') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var hero = document.getElementById('js-mosque-hero');
    if (!hero) return;

    var clockEl = document.getElementById('js-hero-clock');
    var nameEl  = document.getElementById('js-page-next-name');
    var timeEl  = document.getElementById('js-page-next-time');
    var timerEl = document.getElementById('js-page-next-timer');
    var textEl  = document.getElementById('js-page-next-text');
    var items   = hero.querySelectorAll('.js-hero-prayer-item');

    var serverMs = parseInt(hero.getAttribute('data-server-ms'), 10) || Date.now();
    var isToday  = hero.getAttribute('data-is-today') === '1';
    var offsetMs = serverMs - Date.now();
    var timings  = {};
    try { timings = JSON.parse(hero.getAttribute('data-timings') || '{}'); } catch (e) {}

    var WIB_OFFSET_MS = 7 * 60 * 60 * 1000;
    var PRAYERS = [
        { key: 'subuh',   nama: 'Subuh' },
        { key: 'dzuhur',  nama: 'Dzuhur' },
        { key: 'ashar',   nama: 'Ashar' },
        { key: 'maghrib', nama: 'Maghrib' },
        { key: 'isya',    nama: 'Isya' }
    ];

    function pad2(n) { return n < 10 ? '0' + n : String(n); }
    function toSec(hhmm) {
        var p = String(hhmm || '00:00').split(':');
        return ((parseInt(p[0], 10) || 0) * 3600) + ((parseInt(p[1], 10) || 0) * 60);
    }
    function sisaTeks(sec) {
        if (sec <= 0) return 'Sekarang';
        var h = Math.floor(sec / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;
        if (h > 0) return m > 0 ? (h + ' jam ' + m + ' menit lagi') : (h + ' jam lagi');
        if (m > 0) return m + ' menit lagi';
        return s + ' detik lagi';
    }

    function updateHero() {
        var wib = new Date(Date.now() + offsetMs + WIB_OFFSET_MS);
        var h = wib.getUTCHours();
        var m = wib.getUTCMinutes();
        var s = wib.getUTCSeconds();

        if (clockEl) {
            clockEl.textContent = pad2(h) + ':' + pad2(m) + ':' + pad2(s);
        }

        if (!isToday) return;

        var nowSec = (h * 3600) + (m * 60) + s;
        var next = null;
        var diff = 0;

        for (var i = 0; i < PRAYERS.length; i++) {
            var pr = PRAYERS[i];
            var t = timings[pr.key];
            if (!t) continue;
            var sec = toSec(t);
            if (sec > nowSec) {
                next = { key: pr.key, nama: pr.nama, waktu: t, besok: false };
                diff = sec - nowSec;
                break;
            }
        }
        if (!next) {
            var subuh = timings.subuh || '04:20';
            next = { key: 'subuh', nama: 'Subuh', waktu: subuh, besok: true };
            diff = (86400 - nowSec) + toSec(subuh);
        }

        var labelBesok = next.besok ? ' Besok' : '';
        if (nameEl) nameEl.textContent = next.nama + labelBesok;
        if (timeEl) timeEl.textContent = next.waktu;
        if (timerEl) {
            timerEl.textContent = '-' + pad2(Math.floor(diff / 3600)) + ':' +
                pad2(Math.floor((diff % 3600) / 60)) + ':' + pad2(diff % 60);
        }
        if (textEl) {
            textEl.textContent = 'Sholat Berikutnya: ' + next.nama + labelBesok +
                ' - ' + next.waktu + ' (' + sisaTeks(diff) + ')';
        }

        if (items && items.length) {
            items.forEach(function (it) {
                var k = it.getAttribute('data-prayer-key');
                var isWajib = it.getAttribute('data-is-wajib') === '1';
                var isNext = (k === next.key);
                var lEl = it.querySelector('.js-hero-prayer-label');
                var tEl = it.querySelector('.js-hero-prayer-time');

                it.className = 'js-hero-prayer-item last:col-span-2 sm:last:col-span-1 rounded-xl px-3.5 py-2 flex lg:flex-row flex-col items-center justify-between transition ' + (
                    isNext
                        ? 'bg-amber-400 text-slate-950 shadow-lg shadow-amber-400/30'
                        : (isWajib
                            ? 'bg-white/5 text-white hover:bg-white/10 border border-white/10'
                            : 'bg-white/[0.03] text-slate-300 border border-dashed border-white/10')
                );
                if (lEl) {
                    lEl.className = 'js-hero-prayer-label text-[10px] font-bold uppercase tracking-wider ' + (
                        isNext ? 'text-slate-900' : (isWajib ? 'text-slate-300' : 'text-slate-400')
                    );
                }
                if (tEl) {
                    tEl.className = 'js-hero-prayer-time font-mono text-lg font-extrabold ' + (
                        isNext ? 'text-slate-950' : (isWajib ? 'text-amber-400' : 'text-slate-200')
                    );
                }
            });
        }
    }

    updateHero();
    setInterval(updateHero, 1000);
})();
</script>
