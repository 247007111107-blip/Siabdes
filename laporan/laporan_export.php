<?php
// Export laporan absensi (Log Harian & Rekap Bulanan Per Pegawai) ke format Excel (.xls) dan Cetak/PDF resmi

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';
require_once __DIR__ . '/../config/laporan_helper.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
ensureExtendedSchema($pdo);

$format    = strtolower(trim($_GET['format'] ?? 'pdf'));
$mode      = ($_GET['mode'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
$bulan     = trim($_GET['bulan'] ?? date('Y-m'));
$tglDari   = trim($_GET['dari'] ?? date('Y-m-01'));
$tglSampai = trim($_GET['sampai'] ?? date('Y-m-d'));
$pegawaiId = (int)($_GET['pegawai_id'] ?? 0);
$metode    = trim($_GET['metode'] ?? '');

$allowedMetode = ['FINGERPRINT', 'QR_CODE', 'DINAS_LUAR', 'MANUAL', 'IZIN', 'SAKIT', 'CUTI'];
$kadesNama = $pdo->query("SELECT nama FROM pegawai WHERE jabatan = 'Kepala Desa' LIMIT 1")->fetchColumn() ?: 'Kepala Desa Neglasari';

$rows = [];
$rekapBulan = null;
if ($mode === 'bulanan') {
    $rekapBulan = getRekapBulananPegawai($pdo, $bulan, $pegawaiId);
} else {
    $sql = 'SELECT a.*, p.nik, p.nama, p.jabatan
            FROM absensi a
            JOIN pegawai p ON p.id = a.pegawai_id
            WHERE a.tanggal BETWEEN :dari AND :sampai';
    $params = [':dari' => $tglDari, ':sampai' => $tglSampai];

    if ($pegawaiId > 0) {
        $sql .= ' AND a.pegawai_id = :pid';
        $params[':pid'] = $pegawaiId;
    }
    if (in_array($metode, $allowedMetode, true)) {
        $sql .= ' AND a.metode = :metode';
        $params[':metode'] = $metode;
    }
    $sql .= ' ORDER BY a.tanggal ASC, p.nama ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

$periodeLabel = $mode === 'bulanan'
    ? ('Rekap Bulanan: ' . date('F Y', strtotime($rekapBulan['tgl_awal'])) . ' (Hari Kerja Berjalan: ' . $rekapBulan['hari_kerja_berjalan'] . ' hari)')
    : ('Periode: ' . formatTanggalIndo($tglDari) . ' s/d ' . formatTanggalIndo($tglSampai) . ($metode !== '' ? ' | Metode: ' . $metode : ''));

if ($format === 'excel') {
    $prefix = $mode === 'bulanan' ? 'Rekap_Bulanan_' : 'Laporan_Absensi_';
    $filename = $prefix . 'Desa_Neglasari_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    $cols = $mode === 'bulanan' ? 12 : 9;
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
            .iz { background-color: #ccfbf1; color: #115e59; font-weight: bold; text-align: center; }
            .sk { background-color: #f3e8ff; color: #6b21a8; font-weight: bold; text-align: center; }
            .ct { background-color: #e2e8f0; color: #334155; font-weight: bold; text-align: center; }
            .mn { background-color: #fef3c7; color: #92400e; font-weight: bold; text-align: center; }
        </style>
    </head>
    <body>
        <table>
            <tr><td colspan="<?= $cols ?>" class="kop" style="font-size:15pt;"><?= e(KOP_PEMERINTAH) ?></td></tr>
            <tr><td colspan="<?= $cols ?>" class="kop" style="font-size:12pt;"><?= e(INSTANSI_NAME) ?></td></tr>
            <tr><td colspan="<?= $cols ?>" class="kop" style="font-size:10pt;font-weight:normal;">SIABDES &bull; <?= e($periodeLabel) ?></td></tr>
            <tr><td colspan="<?= $cols ?>" style="border:none;">&nbsp;</td></tr>
            <?php if ($mode === 'bulanan'): ?>
                <thead>
                    <tr>
                        <th>No</th><th>NIPD</th><th>Nama Pegawai</th><th>Jabatan</th>
                        <th>Hadir</th><th>Tepat Waktu</th><th>Terlambat (Menit)</th>
                        <th>Dinas Luar</th><th>Izin</th><th>Sakit</th><th>Cuti</th><th>Alpa (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekapBulan['rows'] as $i => $r): ?>
                        <tr>
                            <td align="center"><?= $i + 1 ?></td>
                            <td style="mso-number-format:'\@';"><?= e($r['nik']) ?></td>
                            <td><?= e($r['nama']) ?></td>
                            <td><?= e($r['jabatan']) ?></td>
                            <td align="center"><?= $r['hadir_kerja'] ?></td>
                            <td align="center"><?= $r['tepat_waktu'] ?></td>
                            <td align="center"><?= $r['terlambat'] ?> (<?= $r['total_menit_telat'] ?> mnt)</td>
                            <td align="center"><?= $r['dinas_luar'] ?></td>
                            <td align="center"><?= $r['izin'] ?></td>
                            <td align="center"><?= $r['sakit'] ?></td>
                            <td align="center"><?= $r['cuti'] ?></td>
                            <td align="center"><?= $r['alpa'] ?> (<?= number_format($r['persen_kehadiran'], 1) ?>%)</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php else: ?>
                <thead>
                    <tr>
                        <th>No</th><th>Tanggal</th><th>NIPD</th><th>Nama Pegawai</th><th>Jabatan</th>
                        <th>Jam Masuk</th><th>Jam Pulang</th><th>Metode</th><th>Status &amp; Keterangan</th>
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
                                <?php
                                $st = $r['status_kehadiran'] === 'TERLAMBAT'
                                    ? 'Terlambat (+' . (int)$r['menit_terlambat'] . ' mnt)'
                                    : (in_array($r['status_kehadiran'], ['IZIN', 'SAKIT', 'CUTI'], true) ? $r['status_kehadiran'] : 'Tepat Waktu');
                                ?>
                                <?= e($st) ?><?= !empty($r['keterangan']) ? ' - ' . e($r['keterangan']) : '' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php endif; ?>
        </table>
    </body>
    </html>
    <?php
    exit;
}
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
        <div class="border-b-4 border-double border-slate-900 pb-4 mb-6 flex items-center justify-between gap-4">
            <div class="w-20 shrink-0 flex justify-center">
                <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa Neglasari" class="h-20 w-auto object-contain">
            </div>
            <div class="flex-1 text-center">
                <div class="text-sm font-bold tracking-wider uppercase text-slate-700">PEMERINTAH KABUPATEN TASIKMALAYA</div>
                <div class="text-xl font-extrabold tracking-wide uppercase"><?= e(KOP_PEMERINTAH) ?></div>
                <div class="text-base font-bold uppercase"><?= e(INSTANSI_NAME) ?></div>
                <div class="text-xs text-slate-600 mt-1">SIABDES &mdash; Sistem Absensi Hybrid (Fingerprint, QR Code, Dinas Luar, Izin/Cuti &amp; Manual)</div>
            </div>
            <div class="w-20 shrink-0 hidden sm:block"></div>
        </div>

        <div class="text-center mb-5">
            <h2 class="text-base font-bold uppercase underline">
                <?= $mode === 'bulanan' ? 'Rekapitulasi Kehadiran Bulanan Per Pegawai' : 'Laporan Rekapitulasi Kehadiran Pegawai' ?>
            </h2>
            <p class="text-xs text-slate-600 mt-1"><?= e($periodeLabel) ?></p>
        </div>

        <?php if ($mode === 'bulanan'): ?>
            <table class="w-full text-xs border-collapse border border-slate-400">
                <thead>
                    <tr class="bg-slate-200 text-slate-800">
                        <th class="border border-slate-400 px-2 py-2 text-center">No</th>
                        <th class="border border-slate-400 px-2 py-2 text-left">Nama / NIPD</th>
                        <th class="border border-slate-400 px-2 py-2 text-left">Jabatan</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Hadir</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Tepat</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Telat</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Dinas Luar</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Izin</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Sakit</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Cuti</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Alpa</th>
                        <th class="border border-slate-400 px-2 py-2 text-center">Disiplin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekapBulan['rows'] as $idx => $r): ?>
                        <tr>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $idx + 1 ?></td>
                            <td class="border border-slate-400 px-2 py-1.5">
                                <div class="font-semibold"><?= e($r['nama']) ?></div>
                                <div class="text-[10px] text-slate-500"><?= e($r['nik']) ?></div>
                            </td>
                            <td class="border border-slate-400 px-2 py-1.5"><?= e($r['jabatan']) ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-bold"><?= $r['hadir_kerja'] ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['tepat_waktu'] ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['terlambat'] ?> (<?= $r['total_menit_telat'] ?>m)</td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['dinas_luar'] ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['izin'] ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['sakit'] ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center"><?= $r['cuti'] ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-bold"><?= $r['alpa'] ?></td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-bold"><?= number_format($r['persen_kehadiran'], 1) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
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
                                <td class="border border-slate-400 px-2 py-1.5 text-center font-bold <?= e($mInfo['printClass']) ?>"><?= e($mInfo['label']) ?></td>
                                <td class="border border-slate-400 px-2 py-1.5 text-center">
                                    <?= $r['status_kehadiran'] === 'TERLAMBAT' ? 'Terlambat (+' . (int)$r['menit_terlambat'] . ' mnt)' : (in_array($r['status_kehadiran'], ['IZIN', 'SAKIT', 'CUTI'], true) ? e($r['status_kehadiran']) : 'Tepat Waktu') ?>
                                </td>
                                <td class="border border-slate-400 px-2 py-1.5"><?= e($r['keterangan'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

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
