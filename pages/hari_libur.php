<?php
// Halaman Kalender Hari Libur Nasional, Cuti Bersama, & Libur Desa (terintegrasi dengan cek isHariKerja & Jam Live)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);

$pageTitle  = 'Kalender Hari Libur';
$activeMenu = 'hari_libur';
$isAdmin    = $currentUser['role'] === 'admin';

$tahun = (int)($_GET['tahun'] ?? date('Y'));
if ($tahun < 2020 || $tahun > 2100) {
    $tahun = (int)date('Y');
}

$stmt = $pdo->prepare(
    'SELECT hl.*, p.nama AS pembuat
     FROM hari_libur hl
     LEFT JOIN pegawai p ON p.id = hl.created_by
     WHERE YEAR(hl.tanggal) = :thn
     ORDER BY hl.tanggal ASC'
);
$stmt->execute([':thn' => $tahun]);
$daftarLibur = $stmt->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <?php if ($isAdmin): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
            <div>
                <h3 class="text-base font-bold text-slate-800">Tambah Hari Libur</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Tanggal yang terdaftar di sini otomatis mengecualikan hari kerja di Absen QR, Absen Manual, Jam Live, dan perhitungan Alpa.
                </p>
            </div>

            <form action="<?= e(url('proses/hari_libur_simpan.php')) ?>" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="aksi" value="tambah">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Libur *</label>
                    <input type="date" name="tanggal" required value="<?= e(date('Y-m-d')) ?>"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select name="jenis" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        <option value="NASIONAL">Hari Libur Nasional</option>
                        <option value="CUTI_BERSAMA">Cuti Bersama</option>
                        <option value="DESA">Libur Khusus Desa</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Keterangan Libur *</label>
                    <input type="text" name="keterangan" required maxlength="150"
                           placeholder="Contoh: Hari Raya Idul Fitri / HUT RI"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm transition">
                    + Simpan Hari Libur
                </button>
            </form>
        </div>
    <?php endif; ?>

    <div class="<?= $isAdmin ? 'lg:col-span-2' : 'lg:col-span-3' ?> bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-800">Daftar Hari Libur Tahun <?= $tahun ?></h3>
                <p class="text-xs text-slate-500">Total <?= count($daftarLibur) ?> tanggal libur terdaftar.</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <select name="tahun" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-semibold">
                    <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>>Tahun <?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-100 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3 text-center">Kategori</th>
                        <?php if ($isAdmin): ?>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($daftarLibur)): ?>
                        <tr>
                            <td colspan="<?= $isAdmin ? 4 : 3 ?>" class="px-4 py-8 text-center text-xs text-slate-500">
                                Belum ada hari libur terdaftar untuk tahun <?= $tahun ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarLibur as $hl): ?>
                            <?php
                            $katBadge = [
                                'NASIONAL'     => 'bg-rose-100 text-rose-800',
                                'CUTI_BERSAMA' => 'bg-amber-100 text-amber-800',
                                'DESA'         => 'bg-sky-100 text-sky-800',
                            ][$hl['jenis']] ?? 'bg-slate-100 text-slate-700';
                            ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold text-xs text-slate-800 whitespace-nowrap">
                                    <?= e(formatTanggalIndo($hl['tanggal'])) ?>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    <div class="font-semibold"><?= e($hl['keterangan']) ?></div>
                                    <div class="text-[11px] text-slate-400">Oleh: <?= e($hl['pembuat'] ?? 'Admin') ?></div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $katBadge ?>">
                                        <?= e(str_replace('_', ' ', $hl['jenis'])) ?>
                                    </span>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="px-4 py-3 text-right">
                                        <form action="<?= e(url('proses/hari_libur_simpan.php')) ?>" method="POST"
                                              onsubmit="return confirm('Hapus hari libur ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int)$hl['id'] ?>">
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
