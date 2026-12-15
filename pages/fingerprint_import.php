<?php
// File ini untuk halaman upload dan sinkronisasi data absensi dari mesin fingerprint (CSV / Excel)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);
$pageTitle   = 'Import Absensi Fingerprint';
$activeMenu  = 'fingerprint';

$fpConfig    = require __DIR__ . '/../config/fingerprint_config.php';
$activeBrand = $fpConfig['active_brand'];
$brands      = $fpConfig['brands'];
$currentSpec = $brands[$activeBrand] ?? reset($brands);

// Ambil riwayat import terakhir
$logs = $pdo->query(
    'SELECT fl.*, p.nama AS uploader_nama
     FROM fingerprint_log fl
     LEFT JOIN pegawai p ON p.id = fl.uploaded_by
     ORDER BY fl.created_at DESC
     LIMIT 15'
)->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Upload Fingerprint -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-800">Upload File Export Mesin Fingerprint</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Data hasil import otomatis dicatat dengan metode <span class="font-bold text-emerald-700">FINGERPRINT</span>.</p>
                </div>
                <a href="<?= e(url('assets/uploads/fingerprint/sample_zkteco.csv')) ?>" download
                   class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Unduh Contoh CSV
                </a>
            </div>

            <form action="<?= e(url('proses/fingerprint_proses.php')) ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Preset Merk Mesin Fingerprint</label>
                    <select name="brand" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        <?php foreach ($brands as $key => $spec): ?>
                            <option value="<?= e($key) ?>" <?= $key === $activeBrand ? 'selected' : '' ?>>
                                <?= e($spec['label']) ?><?= $key === $activeBrand ? ' (Default Config)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-slate-500 mt-1.5">
                        Pengaturan default dibaca dari <code class="bg-slate-100 px-1.5 py-0.5 rounded">config/fingerprint_config.php</code>.
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Pilih File Absensi (.csv / .xlsx / .txt) *</label>
                    <input type="file" name="file_fingerprint" required accept=".csv,.xlsx,.txt"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-sm file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800">
                    <p class="text-xs text-slate-500 mt-1.5">Maksimal ukuran file 50 MB. Pastikan kolom <strong>Fingerprint ID</strong> pada Data Pegawai sudah diisi sesuai PIN di mesin.</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition">
                        Proses &amp; Sinkronkan Data
                    </button>
                </div>
            </form>
        </div>

        <!-- Riwayat Import -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200">
                <h3 class="text-base font-bold text-slate-800">Riwayat Sinkronisasi Fingerprint</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-100 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3">Waktu Import</th>
                            <th class="px-4 py-3">Nama File &amp; Merk</th>
                            <th class="px-4 py-3 text-center">Total Baris</th>
                            <th class="px-4 py-3 text-center">Berhasil</th>
                            <th class="px-4 py-3 text-center">Dilewati/Gagal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-500 text-xs">Belum ada riwayat import fingerprint.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        <div><?= e(date('d/m/Y H:i', strtotime($log['created_at']))) ?></div>
                                        <div class="text-[11px] text-slate-400">Oleh: <?= e($log['uploader_nama'] ?? '-') ?></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-800 text-xs"><?= e($log['nama_file']) ?></div>
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] uppercase"><?= e($log['merk_mesin']) ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-center font-semibold"><?= (int)$log['total_baris'] ?></td>
                                    <td class="px-4 py-3 text-center font-semibold text-emerald-700"><?= (int)$log['berhasil'] ?></td>
                                    <td class="px-4 py-3 text-center font-semibold text-rose-600"><?= (int)$log['gagal'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Panel Panduan Merk Alat -->
    <div class="space-y-4">
        <div class="bg-emerald-950 text-emerald-50 rounded-2xl p-5 shadow-sm space-y-3">
            <h4 class="text-sm font-bold text-white">Konfigurasi Alat Aktif</h4>
            <div class="text-xs">
                <div class="text-emerald-300">Merk Default:</div>
                <div class="font-bold text-base text-white mt-0.5"><?= e($currentSpec['label']) ?></div>
            </div>
            <p class="text-xs text-emerald-200 leading-relaxed"><?= e($currentSpec['description']) ?></p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 text-xs text-slate-600 space-y-2.5">
            <h4 class="font-bold text-slate-800 text-sm">Cara Ganti Merk Mesin Nanti</h4>
            <ol class="list-decimal list-inside space-y-1.5 leading-relaxed">
                <li>Buka file <code class="bg-slate-100 px-1 rounded">config/fingerprint_config.php</code>.</li>
                <li>Ubah baris <code class="bg-slate-100 px-1 rounded">'active_brand'</code> ke <strong>zkteco</strong>, <strong>fingerspot</strong>, <strong>solution</strong>, atau <strong>custom</strong>.</li>
                <li>Jika urutan kolom berbeda, cukup sesuaikan nomor kolom di blok <code class="bg-slate-100 px-1 rounded">'custom'</code> tanpa menyentuh kode inti.</li>
            </ol>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
