<?php
// File ini untuk template header, sidebar navigasi berikon lengkap, variasi warna navbar, dan notifikasi flash pada seluruh halaman internal SIABDES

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

// Kumpulan ikon SVG tiap fitur + warna aksen halaman untuk Sidebar & Header Navbar
$menuIcons = [
    'dashboard'     => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>',
    'jadwal_sholat' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" /><path stroke-linecap="round" stroke-linejoin="round" d="M17 5l.4 1.2L18.6 6.6l-1.2.4L17 8.2l-.4-1.2-1.2-.4 1.2-.4L17 5z" /></svg>',
    'absen'         => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>',
    'qr_absen'      => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 3h3m3 0h-3m0 0v3m0-3v-3" /></svg>',
    'absen_manual'  => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>',
    'dinas_luar'    => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>',
    'izin_cuti'     => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>',
    'hari_libur'    => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" /></svg>',
    'qr_display'    => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>',
    'absen_approve' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>',
    'dinas_approve' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
    'izin_approve'  => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>',
    'fingerprint'   => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" /></svg>',
    'pegawai'       => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-4a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z" /></svg>',
    'jadwal'        => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
    'laporan'       => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
    'audit_log'     => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
    'profil'        => '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
];

$headerBadgeColors = [
    'dashboard'     => 'from-emerald-600 to-teal-600',
    'jadwal_sholat' => 'from-amber-500 to-orange-600',
    'absen'         => 'from-emerald-600 to-green-700',
    'qr_absen'      => 'from-sky-500 to-blue-600',
    'absen_manual'  => 'from-amber-500 to-amber-600',
    'dinas_luar'    => 'from-indigo-500 to-purple-600',
    'izin_cuti'     => 'from-teal-500 to-emerald-600',
    'hari_libur'    => 'from-rose-500 to-pink-600',
    'qr_display'    => 'from-cyan-500 to-sky-600',
    'absen_approve' => 'from-rose-500 to-amber-600',
    'dinas_approve' => 'from-indigo-600 to-blue-700',
    'izin_approve'  => 'from-teal-600 to-cyan-700',
    'fingerprint'   => 'from-teal-600 to-emerald-700',
    'pegawai'       => 'from-emerald-600 to-cyan-700',
    'jadwal'        => 'from-amber-500 to-emerald-600',
    'laporan'       => 'from-sky-600 to-indigo-700',
    'audit_log'     => 'from-slate-600 to-slate-800',
    'profil'        => 'from-emerald-600 to-teal-700',
];
$headerIconSvg   = $menuIcons[$activeMenu] ?? $menuIcons['dashboard'];
$headerIconColor = $headerBadgeColors[$activeMenu] ?? 'from-emerald-600 to-teal-600';

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_FULL_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url(APP_LOGO)) ?>">
    <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/icons/apple-touch-icon.png')) ?>">
    <meta name="theme-color" content="#064e3b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SIABDES">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=3')) ?>">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
