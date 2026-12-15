<?php
// File ini untuk halaman Data Pegawai Desa Neglasari:
// - Admin: Full CRUD seluruh data pegawai + lengkapi profil sendiri
// - Kepala Desa: Lihat seluruh perangkat desa + lengkapi/edit data sendiri
// - Pegawai Desa: Lengkapi/edit data profil sendiri + direktori ringkas perangkat desa aktif

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser    = requireLogin();
ensureFotoProfilColumn($pdo);

$isAdmin        = ($currentUser['role'] === 'admin');
$isAdminOrKades = in_array($currentUser['role'], ['admin', 'kepala_desa'], true);
$pageTitle      = $isAdminOrKades ? 'Data Pegawai Desa' : 'Data Pegawai & Profil Saya';
$activeMenu     = 'pegawai';

// Ambil data lengkap user yang sedang login untuk kartu Profil Saya
$stmtSaya = $pdo->prepare('SELECT * FROM pegawai WHERE id = :id LIMIT 1');
$stmtSaya->execute([':id' => (int)$currentUser['id']]);
$profilSaya = $stmtSaya->fetch();

$sayaKurang = [];
if ($profilSaya) {
    if (empty($profilSaya['foto_profil']) || urlFotoProfil($profilSaya['foto_profil']) === null) {
        $sayaKurang[] = 'Pas Foto';
    }
    if (empty($profilSaya['sub_jabatan'])) {
        $sayaKurang[] = 'Rincian Jabatan';
    }
    if (empty($profilSaya['no_hp'])) {
        $sayaKurang[] = 'No. HP';
    }
    if (empty($profilSaya['alamat'])) {
        $sayaKurang[] = 'Alamat';
    }
}

$cari    = trim($_GET['q'] ?? '');
$jabatan = trim($_GET['jabatan'] ?? '');

$sql    = 'SELECT * FROM pegawai WHERE 1=1';
$params = [];

if (!$isAdminOrKades) {
    $sql .= ' AND status_aktif = 1';
}

