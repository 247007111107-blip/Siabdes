<?php
// File ini untuk template header, sidebar navigasi, dan notifikasi flash pada seluruh halaman internal SIABDES

$currentUser = $currentUser ?? requireLogin();
$pageTitle   = $pageTitle ?? APP_FULL_NAME;
$activeMenu  = $activeMenu ?? '';

// Sinkronisasi foto_profil ke session jika user login sebelum fitur foto profil ditambahkan
if (!array_key_exists('foto_profil', $currentUser)) {
    ensureFotoProfilColumn($pdo);
    $stmtFp = $pdo->prepare('SELECT foto_profil FROM pegawai WHERE id = :id LIMIT 1');
    $stmtFp->execute([':id' => (int)$currentUser['id']]);
    $fotoDb = $stmtFp->fetchColumn();
    $currentUser['foto_profil'] = $fotoDb !== false ? $fotoDb : null;
    $_SESSION['user']['foto_profil'] = $currentUser['foto_profil'];
}

// Hitung pengajuan pending untuk badge notifikasi Admin & Kepala Desa
$pendingManualCount = 0;
$pendingDinasCount  = 0;
$pendingIzinCount   = 0;
if (in_array($currentUser['role'], ['admin', 'kepala_desa'], true)) {
    ensureExtendedSchema($pdo);
    $pendingManualCount = (int)$pdo->query("SELECT COUNT(*) FROM absensi_manual WHERE status_approval = 'MENUNGGU'")->fetchColumn();
    $pendingDinasCount  = (int)$pdo->query("SELECT COUNT(*) FROM dinas_luar WHERE status_approval = 'MENUNGGU'")->fetchColumn();
    $pendingIzinCount   = (int)$pdo->query("SELECT COUNT(*) FROM izin_cuti WHERE status_approval = 'MENUNGGU'")->fetchColumn();
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_FULL_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url(APP_LOGO)) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
<div class="flex min-h-screen">
    <!-- Sidebar Desktop (Sticky 100vh) & Mobile Drawer -->
    <aside id="sidebar" class="no-print fixed inset-y-0 left-0 z-40 w-64 bg-emerald-950 text-emerald-50 transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 transition-transform duration-200 flex flex-col overflow-y-auto sidebar-scroll">
        <div class="px-5 py-5 border-b border-emerald-900 flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa Neglasari" class="h-10 w-10 object-contain shrink-0 drop-shadow-sm">
                    <div>
                        <h1 class="text-base font-bold tracking-wide text-white leading-tight">SIABDES</h1>
                        <p class="text-[11px] text-emerald-300 leading-tight">Desa Neglasari &bull; Jatiwaras</p>
                    </div>
                </div>
            </div>
            <button type="button" onclick="toggleSidebar()" class="lg:hidden text-emerald-200 hover:text-white p-1" aria-label="Tutup Menu">&times;</button>
        </div>

        <nav class="px-3 py-4 space-y-1 text-sm">
            <?php
            $navClass = function (string $key) use ($activeMenu): string {
                return $activeMenu === $key
                    ? 'flex items-center justify-between px-3 py-2.5 rounded-lg bg-emerald-800 text-white font-semibold'
                    : 'flex items-center justify-between px-3 py-2.5 rounded-lg text-emerald-100 hover:bg-emerald-900/70 transition';
            };
            ?>
            <a href="<?= e(url('pages/dashboard.php')) ?>" class="<?= $navClass('dashboard') ?>">
                <span>Dashboard</span>
            </a>
            <a href="<?= e(url('jadwal_sholat.php')) ?>" class="<?= $navClass('jadwal_sholat') ?>">
                <span>Jadwal Sholat</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-emerald-400">Absensi Hybrid</div>
            <a href="<?= e(url('pages/absen.php')) ?>" class="<?= $navClass('absen') ?>">
                <span>Riwayat Absensi</span>
            </a>
            <a href="<?= e(url('pages/qr_absen.php')) ?>" class="<?= $navClass('qr_absen') ?>">
                <span>Absen QR Code</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-sky-400 text-sky-950 font-bold">QR</span>
            </a>
            <a href="<?= e(url('pages/absen_manual.php')) ?>" class="<?= $navClass('absen_manual') ?>">
                <span>Absen Manual Darurat</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-400 text-amber-950 font-bold">WEB</span>
            </a>
            <a href="<?= e(url('pages/dinas_luar.php')) ?>" class="<?= $navClass('dinas_luar') ?>">
                <span>Dinas Luar / Tugas Luar</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-400 text-indigo-950 font-bold">DL</span>
            </a>
            <a href="<?= e(url('pages/izin_cuti.php')) ?>" class="<?= $navClass('izin_cuti') ?>">
                <span>Izin, Sakit &amp; Cuti</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-teal-400 text-teal-950 font-bold">IC</span>
            </a>
            <a href="<?= e(url('pages/hari_libur.php')) ?>" class="<?= $navClass('hari_libur') ?>">
                <span>Kalender Hari Libur</span>
            </a>

            <?php if (in_array($currentUser['role'], ['admin', 'kepala_desa'], true)): ?>
                <a href="<?= e(url('pages/qr_display.php')) ?>" class="<?= $navClass('qr_display') ?>">
                    <span>Display QR Kantor</span>
                </a>
                <a href="<?= e(url('pages/absen_manual_approve.php')) ?>" class="<?= $navClass('absen_approve') ?>">
                    <span>Verifikasi Manual</span>
                    <?php if ($pendingManualCount > 0): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-rose-500 text-white font-bold"><?= $pendingManualCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= e(url('pages/dinas_luar_approve.php')) ?>" class="<?= $navClass('dinas_approve') ?>">
                    <span>Verifikasi Dinas Luar</span>
                    <?php if ($pendingDinasCount > 0): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-500 text-white font-bold"><?= $pendingDinasCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= e(url('pages/izin_cuti_approve.php')) ?>" class="<?= $navClass('izin_approve') ?>">
                    <span>Verifikasi Izin &amp; Cuti</span>
                    <?php if ($pendingIzinCount > 0): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-teal-500 text-white font-bold"><?= $pendingIzinCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if ($currentUser['role'] === 'admin'): ?>
                <a href="<?= e(url('pages/fingerprint_import.php')) ?>" class="<?= $navClass('fingerprint') ?>">
                    <span>Import Fingerprint</span>
                </a>
            <?php endif; ?>

            <?php if (in_array($currentUser['role'], ['admin', 'kepala_desa'], true)): ?>
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-emerald-400">Administrasi Desa</div>
                <a href="<?= e(url('pages/pegawai.php')) ?>" class="<?= $navClass('pegawai') ?>">
                    <span>Data Pegawai</span>
                </a>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="<?= e(url('pages/jadwal.php')) ?>" class="<?= $navClass('jadwal') ?>">
                        <span>Jadwal &amp; Radius Kantor</span>
                    </a>
                <?php endif; ?>
                <a href="<?= e(url('laporan/laporan.php')) ?>" class="<?= $navClass('laporan') ?>">
                    <span>Laporan &amp; Export</span>
                </a>
                <a href="<?= e(url('pages/audit_log.php')) ?>" class="<?= $navClass('audit_log') ?>">
                    <span>Audit Log Aktivitas</span>
                </a>
            <?php endif; ?>

            <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-emerald-400">Akun Saya</div>
            <a href="<?= e(url('pages/profil.php')) ?>" class="<?= $navClass('profil') ?>">
                <span>Profil &amp; Ganti Password</span>
            </a>
        </nav>

        <div class="mx-3 mt-3 mb-5 p-3.5 rounded-xl border border-emerald-800/80 bg-emerald-900/40">
            <a href="<?= e(url('pages/profil.php')) ?>" class="flex items-center gap-3 mb-3 hover:opacity-90 transition">
                <?= renderAvatarProfil($currentUser['foto_profil'] ?? null, $currentUser['nama'], 'h-10 w-10', 'text-xs') ?>
                <div class="min-w-0">
                    <div class="text-[11px] text-emerald-300 truncate"><?= e(labelRole($currentUser['role'])) ?></div>
                    <div class="text-sm font-semibold text-white truncate"><?= e($currentUser['nama']) ?></div>
                    <div class="text-[11px] text-emerald-400 truncate"><?= e($currentUser['jabatan']) ?></div>
                </div>
            </a>
            <a href="<?= e(url('pages/logout.php')) ?>" class="block text-center text-xs font-semibold py-2 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white transition">
                Keluar (Logout)
            </a>
        </div>
    </aside>

    <!-- Backdrop Mobile -->
    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="no-print fixed inset-0 bg-slate-900/50 z-30 hidden lg:hidden"></div>

    <!-- Konten Utama -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="no-print bg-white border-b border-slate-200 px-4 lg:px-8 py-3.5 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50" aria-label="Buka Menu">
                    &#9776;
                </button>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-800 leading-tight"><?= e($pageTitle) ?></h2>
                    <p class="text-xs text-slate-500"><?= e(APP_FULL_NAME) ?> &bull; <?= e(formatTanggalIndo(date('Y-m-d'))) ?></p>
                </div>
            </div>
            <div class="hidden sm:flex items-center gap-3 text-xs">
                <span class="px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium">
                    <?= e(INSTANSI_NAME) ?> &bull; Kec. Jatiwaras
                </span>
                <?= renderAvatarProfil($currentUser['foto_profil'] ?? null, $currentUser['nama'], 'h-9 w-9', 'text-xs') ?>
            </div>
        </header>

        <main class="flex-1 p-4 lg:p-8 max-w-7xl w-full mx-auto">
            <?php if ($flash): ?>
                <?php
                $flashColors = [
                    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                    'error'   => 'bg-rose-50 border-rose-200 text-rose-800',
                    'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                    'info'    => 'bg-sky-50 border-sky-200 text-sky-800',
                ];
                $fClass = $flashColors[$flash['type']] ?? $flashColors['info'];
                ?>
                <div class="no-print mb-5 px-4 py-3 rounded-xl border text-sm flex items-center justify-between <?= $fClass ?>">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="ml-4 font-bold opacity-70 hover:opacity-100">&times;</button>
                </div>
            <?php endif; ?>
