<?php
// File ini untuk komponen Grafik Kehadiran (Tren Kehadiran Area Line Chart + Status Hari Ini Donut Chart)
// Modular, 100% berbasis SVG + Vanilla JS (tetap tampil tajam meski XAMPP offline tanpa internet) dan membaca data nyata dari MySQL.

date_default_timezone_set('Asia/Jakarta');

if (!isset($pdo) || !function_exists('e')) {
    $gkRoot = dirname(__DIR__);
    require_once $gkRoot . '/config/koneksi.php';
    require_once $gkRoot . '/config/function.php';
}

// Wajib login & larang akses langsung ke file komponen lewat URL browser
if (empty($_SESSION['user']['id']) || !isset($currentUser)) {
    $currentUser = requireLogin();
}
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath((string)$_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    exit('Akses langsung ke file komponen tidak diizinkan.');
}

$gkUser         = $currentUser;
$gkIsAdminKades = in_array($gkUser['role'], ['admin', 'kepala_desa'], true);
$gkToday        = date('Y-m-d');
$gkStart30      = date('Y-m-d', strtotime('-29 days'));

$gkBulanSingkat = [
    1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];
$gkBulanPenuh = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$gkFormatShort = static function (string $ymd) use ($gkBulanSingkat): string {
    $ts = strtotime($ymd);
    return (int)date('j', $ts) . ' ' . $gkBulanSingkat[(int)date('n', $ts)];
};
$gkFormatLong = static function (string $ymd) use ($gkBulanPenuh): string {
    $ts = strtotime($ymd);
    return (int)date('j', $ts) . ' ' . $gkBulanPenuh[(int)date('n', $ts)] . ' ' . date('Y', $ts);
};

$gkSeries30     = [];
$gkDonutTitle   = 'Status Hari Ini';
$gkDonutSub     = 'Distribusi status • ' . $gkFormatLong($gkToday);
$gkCenterNum    = 0;
$gkCenterLabel  = 'PEGAWAI';
$gkSegments     = [];
$gkTrendTitle   = 'Tren Kehadiran';
$gkTrendSub     = 'Persentase pegawai yang hadir, termasuk terlambat';

