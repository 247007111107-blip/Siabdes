<?php
// File ini untuk halaman pengaturan jam kerja fleksibel, toleransi telat, hari kerja, dan radius GPS Kantor Desa Neglasari

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);
ensureQrSchema($pdo);
$pageTitle   = 'Pengaturan Jadwal Kerja & Radius Kantor';
$activeMenu  = 'jadwal';

$jadwal = getJadwalKerja($pdo);
$hariAktif = array_map('trim', explode(',', (string)$jadwal['hari_kerja']));
$daftarHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

require_once __DIR__ . '/layout_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-800">Pengaturan Jam Kerja &amp; Geolocation <?= e(INSTANSI_NAME) ?></h3>
            <p class="text-xs text-slate-500 mt-0.5">
                Semua perhitungan <strong>Tepat Waktu / Terlambat</strong> dan validasi <strong>Radius Absen Manual</strong> membaca langsung dari pengaturan ini (tidak di-hardcode).
            </p>
        </div>

        <form action="<?= e(url('proses/jadwal_simpan.php')) ?>" method="POST" class="p-6 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int)$jadwal['id'] ?>">

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Jadwal</label>
                <input type="text" name="nama_jadwal" required value="<?= e($jadwal['nama_jadwal']) ?>"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Jam Masuk *</label>
                    <input type="time" name="jam_masuk" required value="<?= e(substr($jadwal['jam_masuk'], 0, 5)) ?>"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Jam Pulang *</label>
                    <input type="time" name="jam_pulang" required value="<?= e(substr($jadwal['jam_pulang'], 0, 5)) ?>"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Toleransi Telat (Menit) *</label>
                    <input type="number" name="toleransi_telat" required min="0" max="180" value="<?= (int)$jadwal['toleransi_telat'] ?>"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Hari Kerja Aktif *</label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <?php foreach ($daftarHari as $hari): ?>
                        <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer text-sm">
                            <input type="checkbox" name="hari_kerja[]" value="<?= e($hari) ?>"
                                   <?= in_array($hari, $hariAktif, true) ? 'checked' : '' ?>
                                   class="rounded text-emerald-600 focus:ring-emerald-500">
                            <span><?= e($hari) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <hr class="border-slate-200">

            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800">Titik Lokasi &amp; Radius GPS Kantor Desa Neglasari</h4>
                        <p class="text-xs text-slate-500">Digunakan untuk mencegah kecurangan pada Absensi Manual Web.</p>
                    </div>
                    <button type="button" onclick="ambilLokasiKantorSekarang()"
                            class="px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-semibold transition">
                        Ambil Lokasi Saya Saat Ini
                    </button>
                </div>
                <p id="kantor-gps-info" class="text-xs text-emerald-700 font-medium"></p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Latitude Kantor *</label>
                        <input type="text" id="latitude_kantor" name="latitude_kantor" required value="<?= e($jadwal['latitude_kantor']) ?>"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Longitude Kantor *</label>
                        <input type="text" id="longitude_kantor" name="longitude_kantor" required value="<?= e($jadwal['longitude_kantor']) ?>"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Radius Maksimal (Meter) *</label>
                        <input type="number" name="radius_meter" required min="20" max="5000" value="<?= (int)$jadwal['radius_meter'] ?>"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-sky-200 bg-sky-50/70 cursor-pointer">
                    <input type="checkbox" name="qr_wajib_gps" value="1" <?= !empty($jadwal['qr_wajib_gps']) ? 'checked' : '' ?>
                           class="mt-0.5 rounded text-sky-600 focus:ring-sky-500">
                    <div>
                        <div class="text-sm font-semibold text-slate-800">Wajibkan Validasi Radius GPS saat Absen QR Code</div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            Jika dicentang, pegawai wajib berada dalam radius Kantor Desa saat memindai QR Code. Nonaktifkan jika cukup dengan token QR dinamis saja (misalnya untuk uji coba di PC/laptop tanpa GPS).
                        </div>
                    </div>
                </label>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition">
                    Simpan Pengaturan Jadwal
                </button>
            </div>
        </form>
    </div>

    <!-- Panel Informasi Ringkas -->
    <div class="space-y-4">
        <div class="bg-emerald-900 text-emerald-50 rounded-2xl p-5 shadow-sm">
            <h4 class="text-sm font-bold text-white mb-3">Ringkasan Aturan Aktif</h4>
            <dl class="space-y-2.5 text-xs">
                <div class="flex justify-between border-b border-emerald-800 pb-2">
                    <dt class="text-emerald-300">Jam Masuk</dt>
                    <dd class="font-bold text-white"><?= e(substr($jadwal['jam_masuk'], 0, 5)) ?> WIB</dd>
                </div>
                <div class="flex justify-between border-b border-emerald-800 pb-2">
                    <dt class="text-emerald-300">Batas Toleransi</dt>
                    <?php
                    $batasTs = strtotime('2000-01-01 ' . $jadwal['jam_masuk']) + ((int)$jadwal['toleransi_telat'] * 60);
                    ?>
                    <dd class="font-bold text-amber-300"><?= date('H:i', $batasTs) ?> WIB (+<?= (int)$jadwal['toleransi_telat'] ?> mnt)</dd>
                </div>
                <div class="flex justify-between border-b border-emerald-800 pb-2">
                    <dt class="text-emerald-300">Jam Pulang</dt>
                    <dd class="font-bold text-white"><?= e(substr($jadwal['jam_pulang'], 0, 5)) ?> WIB</dd>
                </div>
                <div class="flex justify-between border-b border-emerald-800 pb-2">
                    <dt class="text-emerald-300">Radius GPS Manual</dt>
                    <dd class="font-bold text-white"><?= (int)$jadwal['radius_meter'] ?> meter</dd>
                </div>
                <div class="flex justify-between border-b border-emerald-800 pb-2">
                    <dt class="text-emerald-300">GPS Absen QR Code</dt>
                    <dd class="font-bold <?= !empty($jadwal['qr_wajib_gps']) ? 'text-emerald-300' : 'text-amber-300' ?>">
                        <?= !empty($jadwal['qr_wajib_gps']) ? 'Wajib (' . (int)$jadwal['radius_meter'] . ' m)' : 'Opsional' ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-emerald-300 mb-1">Hari Kerja</dt>
                    <dd class="font-semibold text-white"><?= e(formatHariKerja($jadwal['hari_kerja'])) ?></dd>
                </div>
            </dl>
        </div>

        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 text-xs text-emerald-950 space-y-2">
            <div class="font-bold text-sm">Tips Pengaturan Titik Lokasi Kantor</div>
            <p>Jika ingin memperbarui titik koordinat kantor secara langsung, buka halaman ini saat berada di area <strong>Kantor Desa Neglasari</strong>, klik tombol <strong>"Ambil Lokasi Saya Saat Ini"</strong>, lalu klik simpan.</p>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/gps_camera.js')) ?>"></script>
<?php require_once __DIR__ . '/layout_footer.php'; ?>
