<?php
// File ini untuk menampilkan riwayat absensi sah (Fingerprint = Hijau, Manual = Kuning) dengan filter

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
$pageTitle   = 'Riwayat Absensi';
$activeMenu  = 'absen';

$isAdminOrKades = in_array($currentUser['role'], ['admin', 'kepala_desa'], true);

$tglDari   = trim($_GET['dari'] ?? date('Y-m-01'));
$tglSampai = trim($_GET['sampai'] ?? date('Y-m-d'));
$metode    = trim($_GET['metode'] ?? '');
$pegawaiId = $isAdminOrKades ? (int)($_GET['pegawai_id'] ?? 0) : (int)$currentUser['id'];

$sql = 'SELECT a.*, p.nama, p.nik, p.jabatan
        FROM absensi a
        JOIN pegawai p ON p.id = a.pegawai_id
        WHERE a.tanggal BETWEEN :dari AND :sampai';
$params = [
    ':dari'   => $tglDari,
    ':sampai' => $tglSampai,
];

if ($pegawaiId > 0) {
    $sql .= ' AND a.pegawai_id = :pid';
    $params[':pid'] = $pegawaiId;
}
if (in_array($metode, ['FINGERPRINT', 'MANUAL', 'QR_CODE', 'DINAS_LUAR', 'IZIN', 'SAKIT', 'CUTI'], true)) {
    $sql .= ' AND a.metode = :metode';
    $params[':metode'] = $metode;
}

$sql .= ' ORDER BY a.tanggal DESC, a.jam_masuk ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$absensiList = $stmt->fetchAll();

$pegawaiDropdown = [];
if ($isAdminOrKades) {
    $pegawaiDropdown = $pdo->query('SELECT id, nama, jabatan FROM pegawai ORDER BY nama ASC')->fetchAll();
}

require_once __DIR__ . '/layout_header.php';
?>

<?php include __DIR__ . '/../components/jam.php'; ?>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-800">Riwayat Kehadiran Terverifikasi</h3>
            <p class="text-xs text-slate-500 mt-0.5">
                Kode warna metode:
                <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">FINGERPRINT</span>
                <span class="inline-block px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-semibold ml-1">QR_CODE</span>
                <span class="inline-block px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-semibold ml-1">DINAS LUAR</span>
                <span class="inline-block px-2 py-0.5 rounded-full bg-teal-100 text-teal-800 font-semibold ml-1">IZIN/SAKIT/CUTI</span>
                <span class="inline-block px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold ml-1">MANUAL</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= e(url('pages/qr_absen.php')) ?>"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm transition">
                + Absen QR Code
            </a>
            <a href="<?= e(url('pages/dinas_luar.php')) ?>"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition">
                + Dinas Luar
            </a>
            <a href="<?= e(url('pages/izin_cuti.php')) ?>"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm transition">
                + Izin / Cuti
            </a>
            <a href="<?= e(url('pages/absen_manual.php')) ?>"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm transition">
                + Manual Darurat
            </a>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" class="p-4 bg-slate-50 border-b border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
            <input type="date" name="dari" value="<?= e($tglDari) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
            <input type="date" name="sampai" value="<?= e($tglSampai) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
        </div>
        <?php if ($isAdminOrKades): ?>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pegawai</label>
                <select name="pegawai_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
                    <option value="0">Semua Pegawai</option>
                    <?php foreach ($pegawaiDropdown as $pd): ?>
                        <option value="<?= (int)$pd['id'] ?>" <?= $pegawaiId === (int)$pd['id'] ? 'selected' : '' ?>>
                            <?= e($pd['nama']) ?> (<?= e($pd['jabatan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Metode</label>
            <select name="metode" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
                <option value="">Semua Metode</option>
                <option value="FINGERPRINT" <?= $metode === 'FINGERPRINT' ? 'selected' : '' ?>>FINGERPRINT</option>
                <option value="QR_CODE" <?= $metode === 'QR_CODE' ? 'selected' : '' ?>>QR_CODE</option>
                <option value="DINAS_LUAR" <?= $metode === 'DINAS_LUAR' ? 'selected' : '' ?>>DINAS LUAR</option>
                <option value="IZIN" <?= $metode === 'IZIN' ? 'selected' : '' ?>>IZIN</option>
                <option value="SAKIT" <?= $metode === 'SAKIT' ? 'selected' : '' ?>>SAKIT</option>
                <option value="CUTI" <?= $metode === 'CUTI' ? 'selected' : '' ?>>CUTI</option>
                <option value="MANUAL" <?= $metode === 'MANUAL' ? 'selected' : '' ?>>MANUAL</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">Tampilkan</button>
            <a href="<?= e(url('pages/absen.php')) ?>" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-600 text-xs">Reset</a>
        </div>
    </form>

    <!-- Tabel Riwayat -->
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-100 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Pegawai</th>
                    <th class="px-4 py-3 text-center">Jam Masuk</th>
                    <th class="px-4 py-3 text-center">Jam Pulang</th>
                    <th class="px-4 py-3 text-center">Metode</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($absensiList)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada data absensi pada rentang filter ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($absensiList as $row): ?>
                        <?php $mInfo = infoMetodeAbsensi($row['metode']); ?>
                        <tr class="<?= $mInfo['rowClass'] ?>">
                            <td class="px-4 py-3 whitespace-nowrap text-xs font-medium text-slate-700">
                                <?= e(formatTanggalIndo($row['tanggal'])) ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800"><?= e($row['nama']) ?></div>
                                <div class="text-xs text-slate-500"><?= e($row['jabatan']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-xs font-semibold">
                                <?= $row['jam_masuk'] ? e(substr($row['jam_masuk'], 0, 5)) . ' WIB' : '-' ?>
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-xs font-semibold">
                                <?= $row['jam_pulang'] ? e(substr($row['jam_pulang'], 0, 5)) . ' WIB' : '-' ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $mInfo['badgeClass'] ?>">
                                    <?= e($mInfo['label']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <?php if ($row['status_kehadiran'] === 'TERLAMBAT'): ?>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">
                                        Terlambat (+<?= (int)$row['menit_terlambat'] ?> mnt)
                                    </span>
                                <?php elseif (in_array($row['status_kehadiran'], ['IZIN', 'SAKIT', 'CUTI'], true)): ?>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-teal-50 text-teal-800">
                                        <?= e($row['status_kehadiran']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                        Tepat Waktu
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 max-w-xs">
                                <?= e($row['keterangan'] ?: '-') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
