<?php
// File ini untuk export laporan absensi ke format Excel (.xls) dan cetak/PDF dengan Kop Resmi PEMERINTAH DESA NEGLASARI

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);

$format    = strtolower(trim($_GET['format'] ?? 'pdf'));
$tglDari   = trim($_GET['dari'] ?? date('Y-m-01'));
$tglSampai = trim($_GET['sampai'] ?? date('Y-m-d'));
$pegawaiId = (int)($_GET['pegawai_id'] ?? 0);
$metode    = trim($_GET['metode'] ?? '');

$sql = 'SELECT a.*, p.nik, p.nama, p.jabatan
        FROM absensi a
        JOIN pegawai p ON p.id = a.pegawai_id
        WHERE a.tanggal BETWEEN :dari AND :sampai';
$params = [':dari' => $tglDari, ':sampai' => $tglSampai];

if ($pegawaiId > 0) {
    $sql .= ' AND a.pegawai_id = :pid';
    $params[':pid'] = $pegawaiId;
}
if (in_array($metode, ['FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR'], true)) {
    $sql .= ' AND a.metode = :metode';
    $params[':metode'] = $metode;
}
$sql .= ' ORDER BY a.tanggal ASC, p.nama ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Ambil nama Kepala Desa dari database untuk blok tanda tangan
$kadesNama = $pdo->query("SELECT nama FROM pegawai WHERE jabatan = 'Kepala Desa' LIMIT 1")->fetchColumn() ?: 'Kepala Desa Neglasari';