if ($gkIsAdminKades) {
    $gkTotalPegawai = (int)$pdo->query('SELECT COUNT(*) FROM pegawai WHERE status_aktif = 1')->fetchColumn();

    // Ambil rekap kehadiran harian 30 hari terakhir dalam 1 query
    $stmtTrend = $pdo->prepare(
        "SELECT a.tanggal,
                COUNT(DISTINCT CASE WHEN a.status_kehadiran IN ('TEPAT_WAKTU', 'TERLAMBAT') THEN a.pegawai_id END) AS hadir,
                COUNT(DISTINCT CASE WHEN a.status_kehadiran = 'TEPAT_WAKTU' THEN a.pegawai_id END) AS tepat_waktu,
                COUNT(DISTINCT CASE WHEN a.status_kehadiran = 'TERLAMBAT' THEN a.pegawai_id END) AS terlambat,
                COUNT(DISTINCT CASE WHEN a.status_kehadiran IN ('IZIN', 'SAKIT', 'CUTI') THEN a.pegawai_id END) AS izin_cuti
         FROM absensi a
         JOIN pegawai p ON p.id = a.pegawai_id AND p.status_aktif = 1
         WHERE a.tanggal BETWEEN :mulai AND :sampai
         GROUP BY a.tanggal"
    );
    $stmtTrend->execute([':mulai' => $gkStart30, ':sampai' => $gkToday]);
    $gkByDate = [];
    foreach ($stmtTrend->fetchAll() as $row) {
        $gkByDate[$row['tanggal']] = $row;
    }

    for ($i = 29; $i >= 0; $i--) {
        $d     = date('Y-m-d', strtotime("-{$i} days"));
        $hadir = (int)($gkByDate[$d]['hadir'] ?? 0);
        $tepat = (int)($gkByDate[$d]['tepat_waktu'] ?? 0);
        $telat = (int)($gkByDate[$d]['terlambat'] ?? 0);
        $pct   = $gkTotalPegawai > 0 ? min(100, (int)round(($hadir / $gkTotalPegawai) * 100)) : 0;

        $gkSeries30[] = [
            'date'        => $d,
            'label'       => $gkFormatShort($d),
            'full_date'   => $gkFormatLong($d),
            'pct'         => $pct,
            'hadir'       => $hadir,
            'total'       => $gkTotalPegawai,
            'tepat_waktu' => $tepat,
            'terlambat'   => $telat,
            'is_today'    => ($d === $gkToday),
        ];
    }

    // Distribusi Status Hari Ini (tidak double-count antara absensi sah & pengajuan manual pending)
    $gkTepatToday = (int)($gkByDate[$gkToday]['tepat_waktu'] ?? 0);
    $gkTelatToday = (int)($gkByDate[$gkToday]['terlambat'] ?? 0);
    $gkIzinToday  = (int)($gkByDate[$gkToday]['izin_cuti'] ?? 0);

    $stmtPendingToday = $pdo->prepare(
        "SELECT COUNT(DISTINCT am.pegawai_id)
         FROM absensi_manual am
         JOIN pegawai p ON p.id = am.pegawai_id AND p.status_aktif = 1
         LEFT JOIN absensi a ON a.pegawai_id = am.pegawai_id AND a.tanggal = :tgl1
         WHERE am.tanggal = :tgl2 AND am.status_approval = 'MENUNGGU' AND a.id IS NULL"
    );
    $stmtPendingToday->execute([':tgl1' => $gkToday, ':tgl2' => $gkToday]);
    $gkPendingToday = (int)$stmtPendingToday->fetchColumn();

    $gkAlpaToday = max(0, $gkTotalPegawai - $gkTepatToday - $gkTelatToday - $gkIzinToday - $gkPendingToday);

    $gkCenterNum   = $gkTotalPegawai;
    $gkCenterLabel = 'PEGAWAI';
    $gkSegments    = [
        ['label' => 'Tepat waktu',     'value' => $gkTepatToday,   'color' => '#15803d', 'dot' => 'bg-emerald-700'],
        ['label' => 'Terlambat',       'value' => $gkTelatToday,   'color' => '#d97706', 'dot' => 'bg-amber-600'],
        ['label' => 'Izin / Sakit / Cuti', 'value' => $gkIzinToday, 'color' => '#0d9488', 'dot' => 'bg-teal-600'],
        ['label' => 'Pending Manual',  'value' => $gkPendingToday, 'color' => '#3b82f6', 'dot' => 'bg-blue-500'],
        ['label' => 'Belum hadir',     'value' => $gkAlpaToday,    'color' => '#dc2626', 'dot' => 'bg-rose-600'],
    ];
} else {
    // Tampilan pribadi untuk Pegawai Desa
    $gkPid = (int)($gkUser['id'] ?? 0);
    $gkTrendTitle = 'Tren Kehadiran Saya';
    $gkTrendSub   = 'Riwayat kehadiran harian Anda dalam 7–30 hari terakhir';
    $gkDonutTitle = 'Status Bulan Ini';
    $gkDonutSub   = 'Distribusi absensi • ' . $gkBulanPenuh[(int)date('n')] . ' ' . date('Y');

    $stmtMy30 = $pdo->prepare(
        'SELECT tanggal, jam_masuk, status_kehadiran, metode
         FROM absensi
         WHERE pegawai_id = :pid AND tanggal BETWEEN :mulai AND :sampai'
    );
    $stmtMy30->execute([':pid' => $gkPid, ':mulai' => $gkStart30, ':sampai' => $gkToday]);
    $gkMyMap = [];
    foreach ($stmtMy30->fetchAll() as $r) {
        $gkMyMap[$r['tanggal']] = $r;
    }

    for ($i = 29; $i >= 0; $i--) {
        $d     = date('Y-m-d', strtotime("-{$i} days"));
        $row   = $gkMyMap[$d] ?? null;
        $hadir = ($row && in_array($row['status_kehadiran'], ['TEPAT_WAKTU', 'TERLAMBAT'], true)) ? 1 : 0;
        $tepat = ($row && $row['status_kehadiran'] === 'TEPAT_WAKTU') ? 1 : 0;
        $telat = ($row && $row['status_kehadiran'] === 'TERLAMBAT') ? 1 : 0;

        $gkSeries30[] = [
            'date'        => $d,
            'label'       => $gkFormatShort($d),
            'full_date'   => $gkFormatLong($d),
            'pct'         => $hadir ? 100 : 0,
            'hadir'       => $hadir,
            'total'       => 1,
            'tepat_waktu' => $tepat,
            'terlambat'   => $telat,
            'is_today'    => ($d === $gkToday),
        ];
    }

    $gkMonthPrefix = date('Y-m') . '%';
    $stmtMyMon = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN status_kehadiran = 'TEPAT_WAKTU' THEN 1 ELSE 0 END) AS tepat,
            SUM(CASE WHEN status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS telat,
            SUM(CASE WHEN metode = 'MANUAL' THEN 1 ELSE 0 END) AS manual_acc
         FROM absensi
         WHERE pegawai_id = :pid AND tanggal LIKE :bln"
    );
    $stmtMyMon->execute([':pid' => $gkPid, ':bln' => $gkMonthPrefix]);
    $monRow = $stmtMyMon->fetch() ?: [];

    $stmtMyPend = $pdo->prepare("SELECT COUNT(*) FROM absensi_manual WHERE pegawai_id = :pid AND tanggal LIKE :bln AND status_approval = 'MENUNGGU'");
    $stmtMyPend->execute([':pid' => $gkPid, ':bln' => $gkMonthPrefix]);

    $myTepat   = (int)($monRow['tepat'] ?? 0);
    $myTelat   = (int)($monRow['telat'] ?? 0);
    $myPending = (int)$stmtMyPend->fetchColumn();

    $gkCenterNum   = $myTepat + $myTelat;
    $gkCenterLabel = 'HARI HADIR';
    $gkSegments    = [
        ['label' => 'Tepat waktu',  'value' => $myTepat,   'color' => '#15803d', 'dot' => 'bg-emerald-700'],
        ['label' => 'Terlambat',    'value' => $myTelat,   'color' => '#d97706', 'dot' => 'bg-amber-600'],
        ['label' => 'Menunggu ACC', 'value' => $myPending, 'color' => '#3b82f6', 'dot' => 'bg-blue-500'],
    ];
}