<div class="min-h-screen">
    <!-- Sidebar Fixed Penuh di Desktop & Drawer Fixed di Mobile -->
    <aside id="sidebar" class="no-print fixed inset-y-0 left-0 z-40 w-[84vw] max-w-[300px] lg:w-72 h-screen bg-gradient-to-b from-emerald-950 via-[#042f2e] to-slate-950 text-emerald-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col overflow-y-auto sidebar-scroll shadow-2xl lg:shadow-lg border-r border-emerald-900/60">
        <!-- Brand Header Sidebar -->
        <div class="px-5 py-5 border-b border-emerald-800/70 bg-gradient-to-r from-emerald-900/70 via-teal-900/40 to-transparent flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="p-1.5 rounded-2xl bg-white/10 border border-white/15 shadow-inner shrink-0">
                    <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa Neglasari" class="h-12 w-12 object-contain drop-shadow-md">
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h1 class="text-xl font-extrabold tracking-wide text-white leading-tight">SIABDES</h1>
                        <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                    </div>
                    <p class="text-xs font-medium text-emerald-200 leading-snug mt-0.5">Desa Neglasari &bull; Jatiwaras</p>
                </div>
            </div>
            <button type="button" onclick="toggleSidebar()" class="lg:hidden text-emerald-200 hover:text-white p-1.5 text-xl" aria-label="Tutup Menu">&times;</button>
        </div>

        <nav class="px-3.5 py-4 space-y-1.5 text-[15px]">
            <?php
            $navClass = function (string $key) use ($activeMenu): string {
                return $activeMenu === $key
                    ? 'group flex items-center justify-between px-3.5 py-3 rounded-xl bg-gradient-to-r from-emerald-800/95 to-teal-800/75 text-white font-bold shadow-md border-l-4 border-amber-400'
                    : 'group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-emerald-100/95 hover:bg-white/10 hover:text-white font-medium transition';
            };
            $iconBoxClass = function (string $key, string $tint) use ($activeMenu): string {
                return $activeMenu === $key
                    ? 'h-8 w-8 rounded-lg bg-amber-400 text-emerald-950 flex items-center justify-center shrink-0 shadow-sm'
                    : 'h-8 w-8 rounded-lg ' . $tint . ' flex items-center justify-center shrink-0 group-hover:scale-105 transition';
            };
            ?>

            <a href="<?= e(url('pages/dashboard.php')) ?>" class="<?= $navClass('dashboard') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('dashboard', 'bg-emerald-500/20 text-emerald-300') ?>"><?= $menuIcons['dashboard'] ?></span>
                    <span class="truncate">Dashboard</span>
                </span>
            </a>

            <a href="<?= e(url('jadwal_sholat.php')) ?>" class="<?= $navClass('jadwal_sholat') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('jadwal_sholat', 'bg-amber-400/20 text-amber-300') ?>"><?= $menuIcons['jadwal_sholat'] ?></span>
                    <span class="truncate">Jadwal Sholat</span>
                </span>
            </a>

            <div class="pt-3 pb-1 px-2 text-xs font-bold uppercase tracking-wider text-amber-300/90 flex items-center gap-2">
                <span class="h-px flex-1 bg-emerald-800"></span>
                <span>Absensi Hybrid</span>
                <span class="h-px flex-1 bg-emerald-800"></span>
            </div>

            <a href="<?= e(url('pages/absen.php')) ?>" class="<?= $navClass('absen') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('absen', 'bg-emerald-500/20 text-emerald-300') ?>"><?= $menuIcons['absen'] ?></span>
                    <span class="truncate">Riwayat Absensi</span>
                </span>
            </a>

            <a href="<?= e(url('pages/qr_absen.php')) ?>" class="<?= $navClass('qr_absen') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('qr_absen', 'bg-sky-400/20 text-sky-300') ?>"><?= $menuIcons['qr_absen'] ?></span>
                    <span class="truncate">Absen QR Code</span>
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-md bg-sky-400 text-sky-950 font-extrabold shrink-0">QR</span>
            </a>

            <a href="<?= e(url('pages/absen_manual.php')) ?>" class="<?= $navClass('absen_manual') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('absen_manual', 'bg-amber-400/20 text-amber-300') ?>"><?= $menuIcons['absen_manual'] ?></span>
                    <span class="truncate">Absen Manual</span>
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-md bg-amber-400 text-amber-950 font-extrabold shrink-0">WEB</span>
            </a>

            <a href="<?= e(url('pages/dinas_luar.php')) ?>" class="<?= $navClass('dinas_luar') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('dinas_luar', 'bg-indigo-400/25 text-indigo-200') ?>"><?= $menuIcons['dinas_luar'] ?></span>
                    <span class="truncate">Dinas Luar</span>
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-md bg-indigo-400 text-indigo-950 font-extrabold shrink-0">DL</span>
            </a>
            <a href="<?= e(url('pages/izin_cuti.php')) ?>" class="<?= $navClass('izin_cuti') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('izin_cuti', 'bg-teal-400/20 text-teal-300') ?>"><?= $menuIcons['izin_cuti'] ?></span>
                    <span class="truncate">Izin, Sakit &amp; Cuti</span>
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-md bg-teal-400 text-teal-950 font-extrabold shrink-0">IC</span>
            </a>

            <a href="<?= e(url('pages/hari_libur.php')) ?>" class="<?= $navClass('hari_libur') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('hari_libur', 'bg-rose-400/20 text-rose-300') ?>"><?= $menuIcons['hari_libur'] ?></span>
                    <span class="truncate">Kalender Libur</span>
                </span>
            </a>

            <?php if (in_array($currentUser['role'], ['admin', 'kepala_desa'], true)): ?>
                <a href="<?= e(url('pages/qr_display.php')) ?>" class="<?= $navClass('qr_display') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('qr_display', 'bg-cyan-400/20 text-cyan-300') ?>"><?= $menuIcons['qr_display'] ?></span>
                        <span class="truncate">Display QR Kantor</span>
                    </span>
                </a>

                <a href="<?= e(url('pages/absen_manual_approve.php')) ?>" class="<?= $navClass('absen_approve') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('absen_approve', 'bg-rose-400/20 text-rose-300') ?>"><?= $menuIcons['absen_approve'] ?></span>
                        <span class="truncate">Verifikasi Manual</span>
                    </span>
                    <?php if ($pendingManualCount > 0): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-rose-500 text-white font-bold shrink-0"><?= $pendingManualCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?= e(url('pages/dinas_luar_approve.php')) ?>" class="<?= $navClass('dinas_approve') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('dinas_approve', 'bg-indigo-400/25 text-indigo-200') ?>"><?= $menuIcons['dinas_approve'] ?></span>
                        <span class="truncate">Verifikasi Dinas</span>
                    </span>
                    <?php if ($pendingDinasCount > 0): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-500 text-white font-bold shrink-0"><?= $pendingDinasCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= e(url('pages/izin_cuti_approve.php')) ?>" class="<?= $navClass('izin_approve') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('izin_approve', 'bg-teal-400/20 text-teal-300') ?>"><?= $menuIcons['izin_approve'] ?></span>
                        <span class="truncate">Verifikasi Izin/Cuti</span>
                    </span>
                    <?php if ($pendingIzinCount > 0): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-teal-500 text-white font-bold shrink-0"><?= $pendingIzinCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if ($currentUser['role'] === 'admin'): ?>
                <a href="<?= e(url('pages/fingerprint_import.php')) ?>" class="<?= $navClass('fingerprint') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('fingerprint', 'bg-teal-400/20 text-teal-300') ?>"><?= $menuIcons['fingerprint'] ?></span>
                        <span class="truncate">Import Fingerprint</span>
                    </span>
                </a>
            <?php endif; ?>

            <div class="pt-3 pb-1 px-2 text-xs font-bold uppercase tracking-wider text-amber-300/90 flex items-center gap-2">
                <span class="h-px flex-1 bg-emerald-800"></span>
                <span>Administrasi Desa</span>
                <span class="h-px flex-1 bg-emerald-800"></span>
            </div>

            <a href="<?= e(url('pages/pegawai.php')) ?>" class="<?= $navClass('pegawai') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('pegawai', 'bg-emerald-400/20 text-emerald-300') ?>"><?= $menuIcons['pegawai'] ?></span>
                    <span class="truncate"><?= in_array($currentUser['role'], ['admin', 'kepala_desa'], true) ? 'Data Pegawai' : 'Data Pegawai / Profil' ?></span>
                </span>
            </a>

            <?php if ($currentUser['role'] === 'admin'): ?>
                <a href="<?= e(url('pages/jadwal.php')) ?>" class="<?= $navClass('jadwal') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('jadwal', 'bg-amber-400/20 text-amber-300') ?>"><?= $menuIcons['jadwal'] ?></span>
                        <span class="truncate">Jadwal &amp; Radius</span>
                    </span>
                </a>
            <?php endif; ?>

            <?php if (in_array($currentUser['role'], ['admin', 'kepala_desa'], true)): ?>
                <a href="<?= e(url('laporan/laporan.php')) ?>" class="<?= $navClass('laporan') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('laporan', 'bg-sky-400/20 text-sky-300') ?>"><?= $menuIcons['laporan'] ?></span>
                        <span class="truncate">Laporan &amp; Export</span>
                    </span>
                </a>
                <a href="<?= e(url('pages/audit_log.php')) ?>" class="<?= $navClass('audit_log') ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="<?= $iconBoxClass('audit_log', 'bg-slate-400/20 text-slate-300') ?>"><?= $menuIcons['audit_log'] ?></span>
                        <span class="truncate">Audit Log</span>
                    </span>
                </a>
            <?php endif; ?>

            <div class="pt-3 pb-1 px-2 text-xs font-bold uppercase tracking-wider text-amber-300/90 flex items-center gap-2">
                <span class="h-px flex-1 bg-emerald-800"></span>
                <span>Akun Saya</span>
                <span class="h-px flex-1 bg-emerald-800"></span>
            </div>

            <a href="<?= e(url('pages/profil_saya.php')) ?>" class="<?= $navClass('profil') ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="<?= $iconBoxClass('profil', 'bg-emerald-400/20 text-emerald-300') ?>"><?= $menuIcons['profil'] ?></span>
                    <span class="truncate">Profil &amp; Password</span>
                </span>
            </a>
        </nav>

        <!-- Kartu Profil Pengguna & Tombol Keluar -->
        <div class="mx-3.5 mt-3 mb-5 p-4 rounded-2xl border border-emerald-700/60 bg-gradient-to-br from-emerald-900/70 to-slate-900/80 shadow-inner">
            <a href="<?= e(url('pages/profil_saya.php')) ?>" class="flex items-center gap-3 mb-3.5 group" title="Klik untuk melengkapi / edit profil Anda">
                <?= renderAvatarProfil($currentUser['foto_profil'] ?? null, $currentUser['nama'], 'h-12 w-12', 'text-sm') ?>
                <div class="min-w-0">
                    <div class="text-xs text-amber-300 font-semibold truncate"><?= e(labelRole($currentUser['role'])) ?></div>
                    <div class="text-base font-bold text-white group-hover:text-amber-200 transition truncate"><?= e($currentUser['nama']) ?></div>
                    <div class="text-xs text-emerald-300 truncate"><?= e($currentUser['jabatan']) ?> &bull; Edit Profil</div>
                </div>
            </a>
            <a href="<?= e(url('pages/logout.php')) ?>" class="flex items-center justify-center gap-2 text-sm font-bold py-2.5 px-3 rounded-xl bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-500 hover:to-rose-600 text-white shadow transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>Keluar (Logout)</span>
            </a>
        </div>
    </aside>

    <!-- Backdrop Mobile -->
    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="no-print fixed inset-0 bg-slate-900/60 backdrop-blur-[2px] z-30 hidden lg:hidden"></div>

    <!-- Konten Utama (Offset kiri mengikuti Sidebar Fixed di Desktop) -->
    <div class="siabdes-content-wrap min-h-screen flex flex-col min-w-0 lg:pl-72">
        <!-- Top Navbar Fixed (Selalu Diam di Atas Saat Halaman Digulir) -->
        <header class="no-print fixed top-0 right-0 left-0 lg:left-72 z-30 bg-gradient-to-r from-white/95 via-emerald-50/95 to-teal-50/95 backdrop-blur-md border-b border-emerald-200/80 shadow-sm">
            <div class="h-1 w-full bg-gradient-to-r from-emerald-600 via-teal-500 to-amber-400"></div>
            <div class="px-3.5 sm:px-6 lg:px-8 py-3 sm:py-3.5 flex items-center justify-between gap-2">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="toggleSidebar()" class="lg:hidden h-10 w-10 flex items-center justify-center rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 hover:bg-emerald-100 shrink-0 text-lg shadow-sm" aria-label="Buka Menu">
                        &#9776;
                    </button>
                    <!-- Ikon Halaman Aktif -->
                    <div class="hidden sm:flex h-10 w-10 rounded-xl bg-gradient-to-br <?= $headerIconColor ?> text-white items-center justify-center shadow-md shrink-0">
                        <?= $headerIconSvg ?>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-xl font-extrabold text-slate-800 leading-tight truncate"><?= e($pageTitle) ?></h2>
                        <p class="text-[11px] sm:text-sm text-slate-600 truncate flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-emerald-600 shrink-0 hidden sm:inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span class="truncate"><?= e(INSTANSI_NAME) ?> &bull; <?= e(formatTanggalIndo(date('Y-m-d'))) ?></span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 sm:gap-3 text-sm shrink-0">
                    <button type="button" onclick="installSiabdesApp()"
                            class="js-pwa-install-btn hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-400 hover:bg-amber-300 text-emerald-950 font-bold text-xs shadow-sm transition"
                            title="Install SIABDES sebagai aplikasi di perangkat ini">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                        </svg>
                        <span>Install App</span>
                    </button>
                    <span class="hidden md:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-gradient-to-r from-emerald-700 to-teal-700 text-white shadow-sm font-semibold text-xs sm:text-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-amber-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Desa Neglasari &bull; Kec. Jatiwaras</span>
                    </span>
                    <?= renderAvatarProfil($currentUser['foto_profil'] ?? null, $currentUser['nama'], 'h-9 w-9 sm:h-11 sm:w-11', 'text-xs sm:text-sm') ?>
                </div>
            </div>
        </header>

        <main class="siabdes-main flex-1 pt-20 sm:pt-24 px-3.5 sm:px-5 lg:px-8 pb-24 lg:pb-8 max-w-7xl w-full mx-auto">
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
                <div class="no-print mb-5 px-4 py-3.5 rounded-xl border text-sm sm:text-base font-medium flex items-center justify-between <?= $fClass ?>">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="ml-4 font-bold opacity-70 hover:opacity-100">&times;</button>
                </div>
            <?php endif; ?>
