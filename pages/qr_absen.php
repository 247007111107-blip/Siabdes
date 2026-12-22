<?php
// Halaman Absen QR Code untuk pegawai (scan kamera langsung, upload gambar QR, atau input kode token + validasi GPS opsional)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureQrSchema($pdo);

$pageTitle  = 'Absen QR Code';
$activeMenu = 'qr_absen';
$jadwal     = getJadwalKerja($pdo);
$hariIni    = date('Y-m-d');
$wajibGps   = !empty($jadwal['qr_wajib_gps']);

$stmtToday = $pdo->prepare('SELECT * FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
$stmtToday->execute([':pid' => $currentUser['id'], ':tgl' => $hariIni]);
$absenToday = $stmtToday->fetch();

// Cek juga apakah pegawai sudah mengajukan Absen Manual MASUK hari ini (MENUNGGU / DISETUJUI) agar tetap bisa QR PULANG
$stmtPendMasuk = $pdo->prepare(
    "SELECT id, waktu_pengajuan FROM absensi_manual
     WHERE pegawai_id = :pid AND tanggal = :tgl AND jenis = 'MASUK' AND status_approval IN ('MENUNGGU', 'DISETUJUI')
     LIMIT 1"
);
$stmtPendMasuk->execute([':pid' => $currentUser['id'], ':tgl' => $hariIni]);
$pendingManualMasuk = $stmtPendMasuk->fetch();

$sudahMasuk            = $absenToday && !empty($absenToday['jam_masuk']);
$sudahAtauPendingMasuk = $sudahMasuk || (bool)$pendingManualMasuk;
$sudahPulang           = $absenToday && !empty($absenToday['jam_pulang']);
$isHariKerjaNow        = isHariKerja($hariIni, $jadwal);
$bisaPulang            = $sudahAtauPendingMasuk && !$sudahPulang;
$defaultJenis          = $bisaPulang ? 'PULANG' : 'MASUK';

require_once __DIR__ . '/layout_header.php';
?>

<?php include __DIR__ . '/../components/jam.php'; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Panel Scanner QR -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 bg-sky-50 border-b border-sky-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sky-950">Scanner Absensi QR Code</h3>
                <p class="text-xs text-sky-800 mt-0.5">
                    Arahkan kamera ke layar <strong>Display QR Code Kantor Desa Neglasari</strong>. Kehadiran langsung tercatat sah dengan metode <strong>QR_CODE</strong>.
                </p>
            </div>
            <span class="px-3 py-1 rounded-full bg-sky-200 text-sky-950 text-xs font-bold">
                <?= e(date('H:i')) ?> WIB
            </span>
        </div>

        <div class="p-6 space-y-5">
            <?php if (!$isHariKerjaNow): ?>
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs">
                    <strong>Hari Libur / Di Luar Hari Kerja:</strong> Hari ini tidak termasuk hari kerja aktif (<?= e(formatHariKerja($jadwal['hari_kerja'])) ?>). Absensi QR Code otomatis ditutup hingga hari kerja berikutnya.
                </div>
            <?php else: ?>
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed">
                    <strong>Datang di atas pukul <?= e(substr($jadwal['jam_masuk'], 0, 5)) ?> WIB (misal pukul 10:00 WIB)?</strong> Anda tetap <strong>BISA</strong> melakukan Absen <strong>MASUK</strong> kapan saja pada hari kerja dan menambahkan keterangan di bawah. Setelah MASUK tercatat, Absen <strong>PULANG</strong> otomatis terbuka.
                </div>
            <?php endif; ?>

            <!-- Status GPS -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-sm font-semibold text-slate-700">
                        Status Lokasi GPS <?= $wajibGps ? '(Wajib)' : '(Opsional)' ?>
                    </label>
                    <?php if ($wajibGps): ?>
                        <button type="button" onclick="muatUlangQrGps()" class="text-xs font-semibold text-emerald-700 hover:underline">
                            Muat Ulang GPS
                        </button>
                    <?php endif; ?>
                </div>
                <div id="gps-status" class="p-4 rounded-xl border bg-sky-50 border-sky-200 text-sky-800 text-sm">
                    Menyiapkan status GPS...
                </div>
            </div>

            <!-- Pilihan Jenis Absensi -->
            <div class="grid grid-cols-2 gap-3">
                <label class="flex items-center gap-2.5 p-3.5 rounded-xl border transition <?= ($sudahMasuk || !$isHariKerjaNow) ? 'bg-slate-50 border-slate-200 opacity-60 cursor-not-allowed' : 'bg-emerald-50/50 border-emerald-300 cursor-pointer' ?>">
                    <input type="radio" name="jenis_qr" value="MASUK" <?= $defaultJenis === 'MASUK' ? 'checked' : '' ?> <?= ($sudahMasuk || !$isHariKerjaNow) ? 'disabled' : '' ?>>
                    <div>
                        <div class="text-sm font-bold text-slate-800">MASUK</div>
                        <div class="text-[11px] text-slate-500">
                            <?php if ($sudahMasuk): ?>
                                Sudah tercatat (<?= e(substr($absenToday['jam_masuk'], 0, 5)) ?> WIB)
                            <?php elseif ($pendingManualMasuk): ?>
                                Manual masuk menunggu ACC (<?= e(substr($pendingManualMasuk['waktu_pengajuan'], 0, 5)) ?>)
                            <?php else: ?>
                                Datang kantor (kapan saja, termasuk &gt; <?= e(substr($jadwal['jam_masuk'], 0, 5)) ?>)
                            <?php endif; ?>
                        </div>
                    </div>
                </label>

                <label class="flex items-center gap-2.5 p-3.5 rounded-xl border transition <?= (!$bisaPulang || !$isHariKerjaNow) ? 'bg-slate-50 border-slate-200 opacity-60 cursor-not-allowed' : 'bg-sky-50/50 border-sky-300 cursor-pointer' ?>">
                    <input type="radio" name="jenis_qr" value="PULANG" <?= $defaultJenis === 'PULANG' ? 'checked' : '' ?> <?= (!$bisaPulang || !$isHariKerjaNow) ? 'disabled' : '' ?>>
                    <div>
                        <div class="text-sm font-bold text-slate-800">PULANG</div>
                        <div class="text-[11px] text-slate-500">
                            <?php if ($sudahPulang): ?>
                                Sudah tercatat (<?= e(substr($absenToday['jam_pulang'], 0, 5)) ?> WIB)
                            <?php elseif (!$sudahAtauPendingMasuk): ?>
                                Lakukan absen MASUK dulu
                            <?php else: ?>
                                Kepulangan kerja
                            <?php endif; ?>
                        </div>
                    </div>
                </label>
            </div>

            <!-- Keterangan Opsional (misalnya jika datang di atas jam 08:00 / pukul 10:00) -->
            <div>
                <label for="qr_keterangan_input" class="block text-xs font-semibold text-slate-700 mb-1">
                    Keterangan Kehadiran / Alasan Datang Siang (Opsional)
                </label>
                <input type="text" id="qr_keterangan_input" maxlength="255"
                       placeholder="Contoh: Datang pukul 10:00 WIB karena mengurus administrasi warga / izin pagi..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Isi jika datang melewati jam masuk (<?= e(substr($jadwal['jam_masuk'], 0, 5)) ?> WIB) atau perlu catatan tambahan pada rekap absensi.</p>
            </div>

            <!-- Hasil Scan Realtime -->
            <div id="qr-result-box" class="hidden p-4 rounded-xl border text-sm"></div>

            <!-- Area Kamera Scanner -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-semibold text-slate-700">Kamera Pemindai QR</span>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="btn-start-scan" onclick="startCameraScanner()"
                                class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm transition">
                            Mulai Kamera Scan
                        </button>
                        <button type="button" id="btn-stop-scan" onclick="stopCameraScanner()" class="hidden px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition">
                            Hentikan Kamera
                        </button>
                        <label class="px-4 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition">
                            Scan dari Gambar QR
                            <input type="file" id="qr-file-input" accept="image/*" class="hidden">
                        </label>
                    </div>
                </div>
                <div id="qr-reader" class="rounded-2xl overflow-hidden border border-slate-200 bg-slate-900/5 min-h-[240px] flex items-center justify-center text-xs text-slate-500">
                    Klik <strong>Mulai Kamera Scan</strong> atau pilih gambar QR untuk memindai.
                </div>
            </div>

            <!-- Input Token Manual Fallback -->
            <form id="form-qr-manual" action="<?= e(url('proses/qr_absen_simpan.php')) ?>" method="POST" class="pt-4 border-t border-slate-200 space-y-3">
                <input type="hidden" name="csrf_token" id="qr-csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" id="latitude" name="latitude" value="">
                <input type="hidden" id="longitude" name="longitude" value="">
                <input type="hidden" id="jenis_hidden" name="jenis" value="<?= e($defaultJenis) ?>">
                <input type="hidden" id="keterangan_hidden" name="keterangan" value="">

                <label class="block text-xs font-semibold text-slate-600">Atau masukkan kode/payload QR secara manual (opsional):</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" id="qr_payload_input" name="qr_payload" placeholder="Tempel payload atau ID token QR..."
                           class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-mono focus:ring-2 focus:ring-sky-500 outline-none">
                    <button type="submit" id="btn-submit-qr-manual"
                            class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:bg-slate-300 text-white text-xs font-bold transition">
                        Kirim Absen QR
                    </button>
                </div>
                <div class="text-[11px] text-slate-500">Jarak terdeteksi: <strong id="gps-jarak-text">-</strong></div>
            </form>
        </div>
    </div>

    <!-- Panel Status Hari Ini -->
    <div class="space-y-4">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 space-y-3">
            <h4 class="text-sm font-bold text-slate-800">Status Kehadiran Hari Ini</h4>
            <div class="text-xs text-slate-500"><?= e(formatTanggalIndo($hariIni)) ?></div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Jam Masuk</span>
                    <strong class="font-mono text-slate-800"><?= ($absenToday && $absenToday['jam_masuk']) ? e(substr($absenToday['jam_masuk'], 0, 5)) . ' WIB' : '-' ?></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jam Pulang</span>
                    <strong class="font-mono text-slate-800"><?= ($absenToday && $absenToday['jam_pulang']) ? e(substr($absenToday['jam_pulang'], 0, 5)) . ' WIB' : '-' ?></strong>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-500">Metode</span>
                    <?php if ($absenToday): ?>
                        <?php $info = infoMetodeAbsensi($absenToday['metode']); ?>
                        <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold <?= $info['badgeClass'] ?>"><?= e($info['label']) ?></span>
                    <?php else: ?>
                        <span class="text-slate-400">Belum Absen</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 text-xs text-amber-900 space-y-2">
            <div class="font-bold text-sm">Catatan Keamanan QR</div>
            <ul class="list-disc list-inside space-y-1">
                <li>Token QR hanya berlaku 60 detik dan berganti otomatis di layar Kantor Desa.</li>
                <li>Absen QR langsung tercatat sah tanpa perlu persetujuan manual Admin.</li>
                <?php if ($wajibGps): ?>
                    <li>Perangkat wajib berada dalam radius <strong><?= (int)$jadwal['radius_meter'] ?> meter</strong> dari Kantor Desa.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/gps_camera.js')) ?>"></script>
<script src="<?= e(url('assets/js/vendor/html5-qrcode.min.js')) ?>"></script>
<script>
(function () {
    const SUBMIT_URL = <?= json_encode(url('proses/qr_absen_simpan.php')) ?>;
    const KANTOR_LAT = <?= (float)$jadwal['latitude_kantor'] ?>;
    const KANTOR_LON = <?= (float)$jadwal['longitude_kantor'] ?>;
    const MAX_RADIUS = <?= (int)$jadwal['radius_meter'] ?>;
    const WAJIB_GPS = <?= $wajibGps ? 'true' : 'false' ?>;

    let gpsOk = !WAJIB_GPS;
    let qrScanner = null;
    let isSubmitting = false;

    function getSelectedJenis() {
        const checked = document.querySelector('input[name="jenis_qr"]:checked');
        return checked ? checked.value : document.getElementById('jenis_hidden').value;
    }

    document.querySelectorAll('input[name="jenis_qr"]').forEach(function (el) {
        el.addEventListener('change', function () {
            document.getElementById('jenis_hidden').value = this.value;
        });
    });

    window.muatUlangQrGps = function () {
        initQrGPS(KANTOR_LAT, KANTOR_LON, MAX_RADIUS, WAJIB_GPS, function (valid) {
            gpsOk = valid;
        });
    };

    function showResult(ok, msg) {
        const box = document.getElementById('qr-result-box');
        box.classList.remove('hidden');
        box.className = 'p-4 rounded-xl border text-sm ' + (ok
            ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-semibold'
            : 'bg-rose-50 border-rose-300 text-rose-900');
        box.textContent = msg;
    }

    function submitQrPayload(decodedText) {
        if (isSubmitting) return;
        if (WAJIB_GPS && !gpsOk) {
            showResult(false, 'Lokasi GPS belum valid di dalam radius Kantor Desa. Muat ulang GPS terlebih dahulu.');
            return;
        }
        isSubmitting = true;
        const formData = new FormData();
        formData.append('ajax', '1');
        formData.append('csrf_token', document.getElementById('qr-csrf').value);
        formData.append('qr_payload', decodedText);
        formData.append('jenis', getSelectedJenis());
        formData.append('keterangan', (document.getElementById('qr_keterangan_input')?.value || '').trim());
        formData.append('latitude', document.getElementById('latitude').value);
        formData.append('longitude', document.getElementById('longitude').value);

        fetch(SUBMIT_URL, { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                showResult(Boolean(data.ok), data.message || 'Selesai.');
                if (data.ok) {
                    stopCameraScanner();
                    setTimeout(function () { window.location.reload(); }, 1200);
                }
            })
            .catch(function () {
                showResult(false, 'Gagal mengirim data absensi ke server.');
            })
            .finally(function () {
                isSubmitting = false;
            });
    }

    window.startCameraScanner = function () {
        if (typeof Html5Qrcode === 'undefined') {
            showResult(false, 'Library scanner QR gagal dimuat.');
            return;
        }
        if (!qrScanner) {
            qrScanner = new Html5Qrcode('qr-reader');
        }
        document.getElementById('btn-start-scan').classList.add('hidden');
        document.getElementById('btn-stop-scan').classList.remove('hidden');

        qrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 230, height: 230 } },
            function (decodedText) {
                submitQrPayload(decodedText);
            },
            function () {}
        ).catch(function (err) {
            showResult(false, 'Tidak dapat mengakses kamera (' + err + '). Anda dapat menggunakan opsi Scan dari Gambar QR atau input token manual.');
            document.getElementById('btn-start-scan').classList.remove('hidden');
            document.getElementById('btn-stop-scan').classList.add('hidden');
        });
    };

    window.stopCameraScanner = function () {
        if (qrScanner && qrScanner.isScanning) {
            qrScanner.stop().catch(function () {});
        }
        document.getElementById('btn-start-scan').classList.remove('hidden');
        document.getElementById('btn-stop-scan').classList.add('hidden');
    };

    document.getElementById('qr-file-input').addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        if (!qrScanner) {
            qrScanner = new Html5Qrcode('qr-reader');
        }
        qrScanner.scanFile(file, true)
            .then(function (decodedText) {
                submitQrPayload(decodedText);
            })
            .catch(function () {
                showResult(false, 'QR Code tidak ditemukan pada gambar yang dipilih.');
            });
    });

    document.getElementById('form-qr-manual').addEventListener('submit', function () {
        document.getElementById('jenis_hidden').value = getSelectedJenis();
        document.getElementById('keterangan_hidden').value = (document.getElementById('qr_keterangan_input')?.value || '').trim();
    });

    muatUlangQrGps();
})();
</script>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