// Hitung segmen SVG Donut Ring (radius = 48, keliling = 2 * pi * 48 = 301.59)
$gkDonutRadius = 48;
$gkDonutCirc   = 2 * M_PI * $gkDonutRadius;
$gkDonutSum    = 0;
foreach ($gkSegments as $seg) {
    $gkDonutSum += (int)$seg['value'];
}
$gkDonutArcs   = [];
$gkAccOffset   = 0.0;
$gkActiveCount = 0;
foreach ($gkSegments as $seg) {
    if ((int)$seg['value'] > 0) {
        $gkActiveCount++;
    }
}
$gkGap = $gkActiveCount > 1 ? 3.5 : 0.0;

if ($gkDonutSum > 0) {
    foreach ($gkSegments as $seg) {
        $val = (int)$seg['value'];
        if ($val <= 0) {
            continue;
        }
        $rawLen = ($val / $gkDonutSum) * $gkDonutCirc;
        $len    = max(2.0, $rawLen - $gkGap);
        $gkDonutArcs[] = [
            'color'  => $seg['color'],
            'label'  => $seg['label'],
            'value'  => $val,
            'len'    => round($len, 2),
            'offset' => round(-$gkAccOffset, 2),
        ];
        $gkAccOffset += $rawLen;
    }
}

