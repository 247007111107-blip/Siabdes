<?php
// File ini untuk menampilkan daftar data pegawai Kantor Desa Neglasari

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
$pageTitle   = 'Data Pegawai Desa';
$activeMenu  = 'pegawai';

$cari    = trim($_GET['q'] ?? '');
$jabatan = trim($_GET['jabatan'] ?? '');

$sql    = 'SELECT * FROM pegawai WHERE 1=1';
$params = [];

if ($cari !== '') {
    $sql .= ' AND (nama LIKE :q1 OR nik LIKE :q2 OR fingerprint_id LIKE :q3 OR username LIKE :q4)';
    $like = '%' . $cari . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

if ($jabatan !== '') {
    $sql .= ' AND jabatan = :jabatan';
    $params[':jabatan'] = $jabatan;
}

$sql .= ' ORDER BY FIELD(jabatan, "Kepala Desa", "Sekdes", "Kaur", "Kadus", "Staff"), nama ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pegawaiList = $stmt->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-5 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-800">Daftar Perangkat &amp; Pegawai <?= e(INSTANSI_NAME) ?></h3>
            <p class="text-xs text-slate-500 mt-0.5">Total terdaftar: <strong><?= count($pegawaiList) ?></strong> pegawai. Pastikan Fingerprint ID cocok dengan ID pada mesin absensi.</p>
        </div>

        <?php if ($currentUser['role'] === 'admin'): ?>
            <a href="<?= e(url('pages/pegawai_tambah.php')) ?>"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition">
                + Tambah Pegawai
            </a>
        <?php endif; ?>
    </div>

    <!-- Filter & Pencarian -->
    <form method="GET" class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row gap-3">
        <input type="text" name="q" value="<?= e($cari) ?>" placeholder="Cari NIK, Nama, Fingerprint ID, atau Username..."
               class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
        <select name="jabatan" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            <option value="">Semua Jabatan</option>
            <?php foreach (['Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff'] as $j): ?>
                <option value="<?= e($j) ?>" <?= $jabatan === $j ? 'selected' : '' ?>><?= e($j) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium transition">Filter</button>
        <?php if ($cari !== '' || $jabatan !== ''): ?>
            <a href="<?= e(url('pages/pegawai.php')) ?>" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm text-center">Reset</a>
        <?php endif; ?>
    </form>

    <!-- Tabel Pegawai -->
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-100 text-slate-600 text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3">Pegawai &amp; NIK</th>
                    <th class="px-4 py-3">Jabatan</th>
                    <th class="px-4 py-3">Fingerprint ID</th>
                    <th class="px-4 py-3">Akun &amp; Role</th>
                    <th class="px-4 py-3">Status</th>
                    <?php if ($currentUser['role'] === 'admin'): ?>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($pegawaiList)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Data pegawai tidak ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pegawaiList as $p): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <?= renderAvatarProfil($p['foto_profil'] ?? null, $p['nama'], 'h-11 w-11', 'text-xs') ?>
                                    <div>
                                        <div class="font-semibold text-slate-800"><?= e($p['nama']) ?></div>
                                        <div class="text-xs text-slate-500 font-mono">NIK: <?= e($p['nik']) ?></div>
                                        <?php if (!empty($p['catatan_kondisi'])): ?>
                                            <div class="mt-1 inline-block text-[11px] px-2 py-0.5 rounded bg-amber-100 text-amber-900">
                                                Catatan: <?= e($p['catatan_kondisi']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-slate-700"><?= e($p['jabatan']) ?></div>
                                <?php if (!empty($p['sub_jabatan'])): ?>
                                    <div class="text-xs text-slate-500"><?= e($p['sub_jabatan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5">
                                <?php if (!empty($p['fingerprint_id'])): ?>
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-mono text-xs font-semibold">
                                        <?= e($p['fingerprint_id']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400 italic">Belum diset</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="text-xs font-mono text-slate-700">@<?= e($p['username']) ?></div>
                                <div class="text-xs text-slate-500"><?= e(labelRole($p['role'])) ?></div>
                            </td>
                            <td class="px-4 py-3.5">
                                <?php if ((int)$p['status_aktif'] === 1): ?>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <a href="<?= e(url('pages/pegawai_edit.php?id=' . (int)$p['id'])) ?>"
                                       class="inline-block px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-semibold">
                                        Edit
                                    </a>
                                    <?php if ((int)$p['id'] !== (int)$currentUser['id']): ?>
                                        <form action="<?= e(url('proses/pegawai_hapus.php')) ?>" method="POST" class="inline"
                                              onsubmit="return confirm('Yakin ingin menghapus pegawai <?= e($p['nama']) ?>? Semua riwayat absensinya juga akan terhapus.');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                                Hapus
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