if ($cari !== '') {
    $sql .= ' AND (nama LIKE :q1 OR nik LIKE :q2 OR username LIKE :q3 OR sub_jabatan LIKE :q4)';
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

<div class="space-y-6">
    <!-- Kartu Profil Saya (Semua Role: Pegawai bisa langsung melengkapi datanya yang masih kosong) -->
    <?php if ($profilSaya): ?>
        <div class="bg-white rounded-2xl shadow-sm border <?= !empty($sayaKurang) ? 'border-amber-300' : 'border-emerald-200' ?> overflow-hidden">
            <div class="p-4 sm:p-5 bg-gradient-to-r from-emerald-50 via-white to-teal-50/70 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <?= renderAvatarProfil($profilSaya['foto_profil'] ?? null, $profilSaya['nama'], 'h-16 w-16', 'text-lg') ?>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Profil Saya</span>
                            <?php if (!empty($sayaKurang)): ?>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[11px] font-bold">
                                    Belum Lengkap: <?= e(implode(', ', $sayaKurang)) ?>
                                </span>
                            <?php else: ?>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold">
                                    Data Lengkap
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-800 truncate mt-0.5"><?= e($profilSaya['nama']) ?></h3>
                        <p class="text-xs sm:text-sm text-slate-600">
                            <?= e($profilSaya['jabatan']) ?><?= !empty($profilSaya['sub_jabatan']) ? ' &bull; ' . e($profilSaya['sub_jabatan']) : '' ?>
                            &bull; NIPD: <span class="font-mono font-semibold"><?= e($profilSaya['nik']) ?></span>
                        </p>
                    </div>
                </div>

                <a href="<?= e(url('pages/profil_saya.php')) ?>"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm shrink-0 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span><?= !empty($sayaKurang) ? 'Lengkapi Data Saya' : 'Edit Profil Saya' ?></span>
                </a>
            </div>

            <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs sm:text-sm">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-slate-500 text-xs">No. HP / WhatsApp</div>
                    <div class="font-semibold text-slate-800 mt-0.5"><?= !empty($profilSaya['no_hp']) ? e($profilSaya['no_hp']) : '<span class="text-amber-700 italic">Belum diisi</span>' ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-slate-500 text-xs">Username Login</div>
                    <div class="font-mono font-semibold text-slate-800 mt-0.5">@<?= e($profilSaya['username']) ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-slate-500 text-xs">Alamat Domisili</div>
                    <div class="font-semibold text-slate-800 mt-0.5"><?= !empty($profilSaya['alamat']) ? e($profilSaya['alamat']) : '<span class="text-amber-700 italic">Belum diisi</span>' ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Daftar Data Pegawai Desa -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-slate-800">Daftar Perangkat &amp; Pegawai <?= e(INSTANSI_NAME) ?></h3>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Total terdaftar: <strong><?= count($pegawaiList) ?></strong> pegawai.
                    <?= $isAdmin ? 'Admin dapat menambah, mengubah, atau menghapus data perangkat desa.' : 'Setiap pegawai dapat melengkapi data pribadinya melalui tombol Edit Profil Saya di atas.' ?>
                </p>
            </div>

            <?php if ($isAdmin): ?>
                <a href="<?= e(url('pages/pegawai_tambah.php')) ?>"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Pegawai</span>
                </a>
            <?php endif; ?>
        </div>

        <!-- Filter & Pencarian -->
        <form method="GET" class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row gap-3">
            <input type="text" name="q" value="<?= e($cari) ?>" placeholder="Cari NIPD, Nama, Jabatan, atau Username..."
                   class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            <select name="jabatan" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                <option value="">Semua Jabatan</option>
                <?php foreach (['Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff'] as $j): ?>
                    <option value="<?= e($j) ?>" <?= $jabatan === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold transition">Filter</button>
            <?php if ($cari !== '' || $jabatan !== ''): ?>
                <a href="<?= e(url('pages/pegawai.php')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm text-center font-medium">Reset</a>
            <?php endif; ?>
        </form>

        <!-- Tabel Pegawai -->
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-sm text-left">
                <thead class="bg-slate-100 text-slate-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">Pegawai &amp; NIPD</th>
                        <th class="px-4 py-3.5">Jabatan</th>
                        <th class="px-4 py-3.5">Kontak &amp; Alamat</th>
                        <?php if ($isAdminOrKades): ?>
                            <th class="px-4 py-3.5">Akun &amp; Role</th>
                            <th class="px-4 py-3.5">Status</th>
                        <?php endif; ?>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($pegawaiList)): ?>
                        <tr>
                            <td colspan="<?= $isAdminOrKades ? 6 : 4 ?>" class="px-4 py-8 text-center text-slate-500">Data pegawai tidak ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pegawaiList as $p): ?>
                            <?php $isSelf = ((int)$p['id'] === (int)$currentUser['id']); ?>
                            <tr class="hover:bg-slate-50 <?= $isSelf ? 'bg-emerald-50/35' : '' ?>">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <?= renderAvatarProfil($p['foto_profil'] ?? null, $p['nama'], 'h-11 w-11', 'text-xs') ?>
                                        <div>
                                            <div class="font-bold text-slate-800">
                                                <?= e($p['nama']) ?>
                                                <?php if ($isSelf): ?>
                                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Anda</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-xs text-slate-500 font-mono">NIPD: <?= e($p['nik']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-700"><?= e($p['jabatan']) ?></div>
                                    <?php if (!empty($p['sub_jabatan'])): ?>
                                        <div class="text-xs text-slate-500"><?= e($p['sub_jabatan']) ?></div>
                                    <?php else: ?>
                                        <div class="text-xs text-slate-400 italic">-</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-medium text-slate-700"><?= !empty($p['no_hp']) ? e($p['no_hp']) : '<span class="text-slate-400 italic">No. HP belum diisi</span>' ?></div>
                                    <div class="text-slate-500 mt-0.5 max-w-xs truncate"><?= !empty($p['alamat']) ? e($p['alamat']) : '<span class="text-slate-400 italic">Alamat belum diisi</span>' ?></div>
                                </td>
                                <?php if ($isAdminOrKades): ?>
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
                                <?php endif; ?>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <?php if ($isAdmin): ?>
                                        <a href="<?= e(url('pages/pegawai_edit.php?id=' . (int)$p['id'])) ?>"
                                           class="inline-block px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-semibold">
                                            Edit
                                        </a>
                                        <?php if (!$isSelf): ?>
                                            <form action="<?= e(url('proses/pegawai_hapus.php')) ?>" method="POST" class="inline"
                                                  onsubmit="return confirm('Yakin ingin menghapus pegawai <?= e($p['nama']) ?>? Semua riwayat absensinya juga akan terhapus.');">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php elseif ($isSelf): ?>
                                        <a href="<?= e(url('pages/profil_saya.php')) ?>"
                                           class="inline-block px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold">
                                            Edit Profil Saya
                                        </a>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