$gkChartPayload = htmlspecialchars(json_encode($gkSeries30, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
?>

<!-- Komponen Grafik Kehadiran (Tren Kehadiran + Status Hari Ini) -->
<div class="mb-6 grid grid-cols-1 lg:grid-cols-12 gap-5 siabdes-grafik-wrapper" data-trend-series="<?= $gkChartPayload ?>">
    <!-- Kiri (8 kolom): Grafik Area Tren Kehadiran -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <h4 class="text-lg font-extrabold text-slate-800"><?= e($gkTrendTitle) ?></h4>
                <p class="text-sm text-slate-600 mt-0.5"><?= e($gkTrendSub) ?></p>
            </div>
            <div class="flex items-center gap-2">
                <select id="gk-range-select"
                        aria-label="Pilih rentang hari tren kehadiran"
                        class="px-3.5 py-2 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 text-sm font-semibold text-slate-700 outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                    <option value="7" selected>7 Hari Terakhir</option>
                    <option value="14">14 Hari Terakhir</option>
                    <option value="30">30 Hari Terakhir</option>
                </select>
            </div>
        </div>

        <!-- Area SVG Interaktif -->
        <div class="relative w-full">
            <svg id="gk-trend-svg" viewBox="0 0 680 230" class="w-full h-48 sm:h-60 overflow-visible select-none" role="img" aria-label="Grafik Tren Kehadiran"></svg>

            <!-- Tooltip Mengambang saat Hover -->
            <div id="gk-trend-tooltip"
                 class="pointer-events-none hidden absolute z-20 px-3 py-2 rounded-xl bg-slate-900/95 text-white text-[11px] shadow-xl border border-white/10 min-w-[165px]">
            </div>
        </div>
    </div>

    <!-- Kanan (4 kolom): Donut Chart Status Hari Ini -->
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
        <div>
            <h4 class="text-lg font-extrabold text-slate-800"><?= e($gkDonutTitle) ?></h4>
            <p class="text-sm text-slate-600 mt-0.5"><?= e($gkDonutSub) ?></p>
        </div>

        <div class="my-4 flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center justify-center gap-5">
            <!-- SVG Donut Ring -->
            <div class="relative h-40 w-40 shrink-0">
                <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" role="img" aria-label="Grafik Distribusi Status Kehadiran">
                    <!-- Track latar belakang -->
                    <circle cx="60" cy="60" r="<?= $gkDonutRadius ?>" fill="none" stroke="#f1f5f9" stroke-width="13" />
                    <?php foreach ($gkDonutArcs as $arc): ?>
                        <circle cx="60" cy="60" r="<?= $gkDonutRadius ?>"
                                fill="none"
                                stroke="<?= e($arc['color']) ?>"
                                stroke-width="13"
                                stroke-dasharray="<?= $arc['len'] ?> <?= round($gkDonutCirc, 2) ?>"
                                stroke-dashoffset="<?= $arc['offset'] ?>"
                                stroke-linecap="butt">
                            <title><?= e($arc['label']) ?>: <?= (int)$arc['value'] ?></title>
                        </circle>
                    <?php endforeach; ?>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
                    <span class="text-3xl font-extrabold text-slate-800 leading-none"><?= (int)$gkCenterNum ?></span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mt-1"><?= e($gkCenterLabel) ?></span>
                </div>
            </div>

            <!-- Legenda Samping dengan Angka Rata Kanan -->
            <div class="w-full space-y-2.5 text-sm">
                <?php foreach ($gkSegments as $seg): ?>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="h-3 w-3 rounded-full shrink-0 <?= e($seg['dot']) ?>"></span>
                            <span class="text-slate-700 font-medium truncate"><?= e($seg['label']) ?></span>
                        </div>
                        <span class="font-mono text-base font-extrabold text-slate-800"><?= str_pad((string)(int)$seg['value'], 2, '0', STR_PAD_LEFT) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span>Data realtime MySQL</span>
            <?php if ($gkIsAdminKades): ?>
                <a href="<?= e(url('laporan/laporan.php')) ?>" class="font-semibold text-emerald-700 hover:underline">Buka Laporan &rarr;</a>
            <?php else: ?>
                <a href="<?= e(url('pages/absen.php')) ?>" class="font-semibold text-emerald-700 hover:underline">Riwayat Saya &rarr;</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__siabdesGrafikInit) return;
    window.__siabdesGrafikInit = true;

    function initGrafik() {
        var wrap = document.querySelector('.siabdes-grafik-wrapper');
        var svg  = document.getElementById('gk-trend-svg');
        var sel  = document.getElementById('gk-range-select');
        var tip  = document.getElementById('gk-trend-tooltip');
        if (!wrap || !svg) return;

        var allData = [];
        try {
            allData = JSON.parse(wrap.getAttribute('data-trend-series') || '[]');
        } catch (e) {
            return;
        }
        if (!allData.length) return;

        var W = 680, H = 230;
        var padL = 44, padR = 20, padT = 18, padB = 34;
        var plotW = W - padL - padR;
        var plotH = H - padT - padB;

        function render(daysCount) {
            var slice = allData.slice(-daysCount);
            var n = slice.length;
            if (!n) return;

            var ns = 'http://www.w3.org/2000/svg';
            svg.innerHTML = '';

            // Defs gradient hijau zamrud halus di bawah kurva
            var defs = document.createElementNS(ns, 'defs');
            var grad = document.createElementNS(ns, 'linearGradient');
            grad.setAttribute('id', 'gkAreaGrad');
            grad.setAttribute('x1', '0');
            grad.setAttribute('y1', '0');
            grad.setAttribute('x2', '0');
            grad.setAttribute('y2', '1');

            var st1 = document.createElementNS(ns, 'stop');
            st1.setAttribute('offset', '0%');
            st1.setAttribute('stop-color', '#15803d');
            st1.setAttribute('stop-opacity', '0.22');

            var st2 = document.createElementNS(ns, 'stop');
            st2.setAttribute('offset', '100%');
            st2.setAttribute('stop-color', '#15803d');
            st2.setAttribute('stop-opacity', '0.02');

            grad.appendChild(st1);
            grad.appendChild(st2);
            defs.appendChild(grad);
            svg.appendChild(defs);

            // Garis grid horizontal 0%, 25%, 50%, 75%, 100%
            [0, 25, 50, 75, 100].forEach(function (val) {
                var y = padT + plotH - (val / 100) * plotH;
                var line = document.createElementNS(ns, 'line');
                line.setAttribute('x1', padL);
                line.setAttribute('x2', W - padR);
                line.setAttribute('y1', y);
                line.setAttribute('y2', y);
                line.setAttribute('stroke', val === 0 ? '#e2e8f0' : '#f1f5f9');
                line.setAttribute('stroke-width', '1');
                if (val > 0) line.setAttribute('stroke-dasharray', '3 3');
                svg.appendChild(line);

                var lbl = document.createElementNS(ns, 'text');
                lbl.setAttribute('x', padL - 10);
                lbl.setAttribute('y', y + 4);
                lbl.setAttribute('text-anchor', 'end');
                lbl.setAttribute('fill', '#94a3b8');
                lbl.setAttribute('font-size', '11');
                lbl.textContent = val + '%';
                svg.appendChild(lbl);
            });

            // Hitung koordinat titik
            var pts = slice.map(function (d, idx) {
                var x = n === 1 ? padL + plotW / 2 : padL + (idx / (n - 1)) * plotW;
                var y = padT + plotH - (d.pct / 100) * plotH;
                return { x: x, y: y, data: d, idx: idx };
            });

            // Area bawah garis
            var areaD = 'M ' + pts[0].x + ' ' + (padT + plotH);
            pts.forEach(function (p) { areaD += ' L ' + p.x + ' ' + p.y; });
            areaD += ' L ' + pts[pts.length - 1].x + ' ' + (padT + plotH) + ' Z';

            var areaPath = document.createElementNS(ns, 'path');
            areaPath.setAttribute('d', areaD);
            areaPath.setAttribute('fill', 'url(#gkAreaGrad)');
            svg.appendChild(areaPath);

            // Garis utama hijau
            var lineD = pts.map(function (p, i) {
                return (i === 0 ? 'M ' : 'L ') + p.x + ' ' + p.y;
            }).join(' ');

            var strokePath = document.createElementNS(ns, 'path');
            strokePath.setAttribute('d', lineD);
            strokePath.setAttribute('fill', 'none');
            strokePath.setAttribute('stroke', '#15803d');
            strokePath.setAttribute('stroke-width', '2.5');
            strokePath.setAttribute('stroke-linejoin', 'round');
            strokePath.setAttribute('stroke-linecap', 'round');
            svg.appendChild(strokePath);

            // Label sumbu X (tampil rapi agar tidak bertumpuk saat 14/30 hari)
            var step = daysCount <= 7 ? 1 : (daysCount <= 14 ? 2 : 5);
            pts.forEach(function (p) {
                var showLabel = (p.idx % step === 0) || (p.idx === n - 1);
                if (showLabel) {
                    var tx = document.createElementNS(ns, 'text');
                    tx.setAttribute('x', p.x);
                    tx.setAttribute('y', H - 10);
                    tx.setAttribute('text-anchor', 'middle');
                    tx.setAttribute('fill', p.data.is_today ? '#15803d' : '#64748b');
                    tx.setAttribute('font-size', '11');
                    if (p.data.is_today) tx.setAttribute('font-weight', '700');
                    tx.textContent = p.data.label;
                    svg.appendChild(tx);
                }

                // Titik data (putih berbingkai hijau, titik hari ini hijau solid)
                var dot = document.createElementNS(ns, 'circle');
                dot.setAttribute('cx', p.x);
                dot.setAttribute('cy', p.y);
                dot.setAttribute('r', p.data.is_today ? '5.5' : (daysCount <= 14 ? '4' : '3'));
                dot.setAttribute('fill', p.data.is_today ? '#15803d' : '#ffffff');
                dot.setAttribute('stroke', '#15803d');
                dot.setAttribute('stroke-width', '2.2');
                svg.appendChild(dot);

                // Area target hover/tap transparan yang lebar agar mudah disentuh jari di HP maupun kursor laptop
                var hit = document.createElementNS(ns, 'circle');
                hit.setAttribute('cx', p.x);
                hit.setAttribute('cy', p.y);
                hit.setAttribute('r', '18');
                hit.setAttribute('fill', 'transparent');
                hit.style.cursor = 'pointer';

                function showTip() {
                    dot.setAttribute('r', '6.5');
                    if (!tip) return;
                    var d = p.data;
                    tip.textContent = '';

                    var row1 = document.createElement('div');
                    row1.className = 'font-bold text-amber-300';
                    row1.textContent = String(d.full_date || '');

                    var row2 = document.createElement('div');
                    row2.className = 'mt-1 text-white font-semibold';
                    row2.textContent = 'Kehadiran: ' + Number(d.pct || 0) + '% (' + Number(d.hadir || 0) + '/' + Number(d.total || 0) + ')';

                    var row3 = document.createElement('div');
                    row3.className = 'text-slate-300 mt-0.5';
                    row3.textContent = 'Tepat waktu: ' + Number(d.tepat_waktu || 0) + ' • Telat: ' + Number(d.terlambat || 0);

                    tip.appendChild(row1);
                    tip.appendChild(row2);
                    tip.appendChild(row3);
                    tip.classList.remove('hidden');

                    var rect = svg.getBoundingClientRect();
                    var leftPx = (p.x / W) * rect.width;
                    var topPx  = (p.y / H) * rect.height;
                    var tipW   = tip.offsetWidth || 170;
                    var clampedLeft = Math.max(8, Math.min(rect.width - tipW - 8, leftPx - tipW / 2));
                    tip.style.left = clampedLeft + 'px';
                    tip.style.top  = Math.max(0, topPx - 68) + 'px';
                }

                function hideTip() {
                    dot.setAttribute('r', p.data.is_today ? '5.5' : (daysCount <= 14 ? '4' : '3'));
                    if (tip) tip.classList.add('hidden');
                }

                hit.addEventListener('mouseenter', showTip);
                hit.addEventListener('click', showTip);
                hit.addEventListener('touchstart', showTip, { passive: true });
                hit.addEventListener('mouseleave', hideTip);

                svg.appendChild(hit);
            });
        }

        render(parseInt(sel ? sel.value : '7', 10) || 7);

        if (sel) {
            sel.addEventListener('change', function () {
                render(parseInt(sel.value, 10) || 7);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGrafik);
    } else {
        initGrafik();
    }
})();
</script>
