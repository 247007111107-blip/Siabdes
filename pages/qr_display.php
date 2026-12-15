<?php
// Halaman Display QR Code Dinamis Kantor Desa (dapat dijalankan dalam mode normal atau mode Layar Kiosk ?kiosk=1)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
ensureQrSchema($pdo);

$jadwal  = getJadwalKerja($pdo);
$isKiosk = isset($_GET['kiosk']) && $_GET['kiosk'] === '1';

$pageTitle  = 'Display QR Code Kantor';
$activeMenu = 'qr_display';

if (!$isKiosk) {
    require_once __DIR__ . '/layout_header.php';
    include __DIR__ . '/../components/jam.php';
} else {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Display QR Kiosk | <?= e(APP_FULL_NAME) ?></title>
        <link rel="icon" type="image/png" href="<?= e(url(APP_LOGO)) ?>">
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    </head>
    <body class="bg-emerald-950 text-white min-h-screen p-6">
    <div class="max-w-5xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa" class="h-12 w-12 object-contain">
                <div>
                    <h1 class="text-xl font-extrabold tracking-wide"><?= e(KOP_PEMERINTAH) ?></h1>
                    <p class="text-xs text-emerald-300">Kiosk Absensi QR Code &bull; <?= e(INSTANSI_NAME) ?></p>
                </div>
            </div>
            <a href="<?= e(url('pages/qr_display.php')) ?>" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold">
                Keluar Mode Kiosk
            </a>
        </div>
    <?php
}
?>

<div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
    <!-- Panel QR Code Dinamis -->
    <div class="lg:col-span-3 bg-white text-slate-800 rounded-2xl shadow-sm border border-slate-200 p-6 flex flex-col items-center text-center">
        <div class="w-full flex flex-wrap items-center justify-between gap-2 mb-4">
            <div class="text-left">
                <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[11px] font-bold">QR DINAMIS KANTOR</span>
                <h3 class="text-lg font-extrabold text-slate-800 mt-1">Scan Untuk Absen Masuk / Pulang</h3>
            </div>
            <div class="flex items-center gap-2">
                <?php if (!$isKiosk): ?>
                    <a href="<?= e(url('pages/qr_display.php?kiosk=1')) ?>"
                       class="px-3 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition">
                        Mode Layar Kiosk
                    </a>
                <?php endif; ?>
                <button type="button" onclick="muatQrBaru()"
                        class="px-3 py-1.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    Refresh QR
                </button>
            </div>
        </div>

        <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border-2 border-dashed border-sky-300 flex items-center justify-center min-h-[260px] w-full max-w-[300px]">
            <div id="qr-canvas" class="bg-white p-3 rounded-xl shadow-sm"></div>
        </div>

        <!-- Bar hitung mundur refresh otomatis -->
        <div class="w-full max-w-sm mt-4 space-y-2">
            <div class="flex items-center justify-between text-xs text-slate-600">
                <span>Pembaruan QR otomatis dalam <strong id="qr-countdown" class="text-sky-700">30</strong> detik</span>
                <span class="font-mono text-[11px] text-slate-400" id="qr-token-short">-</span>
            </div>
            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                <div id="qr-progress" class="h-full bg-sky-600 transition-all duration-1000" style="width: 100%;"></div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs">
            <span class="px-3 py-1 rounded-full <?= !empty($jadwal['qr_wajib_gps']) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' ?> font-semibold">
                Validasi GPS: <?= !empty($jadwal['qr_wajib_gps']) ? 'Aktif (Radius ' . (int)$jadwal['radius_meter'] . ' m)' : 'Opsional (Nonaktif)' ?>
            </span>
            <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 font-semibold">
                Jam Kerja: <?= e(substr($jadwal['jam_masuk'], 0, 5)) ?> - <?= e(substr($jadwal['jam_pulang'], 0, 5)) ?> WIB
            </span>
        </div>
    </div>

    <!-- Panel Informasi & Log Scan Hari Ini -->
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white text-slate-800 rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Aktivitas QR Hari Ini</h4>
                    <p class="text-[11px] text-slate-500">Pembaruan otomatis setiap QR berganti.</p>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold">LIVE</span>
            </div>
            <div id="qr-recent-list" class="divide-y divide-slate-200 max-h-80 overflow-y-auto">
                <div class="p-5 text-center text-xs text-slate-500">Memuat aktivitas absensi QR...</div>
            </div>
        </div>

        <div class="bg-sky-50 border border-sky-200 text-sky-950 rounded-2xl p-5 text-xs space-y-2">
            <div class="font-bold text-sm">Panduan Penggunaan QR Code</div>
            <ol class="list-decimal list-inside space-y-1 text-sky-900">
                <li>Buka halaman ini pada layar monitor/tablet di Kantor Desa.</li>
                <li>QR Code diperbarui otomatis setiap <strong>30 detik</strong> (masa berlaku token 60 detik) untuk mencegah titip absen via foto/screenshot.</li>
                <li>Pegawai membuka menu <strong>Absen QR Code</strong> di HP/laptop masing-masing lalu memindai QR ini.</li>
            </ol>
            <div class="pt-1">
                <a href="<?= e(url('pages/qr_absen.php')) ?>" class="inline-block font-bold text-sky-700 hover:underline">
                    Buka Halaman Scanner Pegawai &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/vendor/qrcode.min.js')) ?>"></script>