// ==========================================================
// MODE 1: EXPORT EXCEL (.xls)
// ==========================================================
if ($format === 'excel') {
    $filename = 'Laporan_Absensi_Desa_Neglasari_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM agar karakter tampil benar di Excel
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <style>
            table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; }
            th, td { border: 1px solid #333; padding: 6px; }
            th { background-color: #065f46; color: #ffffff; text-align: center; }
            .kop { border: none; text-align: center; font-weight: bold; }
            .fp { background-color: #d1fae5; color: #065f46; font-weight: bold; text-align: center; }
            .qr { background-color: #e0f2fe; color: #075985; font-weight: bold; text-align: center; }
            .dl { background-color: #e0e7ff; color: #3730a3; font-weight: bold; text-align: center; }
            .mn { background-color: #fef3c7; color: #92400e; font-weight: bold; text-align: center; }
        </style>
    </head>
    <body>
        <table>
            <tr><td colspan="9" class="kop" style="font-size:15pt;"><?= e(KOP_PEMERINTAH) ?></td></tr>
            <tr><td colspan="9" class="kop" style="font-size:12pt;"><?= e(INSTANSI_NAME) ?></td></tr>
            <tr><td colspan="9" class="kop" style="font-size:10pt;font-weight:normal;">LAPORAN ABSENSI HYBRID (SIABDES) &bull; Periode: <?= e(formatTanggalIndo($tglDari)) ?> s/d <?= e(formatTanggalIndo($tglSampai)) ?></td></tr>
            <tr><td colspan="9" style="border:none;">&nbsp;</td></tr>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>NIPD</th>
                    <th>Nama Pegawai</th>
                    <th>Jabatan</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Metode</th>
                    <th>Status &amp; Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <?php $mInfo = infoMetodeAbsensi($r['metode']); ?>
                    <tr>
                        <td align="center"><?= $i + 1 ?></td>
                        <td><?= e(formatTanggalIndo($r['tanggal'])) ?></td>
                        <td style="mso-number-format:'\@';"><?= e($r['nik']) ?></td>
                        <td><?= e($r['nama']) ?></td>
                        <td><?= e($r['jabatan']) ?></td>
                        <td align="center"><?= $r['jam_masuk'] ? e(substr($r['jam_masuk'], 0, 5)) : '-' ?></td>
                        <td align="center"><?= $r['jam_pulang'] ? e(substr($r['jam_pulang'], 0, 5)) : '-' ?></td>
                        <td class="<?= e($mInfo['excelClass']) ?>"><?= e($mInfo['label']) ?></td>
                        <td>
                            <?= $r['status_kehadiran'] === 'TERLAMBAT' ? 'Terlambat (+' . (int)$r['menit_terlambat'] . ' mnt)' : 'Tepat Waktu' ?>
                            <?= !empty($r['keterangan']) ? ' - ' . e($r['keterangan']) : '' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

// ==========================================================
// MODE 2: EXPORT PDF / CETAK RESMI (Print-Ready A4)
// ==========================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Absensi | <?= e(KOP_PEMERINTAH) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url(APP_LOGO)) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="bg-slate-100 p-4 sm:p-8 text-slate-900">
    <div class="no-print max-w-5xl mx-auto mb-4 flex items-center justify-between bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-600">
            Klik <strong>Cetak / Simpan PDF</strong> lalu pilih printer <strong>Save as PDF</strong> untuk mengunduh laporan PDF resmi.
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                Cetak / Simpan PDF
            </button>
            <button type="button" onclick="window.close()" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold">
                Tutup
            </button>
        </div>
    </div>

    <div class="print-container max-w-5xl mx-auto bg-white p-8 sm:p-10 rounded-xl shadow border border-slate-200">
        <!-- Kop Surat Resmi -->
        <div class="border-b-4 border-double border-slate-900 pb-4 mb-6 flex items-center justify-between gap-4">
            <div class="w-20 shrink-0 flex justify-center">
                <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa Neglasari" class="h-20 w-auto object-contain">
            </div>
            <div class="flex-1 text-center">
                <div class="text-sm font-bold tracking-wider uppercase text-slate-700">PEMERINTAH KABUPATEN TASIKMALAYA</div>
                <div class="text-xl font-extrabold tracking-wide uppercase"><?= e(KOP_PEMERINTAH) ?></div>
                <div class="text-base font-bold uppercase"><?= e(INSTANSI_NAME) ?></div>
                <div class="text-xs text-slate-600 mt-1">SIABDES &mdash; Sistem Absensi Hybrid (Fingerprint, QR Code, Dinas Luar &amp; Manual Terverifikasi)</div>
            </div>
            <div class="w-20 shrink-0 hidden sm:block"></div>
        </div>

        <div class="text-center mb-5">
            <h2 class="text-base font-bold uppercase underline">Laporan Rekapitulasi Kehadiran Pegawai</h2>
            <p class="text-xs text-slate-600 mt-1">
                Periode: <strong><?= e(formatTanggalIndo($tglDari)) ?></strong> s/d <strong><?= e(formatTanggalIndo($tglSampai)) ?></strong>
                <?= $metode !== '' ? ' | Metode: ' . e($metode) : '' ?>
            </p>
        </div>

        <table class="w-full text-xs border-collapse border border-slate-400">
            <thead>
                <tr class="bg-slate-200 text-slate-800">
                    <th class="border border-slate-400 px-2 py-2 text-center">No</th>
                    <th class="border border-slate-400 px-2 py-2 text-left">Tanggal</th>
                    <th class="border border-slate-400 px-2 py-2 text-left">Nama / NIPD</th>
                    <th class="border border-slate-400 px-2 py-2 text-left">Jabatan</th>
                    <th class="border border-slate-400 px-2 py-2 text-center">Masuk</th>
                    <th class="border border-slate-400 px-2 py-2 text-center">Pulang</th>
                    <th class="border border-slate-400 px-2 py-2 text-center">Metode</th>
                    <th class="border border-slate-400 px-2 py-2 text-center">Status</th>
                    <th class="border border-slate-400 px-2 py-2 text-left">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="9" class="border border-slate-400 px-3 py-6 text-center text-slate-500">Tidak ada data absensi pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $idx => $r): ?>
                        <?php $mInfo = infoMetodeAbsensi($r['metode']); ?>
                        <tr>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $idx + 1 ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 whitespace-nowrap"><?= e(formatTanggalIndo($r['tanggal'])) ?></td>
                            <td class="border border-slate-400 px-2 py-1.5">
                                <div class="font-semibold"><?= e($r['nama']) ?></div>
                                <div class="text-[10px] text-slate-500"><?= e($r['nik']) ?></div>
                            </td>
                            <td class="border border-slate-400 px-2 py-1.5"><?= e($r['jabatan']) ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['jam_masuk'] ? e(substr($r['jam_masuk'], 0, 5)) : '-' ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['jam_pulang'] ? e(substr($r['jam_pulang'], 0, 5)) : '-' ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-bold <?= e($mInfo['printClass']) ?>">
                                <?= e($mInfo['label']) ?>
                            </td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center">
                                <?= $r['status_kehadiran'] === 'TERLAMBAT' ? 'Terlambat (+' . (int)$r['menit_terlambat'] . ' mnt)' : 'Tepat Waktu' ?>
                            </td>
                            <td class="border border-slate-400 px-2 py-1.5"><?= e($r['keterangan'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Blok Tanda Tangan Kepala Desa -->
        <div class="mt-10 flex justify-end">
            <div class="text-center text-xs w-64">
                <div>Neglasari, <?= e(formatTanggalIndo(date('Y-m-d'))) ?></div>
                <div class="font-bold mt-1">Kepala Desa Neglasari</div>
                <div class="h-16"></div>
                <div class="font-bold underline"><?= e($kadesNama) ?></div>
            </div>
        </div>
    </div>
</body>
</html>
