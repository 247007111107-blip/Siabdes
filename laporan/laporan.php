<?php
// Halaman Laporan Absensi Desa (Mode Log Harian & Mode Rekap Bulanan Per Pegawai) + Export Excel / PDF

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';
require_once __DIR__ . '/../config/laporan_helper.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
ensureExtendedSchema($pdo);

$pageTitle  = 'Laporan Absensi Desa';
$activeMenu = 'laporan';

$mode      = ($_GET['mode'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
$bulan     = trim($_GET['bulan'] ?? date('Y-m'));
$tglDari   = trim($_GET['dari'] ?? date('Y-m-01'));
$tglSampai = trim($_GET['sampai'] ?? date('Y-m-d'));
$pegawaiId = (int)($_GET['pegawai_id'] ?? 0);
$metode    = trim($_GET['metode'] ?? '');

$allowedMetode = ['FINGERPRINT', 'QR_CODE', 'DINAS_LUAR', 'MANUAL', 'IZIN', 'SAKIT', 'CUTI'];
$pegawaiList   = $pdo->query('SELECT id, nama, jabatan FROM pegawai ORDER BY nama ASC')->fetchAll();

$dataLaporan = [];
$rekapBulan  = null;
$totAll = $totFinger = $totQr = $totDinas = $totManual = $totIzin = $totTelat = 0;

if ($mode === 'bulanan') {
    $rekapBulan = getRekapBulananPegawai($pdo, $bulan, $pegawaiId);
} else {
    $sql = 'SELECT a.*, p.nik, p.nama, p.jabatan, p.sub_jabatan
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
    $dataLaporan = $stmt->fetchAll();

    $totAll = count($dataLaporan);
    foreach ($dataLaporan as $d) {
        if ($d['metode'] === 'MANUAL') $totManual++;
        elseif ($d['metode'] === 'QR_CODE') $totQr++;
        elseif ($d['metode'] === 'DINAS_LUAR') $totDinas++;
        elseif (in_array($d['metode'], ['IZIN', 'SAKIT', 'CUTI'], true)) $totIzin++;
        else $totFinger++;
        if ($d['status_kehadiran'] === 'TERLAMBAT') $totTelat++;
    }
}

$exportQuery = http_build_query([
    'mode'       => $mode,
    'bulan'      => $bulan,
    'dari'       => $tglDari,
    'sampai'     => $tglSampai,
    'pegawai_id' => $pegawaiId,
    'metode'     => $metode,
]);

require_once __DIR__ . '/../pages/layout_header.php';
?>

<?php include __DIR__ . '/../components/jam.php'; ?>

<div class="space-y-5">
    <!-- Filter, Mode Tab & Tombol Export -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= e(url('laporan/laporan.php?mode=harian')) ?>"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $mode === 'harian' ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                    Log Kehadiran Harian
                </a>
                <a href="<?= e(url('laporan/laporan.php?mode=bulanan')) ?>"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $mode === 'bulanan' ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                    Rekap Bulanan Per Pegawai
                </a>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="<?= e(url('laporan/laporan_export.php?format=excel&' . $exportQuery)) ?>"
                   class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition">
                    Export Excel (.xls)
                </a>
                <a href="<?= e(url('laporan/laporan_export.php?format=pdf&' . $exportQuery)) ?>" target="_blank"
                   class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition">
                    Cetak / Export PDF
                </a>
            </div>
        </div>

        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="hidden" name="mode" value="<?= e($mode) ?>">
            <?php if ($mode === 'bulanan'): ?>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pilih Bulan</label>
                    <input type="month" name="bulan" value="<?= e($bulan) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>
            <?php else: ?>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
                    <input type="date" name="dari" value="<?= e($tglDari) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai" value="<?= e($tglSampai) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>
            <?php endif; ?>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pegawai</label>
                <select name="pegawai_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                    <option value="0">Semua Pegawai</option>
                    <?php foreach ($pegawaiList as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= $pegawaiId === (int)$p['id'] ? 'selected' : '' ?>>
                            <?= e($p['nama']) ?> (<?= e($p['jabatan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($mode === 'harian'): ?>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Metode Absensi</label>
                    <select name="metode" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                        <option value="">Semua Metode</option>
                        <?php foreach ($allowedMetode as $m): ?>
                            <option value="<?= e($m) ?>" <?= $metode === $m ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $m)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">Terapkan</button>
                <a href="<?= e(url('laporan/laporan.php?mode=' . $mode)) ?>" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 text-xs">Reset</a>
            </div>
        </form>
    </div>

    <?php if ($mode === 'bulanan' && $rekapBulan): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="font-bold text-slate-800">
                    Rekapitulasi Kehadiran Per Pegawai &bull; Bulan <?= e(date('F Y', strtotime($rekapBulan['tgl_awal']))) ?>
                </div>
                <div class="text-slate-600">
                    Hari Kerja Berjalan (non-libur): <strong class="text-emerald-700"><?= (int)$rekapBulan['hari_kerja_berjalan'] ?> hari</strong>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-600 uppercase">
                        <tr>
                            <th class="px-3 py-3 text-center">No</th>
                            <th class="px-4 py-3">Pegawai</th>
                            <th class="px-3 py-3 text-center">Hadir</th>
                            <th class="px-3 py-3 text-center">Tepat</th>
                            <th class="px-3 py-3 text-center">Telat</th>
                            <th class="px-3 py-3 text-center">Dinas Luar</th>
                            <th class="px-3 py-3 text-center">Izin</th>
                            <th class="px-3 py-3 text-center">Sakit</th>
                            <th class="px-3 py-3 text-center">Cuti</th>
                            <th class="px-3 py-3 text-center">Alpa</th>
                            <th class="px-4 py-3 text-center">Disiplin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach ($rekapBulan['rows'] as $i => $r): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-3 text-center text-slate-500"><?= $i + 1 ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800"><?= e($r['nama']) ?></div>
                                    <div class="text-[11px] text-slate-500"><?= e($r['jabatan']) ?></div>
                                </td>
                                <td class="px-3 py-3 text-center font-bold text-emerald-700"><?= $r['hadir_kerja'] ?></td>
                                <td class="px-3 py-3 text-center"><?= $r['tepat_waktu'] ?></td>
                                <td class="px-3 py-3 text-center text-rose-700 font-semibold">
                                    <?= $r['terlambat'] ?><?= $r['total_menit_telat'] > 0 ? ' (' . $r['total_menit_telat'] . 'm)' : '' ?>
                                </td>
                                <td class="px-3 py-3 text-center font-semibold text-indigo-700"><?= $r['dinas_luar'] ?></td>
                                <td class="px-3 py-3 text-center text-teal-700"><?= $r['izin'] ?></td>
                                <td class="px-3 py-3 text-center text-purple-700"><?= $r['sakit'] ?></td>
                                <td class="px-3 py-3 text-center text-slate-700"><?= $r['cuti'] ?></td>
                                <td class="px-3 py-3 text-center font-bold <?= $r['alpa'] > 0 ? 'text-rose-600' : 'text-slate-400' ?>"><?= $r['alpa'] ?></td>
                                <td class="px-4 py-3 text-center font-bold text-emerald-800"><?= number_format($r['persen_kehadiran'], 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <!-- Ringkasan Angka Harian -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3">
            <div class="bg-white rounded-2xl p-4 border border-slate-200">
                <div class="text-[11px] text-slate-500">Total Tercatat</div>
                <div class="text-2xl font-extrabold text-slate-800 mt-1"><?= $totAll ?></div>
            </div>
            <div class="bg-emerald-50 rounded-2xl p-4 border border-emerald-200">
                <div class="text-[11px] text-emerald-700 font-semibold">Fingerprint</div>
                <div class="text-2xl font-extrabold text-emerald-800 mt-1"><?= $totFinger ?></div>
            </div>
            <div class="bg-sky-50 rounded-2xl p-4 border border-sky-200">
                <div class="text-[11px] text-sky-700 font-semibold">QR Code</div>
                <div class="text-2xl font-extrabold text-sky-800 mt-1"><?= $totQr ?></div>
            </div>
            <div class="bg-indigo-50 rounded-2xl p-4 border border-indigo-200">
                <div class="text-[11px] text-indigo-700 font-semibold">Dinas Luar</div>
                <div class="text-2xl font-extrabold text-indigo-800 mt-1"><?= $totDinas ?></div>
            </div>
            <div class="bg-teal-50 rounded-2xl p-4 border border-teal-200">
                <div class="text-[11px] text-teal-700 font-semibold">Izin/Sakit/Cuti</div>
                <div class="text-2xl font-extrabold text-teal-800 mt-1"><?= $totIzin ?></div>
            </div>
            <div class="bg-amber-50 rounded-2xl p-4 border border-amber-200">
                <div class="text-[11px] text-amber-800 font-semibold">Manual (ACC)</div>
                <div class="text-2xl font-extrabold text-amber-800 mt-1"><?= $totManual ?></div>
            </div>
            <div class="bg-rose-50 rounded-2xl p-4 border border-rose-200">
                <div class="text-[11px] text-rose-700 font-semibold">Terlambat</div>
                <div class="text-2xl font-extrabold text-rose-700 mt-1"><?= $totTelat ?></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-100 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 text-center">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">NIPD &amp; Nama Pegawai</th>
                            <th class="px-4 py-3">Jabatan</th>
                            <th class="px-4 py-3 text-center">Masuk</th>
                            <th class="px-4 py-3 text-center">Pulang</th>
                            <th class="px-4 py-3 text-center">Metode</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php if (empty($dataLaporan)): ?>
                            <tr><td colspan="9" class="px-4 py-8 text-center text-slate-500">Tidak ada data laporan pada periode yang dipilih.</td></tr>
                        <?php else: ?>
                            <?php foreach ($dataLaporan as $idx => $row): ?>
                                <?php $mInfo = infoMetodeAbsensi($row['metode']); ?>
                                <tr class="<?= $mInfo['rowClass'] ?>">
                                    <td class="px-4 py-3 text-center text-xs text-slate-500"><?= $idx + 1 ?></td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs"><?= e(formatTanggalIndo($row['tanggal'])) ?></td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-800 text-xs"><?= e($row['nama']) ?></div>
                                        <div class="text-[11px] font-mono text-slate-500"><?= e($row['nik']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-700"><?= e($row['jabatan']) ?></td>
                                    <td class="px-4 py-3 text-center font-mono text-xs"><?= $row['jam_masuk'] ? e(substr($row['jam_masuk'], 0, 5)) : '-' ?></td>
                                    <td class="px-4 py-3 text-center font-mono text-xs"><?= $row['jam_pulang'] ? e(substr($row['jam_pulang'], 0, 5)) : '-' ?></td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full border text-[11px] font-bold <?= $mInfo['badgeClass'] ?>"><?= e($mInfo['label']) ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs">
                                        <?php if ($row['status_kehadiran'] === 'TERLAMBAT'): ?>
                                            Terlambat (+<?= (int)$row['menit_terlambat'] ?> mnt)
                                        <?php elseif (in_array($row['status_kehadiran'], ['IZIN', 'SAKIT', 'CUTI'], true)): ?>
                                            <?= e($row['status_kehadiran']) ?>
                                        <?php else: ?>
                                            Tepat Waktu
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600"><?= e($row['keterangan'] ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../pages/layout_footer.php'; ?>