<script>
(function () {
    const TOKEN_ENDPOINT = <?= json_encode(url('proses/qr_token.php')) ?>;
    const qrContainer = document.getElementById('qr-canvas');
    const countdownEl = document.getElementById('qr-countdown');
    const progressEl = document.getElementById('qr-progress');
    const tokenShortEl = document.getElementById('qr-token-short');
    const recentListEl = document.getElementById('qr-recent-list');

    let remaining = 30;
    let refreshInterval = 30;
    let timerId = null;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function renderRecent(items) {
        if (!recentListEl) return;
        if (!items || items.length === 0) {
            recentListEl.innerHTML = '<div class="p-5 text-center text-xs text-slate-500">Belum ada pegawai absen via QR Code hari ini.</div>';
            return;
        }
        recentListEl.innerHTML = items.map(function (item) {
            const masuk = item.jam_masuk ? item.jam_masuk.slice(0, 5) : '-';
            const pulang = item.jam_pulang ? item.jam_pulang.slice(0, 5) : '-';
            const badge = item.status_kehadiran === 'TERLAMBAT'
                ? '<span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-semibold text-[10px]">Telat</span>'
                : '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold text-[10px]">Tepat</span>';

            return '<div class="p-3.5 flex items-center justify-between gap-2 text-xs">' +
                '<div>' +
                    '<div class="font-bold text-slate-800">' + escapeHtml(item.nama) + '</div>' +
                    '<div class="text-[11px] text-slate-500">' + escapeHtml(item.jabatan) + ' &bull; Masuk: ' + escapeHtml(masuk) + ' | Pulang: ' + escapeHtml(pulang) + '</div>' +
                '</div>' +
                badge +
            '</div>';
        }).join('');
    }

    window.muatQrBaru = function () {
        fetch(TOKEN_ENDPOINT, { cache: 'no-store' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.ok) {
                    qrContainer.innerHTML = '<p class="text-xs text-rose-600 p-4">' + escapeHtml(data.message || 'Gagal memuat QR') + '</p>';
                    return;
                }
                qrContainer.innerHTML = '';
                new QRCode(qrContainer, {
                    text: data.payload,
                    width: 240,
                    height: 240,
                    colorDark: '#0f172a',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                refreshInterval = Number(data.refresh_in || 30);
                remaining = refreshInterval;
                if (tokenShortEl) tokenShortEl.textContent = 'ID: ' + data.token.slice(0, 8) + '...';
                renderRecent(data.recent || []);
                updateCountdownUI();
            })
            .catch(function () {
                qrContainer.innerHTML = '<p class="text-xs text-rose-600 p-4">Gagal terhubung ke server untuk membuat QR Code.</p>';
            });
    };

    function updateCountdownUI() {
        if (countdownEl) countdownEl.textContent = String(remaining);
        if (progressEl) {
            const pct = Math.max(0, Math.round((remaining / refreshInterval) * 100));
            progressEl.style.width = pct + '%';
        }
    }

    muatQrBaru();
    timerId = setInterval(function () {
        remaining -= 1;
        if (remaining <= 0) {
            muatQrBaru();
        } else {
            updateCountdownUI();
        }
    }, 1000);
})();
</script>

<?php
if ($isKiosk) {
    echo '</div></body></html>';
} else {
    require_once __DIR__ . '/layout_footer.php';
}
