<?php
// File ini untuk menampilkan halaman Dashboard SIABDES (ringkasan statistik Admin/Kepala Desa dan status harian Pegawai)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser    = requireLogin();
$pageTitle      = 'Dashboard';
$activeMenu     = 'dashboard';
$isAdminOrKades = in_array($currentUser['role'], ['admin', 'kepala_desa'], true);

$hariIni     = date('Y-m-d');
$jadwal      = getJadwalKerja($pdo);
$liburToday  = getHariLiburInfo($hariIni, $pdo);
$sunda       = sapaanSunda();
$bgKantorUrl = url('assets/img/kantor_desa_neglasari.jpg');

if ($isAdminOrKades) {
    ensureFotoProfilColumn($pdo);
    ensureExtendedSchema($pdo);

    $totalPegawai = (int)$pdo->query('SELECT COUNT(*) FROM pegawai WHERE status_aktif = 1')->fetchColumn();

    $stmtTepat = $pdo->prepare(
        "SELECT COUNT(DISTINCT a.pegawai_id)
         FROM absensi a
         JOIN pegawai p ON p.id = a.pegawai_id AND p.status_aktif = 1
         WHERE a.tanggal = :tgl AND a.status_kehadiran = 'TEPAT_WAKTU'"
    );
    $stmtTepat->execute([':tgl' => $hariIni]);
    $tepatWaktuHariIni = (int)$stmtTepat->fetchColumn();

    $stmtTelat = $pdo->prepare(
        "SELECT COUNT(DISTINCT a.pegawai_id)
         FROM absensi a
         JOIN pegawai p ON p.id = a.pegawai_id AND p.status_aktif = 1
         WHERE a.tanggal = :tgl AND a.status_kehadiran = 'TERLAMBAT'"
    );
    $stmtTelat->execute([':tgl' => $hariIni]);
    $telatHariIni = (int)$stmtTelat->fetchColumn();

    $pendingManual = (int)$pdo->query("SELECT COUNT(*) FROM absensi_manual WHERE status_approval = 'MENUNGGU'")->fetchColumn();

    $stmtPendingToday = $pdo->prepare(
        "SELECT COUNT(DISTINCT am.pegawai_id)
         FROM absensi_manual am
         JOIN pegawai p ON p.id = am.pegawai_id AND p.status_aktif = 1
         LEFT JOIN absensi a ON a.pegawai_id = am.pegawai_id AND a.tanggal = :tgl1
         WHERE am.tanggal = :tgl2 AND am.status_approval = 'MENUNGGU' AND a.id IS NULL"
    );
    $stmtPendingToday->execute([':tgl1' => $hariIni, ':tgl2' => $hariIni]);
    $pendingTodayCount = (int)$stmtPendingToday->fetchColumn();

    $belumHadirHariIni = max(0, $totalPegawai - $tepatWaktuHariIni - $telatHariIni - $pendingTodayCount);
    $persenTepat       = $totalPegawai > 0 ? (int)round(($tepatWaktuHariIni / $totalPegawai) * 100) : 0;
    $persenTelat       = $totalPegawai > 0 ? (int)round(($telatHariIni / $totalPegawai) * 100) : 0;

    $stmtListPending = $pdo->query(
        "SELECT am.id, am.tanggal, am.waktu_pengajuan, am.jenis, am.alasan, p.nama, p.jabatan, p.foto_profil
         FROM absensi_manual am
         JOIN pegawai p ON p.id = am.pegawai_id
         WHERE am.status_approval = 'MENUNGGU'
         ORDER BY am.created_at DESC
         LIMIT 5"
    );
    $listPending = $stmtListPending->fetchAll();

    $pendingDinas = (int)$pdo->query("SELECT COUNT(*) FROM dinas_luar WHERE status_approval = 'MENUNGGU'")->fetchColumn();
    $listPendingDinas = $pdo->query(
        "SELECT dl.id, dl.tanggal_mulai, dl.tanggal_selesai, dl.tujuan_instansi, dl.kota_lokasi, p.nama, p.jabatan, p.foto_profil
         FROM dinas_luar dl
         JOIN pegawai p ON p.id = dl.pegawai_id
         WHERE dl.status_approval = 'MENUNGGU'
         ORDER BY dl.created_at DESC
         LIMIT 5"
    )->fetchAll();

    $pendingIzin = (int)$pdo->query("SELECT COUNT(*) FROM izin_cuti WHERE status_approval = 'MENUNGGU'")->fetchColumn();
    $listPendingIzin = $pdo->query(
        "SELECT ic.id, ic.jenis, ic.tanggal_mulai, ic.tanggal_selesai, p.nama, p.jabatan, p.foto_profil
         FROM izin_cuti ic
         JOIN pegawai p ON p.id = ic.pegawai_id
         WHERE ic.status_approval = 'MENUNGGU'
         ORDER BY ic.created_at DESC
         LIMIT 5"
    )->fetchAll();

    // Daftar seluruh pegawai aktif beserta status kehadirannya hari ini (Tepat waktu, Terlambat, Pending Manual, Belum hadir)
    $stmtDaftarToday = $pdo->prepare(
        "SELECT p.id, p.nama, p.jabatan, p.sub_jabatan, p.foto_profil,
                a.jam_masuk, a.jam_pulang, a.metode, a.status_kehadiran, a.menit_terlambat,
                (SELECT COUNT(*) FROM absensi_manual am
                 WHERE am.pegawai_id = p.id AND am.tanggal = :tgl1 AND am.status_approval = 'MENUNGGU') AS has_pending
         FROM pegawai p
         LEFT JOIN absensi a ON a.pegawai_id = p.id AND a.tanggal = :tgl2
         WHERE p.status_aktif = 1
         ORDER BY
            CASE
                WHEN a.status_kehadiran = 'TEPAT_WAKTU' THEN 1
                WHEN a.status_kehadiran = 'TERLAMBAT' THEN 2
                WHEN (SELECT COUNT(*) FROM absensi_manual am2 WHERE am2.pegawai_id = p.id AND am2.tanggal = :tgl3 AND am2.status_approval = 'MENUNGGU') > 0 THEN 3
                ELSE 4
            END,
            a.jam_masuk ASC,
            p.nama ASC"
    );
    $stmtDaftarToday->execute([':tgl1' => $hariIni, ':tgl2' => $hariIni, ':tgl3' => $hariIni]);
    $daftarAbsensiHariIni = $stmtDaftarToday->fetchAll();
} else {
    $stmtMyToday = $pdo->prepare('SELECT * FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
    $stmtMyToday->execute([':pid' => $currentUser['id'], ':tgl' => $hariIni]);
    $myToday = $stmtMyToday->fetch();

    $bulanIni = date('Y-m') . '%';
    $stmtMyMonth = $pdo->prepare(
        'SELECT
            SUM(CASE WHEN status_kehadiran IN ("TEPAT_WAKTU", "TERLAMBAT") THEN 1 ELSE 0 END) AS total_hadir,
            SUM(CASE WHEN status_kehadiran = "TERLAMBAT" THEN 1 ELSE 0 END) AS total_telat,
            SUM(CASE WHEN metode = "QR_CODE" THEN 1 ELSE 0 END) AS total_qr,
            SUM(CASE WHEN metode = "DINAS_LUAR" THEN 1 ELSE 0 END) AS total_dl,
            SUM(CASE WHEN metode = "MANUAL" THEN 1 ELSE 0 END) AS total_manual,
            SUM(CASE WHEN status_kehadiran IN ("IZIN", "SAKIT", "CUTI") THEN 1 ELSE 0 END) AS total_izin
         FROM absensi
         WHERE pegawai_id = :pid AND tanggal LIKE :bln'
    );
    $stmtMyMonth->execute([':pid' => $currentUser['id'], ':bln' => $bulanIni]);
    $myStats = $stmtMyMonth->fetch();

    $stmtMyPending = $pdo->prepare("SELECT COUNT(*) FROM absensi_manual WHERE pegawai_id = :pid AND status_approval = 'MENUNGGU'");
    $stmtMyPending->execute([':pid' => $currentUser['id']]);
    $myPendingCount = (int)$stmtMyPending->fetchColumn();

    $stmtMyPendingDl = $pdo->prepare("SELECT COUNT(*) FROM dinas_luar WHERE pegawai_id = :pid AND status_approval = 'MENUNGGU'");
    $stmtMyPendingDl->execute([':pid' => $currentUser['id']]);
    $myPendingDlCount = (int)$stmtMyPendingDl->fetchColumn();

    $stmtMyPendingIc = $pdo->prepare("SELECT COUNT(*) FROM izin_cuti WHERE pegawai_id = :pid AND status_approval = 'MENUNGGU'");
    $stmtMyPendingIc->execute([':pid' => $currentUser['id']]);
    $myPendingIcCount = (int)$stmtMyPendingIc->fetchColumn();
}

require_once __DIR__ . '/layout_header.php';
?>

<!-- Banner Sambutan Khas Desa Sunda & Profil Kantor Desa Neglasari -->
<div class="mb-6 relative rounded-2xl overflow-hidden text-white shadow-md border border-emerald-900/40 bg-emerald-950">
    <!-- Background Foto Asli Kantor Desa Neglasari -->
    <div class="absolute inset-0 bg-cover bg-center"
         style="background-image: url('<?= e($bgKantorUrl) ?>');"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-900/85 to-emerald-950/65"></div>

    <div class="relative z-10 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <!-- Pas Foto Profil Formal Pegawai -->
            <?= renderAvatarProfil($currentUser['foto_profil'] ?? null, $currentUser['nama'], 'h-16 w-16 sm:h-20 sm:w-20', 'text-xl') ?>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-300 text-[11px] font-bold uppercase tracking-wider">
                        <?= e($sunda['pembuka']) ?>
                    </span>
                    <span class="text-[11px] text-emerald-200 font-medium">
                        Desa Neglasari &bull; Kec. Jatiwaras, Kab. Tasikmalaya
                    </span>
                </div>
                <h3 class="text-xl sm:text-2xl font-extrabold mt-1.5 drop-shadow">
                    <?= e($sunda['waktu']) ?>, <?= e($currentUser['nama']) ?>
                </h3>
                <p class="text-xs text-emerald-100/95 mt-1 max-w-2xl leading-relaxed">
                    <?= e($sunda['doa']) ?>
                </p>
                <p class="text-[11px] text-emerald-200/90 mt-2">
                    Jam Kerja Aktif: <strong class="text-white"><?= e(substr($jadwal['jam_masuk'], 0, 5)) ?> - <?= e(substr($jadwal['jam_pulang'], 0, 5)) ?> WIB</strong>
                    (Toleransi Telat <?= (int)$jadwal['toleransi_telat'] ?> menit &bull; Hari Kerja: <?= e($jadwal['hari_kerja']) ?>)
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="<?= e(url('pages/qr_absen.php')) ?>"
               class="px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-white text-xs font-extrabold shadow transition">
                Absen QR Code
            </a>
            <a href="<?= e(url('pages/absen_manual.php')) ?>"
               class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-amber-950 text-xs font-extrabold shadow transition">
                Absen Manual Darurat
            </a>
            <a href="<?= e(url('pages/dinas_luar.php')) ?>"
               class="px-4 py-2.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white text-xs font-extrabold shadow transition">
                Dinas Luar
            </a>
            <a href="<?= e(url('pages/izin_cuti.php')) ?>"
               class="px-4 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-white text-xs font-extrabold shadow transition">
                Izin / Cuti
            </a>
            <?php if ($isAdminOrKades): ?>
                <a href="<?= e(url('pages/qr_display.php')) ?>"
                   class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 backdrop-blur-sm text-white border border-white/25 text-xs font-semibold transition">
                    Display QR Kantor
                </a>
            <?php endif; ?>
            <?php if ($currentUser['role'] === 'admin'): ?>
                <a href="<?= e(url('pages/fingerprint_import.php')) ?>"
                   class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 backdrop-blur-sm text-white border border-white/25 text-xs font-semibold transition">
                    Import Fingerprint
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Jam Live WIB & Widget Jadwal Sholat (Komponen Terpisah) -->
<?php if ($liburToday): ?>
    <div class="mb-4 px-5 py-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs sm:text-sm flex flex-wrap items-center justify-between gap-2">
        <div>
            <strong>Hari Libur Terdaftar:</strong> <?= e($liburToday['keterangan']) ?>
            <span class="text-rose-700">(<?= e(str_replace('_', ' ', $liburToday['jenis'])) ?>)</span>
        </div>
        <a href="<?= e(url('pages/hari_libur.php')) ?>" class="font-bold text-rose-700 hover:underline text-xs">Lihat Kalender Libur &rarr;</a>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../components/jam.php'; ?>
<?php include __DIR__ . '/../components/jadwal_sholat_widget.php'; ?>

<?php if ($isAdminOrKades): ?>
    <!-- Kartu Statistik KPI Admin / Kepala Desa -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center gap-2.5 text-xs font-semibold text-slate-500">
                <span class="h-7 w-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-4a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>
                <span>Total Pegawai</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-800 mt-3"><?= str_pad((string)$totalPegawai, 2, '0', STR_PAD_LEFT) ?></div>
            <div class="text-xs text-slate-400 mt-1">Perangkat desa aktif</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center gap-2.5 text-xs font-semibold text-slate-500">
                <span class="h-7 w-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <span>Tepat Waktu</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-800 mt-3"><?= str_pad((string)$tepatWaktuHariIni, 2, '0', STR_PAD_LEFT) ?></div>
            <div class="text-xs text-emerald-700 font-medium mt-1"><?= $persenTepat ?>% dari total pegawai</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center gap-2.5 text-xs font-semibold text-slate-500">
                <span class="h-7 w-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <span>Terlambat</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-800 mt-3"><?= str_pad((string)$telatHariIni, 2, '0', STR_PAD_LEFT) ?></div>
            <div class="text-xs text-amber-700 font-medium mt-1"><?= $persenTelat ?>% dari total pegawai</div>
        </div>

        <a href="<?= e(url('pages/absen_manual_approve.php?status=MENUNGGU')) ?>"
           class="bg-white hover:bg-rose-50/40 rounded-2xl p-5 border border-slate-200 hover:border-rose-200 shadow-sm transition block">
            <div class="flex items-center gap-2.5 text-xs font-semibold text-slate-500">
                <span class="h-7 w-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.64l-7.5-13a1 1 0 00-1.72 0z" />
                    </svg>
                </span>
                <span>Pending / Belum Hadir</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-800 mt-3"><?= str_pad((string)($pendingTodayCount + $belumHadirHariIni), 2, '0', STR_PAD_LEFT) ?></div>
            <div class="text-xs text-slate-500 mt-1">
                <strong class="text-blue-600"><?= $pendingManual ?> manual</strong> &bull;
                <strong class="text-indigo-600"><?= $pendingDinas ?> dinas luar</strong> &bull;
                <strong class="text-teal-600"><?= $pendingIzin ?> izin/cuti</strong> &bull;
                <?= $belumHadirHariIni ?> belum hadir
            </div>
        </a>
    </div>

    <!-- Grafik Tren Kehadiran & Status Hari Ini (Komponen Terpisah) -->
    <?php include __DIR__ . '/../components/grafik_kehadiran.php'; ?>

    <?php if (!empty($listPending)): ?>
        <!-- Panel Ringkas: Pengajuan Absen Manual Menunggu Verifikasi -->
        <div class="mb-6 bg-amber-50/70 rounded-2xl border border-amber-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-amber-200/80 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <h4 class="text-sm font-bold text-amber-950">Menunggu Verifikasi Manual (<?= count($listPending) ?>)</h4>
                </div>
                <a href="<?= e(url('pages/absen_manual_approve.php?status=MENUNGGU')) ?>" class="text-xs font-bold text-amber-800 hover:underline">Lihat Semua &rarr;</a>
            </div>
            <div class="divide-y divide-amber-200/60">
                <?php foreach ($listPending as $lp): ?>
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs bg-white/70">
                        <div class="flex items-center gap-3 min-w-0">
                            <?= renderAvatarProfil($lp['foto_profil'] ?? null, $lp['nama'], 'h-9 w-9', 'text-[11px]') ?>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 truncate"><?= e($lp['nama']) ?> <span class="font-normal text-slate-500">(<?= e($lp['jabatan']) ?>)</span></div>
                                <div class="text-amber-800 font-medium mt-0.5 truncate"><?= e($lp['alasan']) ?> &bull; <?= e($lp['jenis']) ?> (<?= e(substr($lp['waktu_pengajuan'], 0, 5)) ?> WIB)</div>
                            </div>
                        </div>
                        <a href="<?= e(url('pages/absen_manual_approve.php?status=MENUNGGU')) ?>"
                           class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold shrink-0 transition">
                            Verifikasi
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($listPendingDinas)): ?>
        <!-- Panel Ringkas: Pengajuan Dinas Luar Menunggu Verifikasi -->
        <div class="mb-6 bg-indigo-50/70 rounded-2xl border border-indigo-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-indigo-200/80 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-indigo-500 animate-pulse"></span>
                    <h4 class="text-sm font-bold text-indigo-950">Menunggu Verifikasi Dinas Luar (<?= count($listPendingDinas) ?>)</h4>
                </div>
                <a href="<?= e(url('pages/dinas_luar_approve.php?status=MENUNGGU')) ?>" class="text-xs font-bold text-indigo-800 hover:underline">Lihat Semua &rarr;</a>
            </div>
            <div class="divide-y divide-indigo-200/60">
                <?php foreach ($listPendingDinas as $dl): ?>
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs bg-white/70">
                        <div class="flex items-center gap-3 min-w-0">
                            <?= renderAvatarProfil($dl['foto_profil'] ?? null, $dl['nama'], 'h-9 w-9', 'text-[11px]') ?>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 truncate"><?= e($dl['nama']) ?> <span class="font-normal text-slate-500">(<?= e($dl['jabatan']) ?>)</span></div>
                                <div class="text-indigo-800 font-medium mt-0.5 truncate">
                                    <?= e($dl['tujuan_instansi']) ?> (<?= e($dl['kota_lokasi']) ?>) &bull; <?= e(formatTanggalIndo($dl['tanggal_mulai'])) ?>
                                </div>
                            </div>
                        </div>
                        <a href="<?= e(url('pages/dinas_luar_approve.php?status=MENUNGGU')) ?>"
                           class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shrink-0 transition">
                            Verifikasi
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($listPendingIzin)): ?>
        <!-- Panel Ringkas: Pengajuan Izin / Sakit / Cuti Menunggu Verifikasi -->
        <div class="mb-6 bg-teal-50/70 rounded-2xl border border-teal-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-teal-200/80 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-teal-500 animate-pulse"></span>
                    <h4 class="text-sm font-bold text-teal-950">Menunggu Verifikasi Izin &amp; Cuti (<?= count($listPendingIzin) ?>)</h4>
                </div>
                <a href="<?= e(url('pages/izin_cuti_approve.php?status=MENUNGGU')) ?>" class="text-xs font-bold text-teal-800 hover:underline">Lihat Semua &rarr;</a>
            </div>
            <div class="divide-y divide-teal-200/60">
                <?php foreach ($listPendingIzin as $ic): ?>
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs bg-white/70">
                        <div class="flex items-center gap-3 min-w-0">
                            <?= renderAvatarProfil($ic['foto_profil'] ?? null, $ic['nama'], 'h-9 w-9', 'text-[11px]') ?>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 truncate"><?= e($ic['nama']) ?> <span class="font-normal text-slate-500">(<?= e($ic['jabatan']) ?>)</span></div>
                                <div class="text-teal-800 font-medium mt-0.5 truncate">
                                    <?= e($ic['jenis']) ?> &bull; <?= e(formatTanggalIndo($ic['tanggal_mulai'])) ?>
                                </div>
                            </div>
                        </div>
                        <a href="<?= e(url('pages/izin_cuti_approve.php?status=MENUNGGU')) ?>"
                           class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold shrink-0 transition">
                            Verifikasi
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Daftar Absensi Hari Ini (Lengkap dengan Pencarian, Filter Status, & Ekspor) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h4 class="text-base font-bold text-slate-800">Daftar Absensi Hari Ini</h4>
                <p class="text-xs text-slate-500 mt-0.5"><?= e(formatTanggalIndo($hariIni)) ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <input type="text" id="dash-search-pegawai" placeholder="Cari pegawai..."
                           class="pl-3.5 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs text-slate-700 outline-none focus:ring-2 focus:ring-emerald-500 w-44 sm:w-52">
                </div>
                <select id="dash-filter-status"
                        class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua status</option>
                    <option value="TEPAT_WAKTU">Tepat waktu</option>
                    <option value="TERLAMBAT">Terlambat</option>
                    <option value="IZIN_CUTI">Izin / Sakit / Cuti</option>
                    <option value="PENDING">Pending Manual</option>
                    <option value="BELUM">Belum hadir</option>
                </select>
                <a href="<?= e(url('laporan/laporan_export.php?format=excel&dari=' . urlencode($hariIni) . '&sampai=' . urlencode($hariIni))) ?>"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                    Ekspor
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/80 text-slate-500 text-xs border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama pegawai</th>
                        <th class="px-4 py-3 font-semibold">Jabatan</th>
                        <th class="px-4 py-3 font-semibold">Jam masuk</th>
                        <th class="px-4 py-3 font-semibold">Jam pulang</th>
                        <th class="px-4 py-3 font-semibold">Metode</th>
                        <th class="px-5 py-3 font-semibold text-right">Status</th>
                    </tr>
                </thead>
                <tbody id="dash-today-tbody" class="divide-y divide-slate-100">
                    <?php foreach ($daftarAbsensiHariIni as $row): ?>
                        <?php
                        if ($row['status_kehadiran'] === 'TEPAT_WAKTU') {
                            $stKey   = 'TEPAT_WAKTU';
                            $stLabel = 'Tepat waktu';
                            $stBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            $stDot   = 'bg-emerald-600';
                        } elseif ($row['status_kehadiran'] === 'TERLAMBAT') {
                            $stKey   = 'TERLAMBAT';
                            $stLabel = 'Terlambat (+' . (int)$row['menit_terlambat'] . 'm)';
                            $stBadge = 'bg-amber-50 text-amber-800 border-amber-200';
                            $stDot   = 'bg-amber-500';
                        } elseif (in_array($row['status_kehadiran'], ['IZIN', 'SAKIT', 'CUTI'], true)) {
                            $stKey   = 'IZIN_CUTI';
                            $stLabel = $row['status_kehadiran'];
                            $stBadge = 'bg-teal-50 text-teal-800 border-teal-200';
                            $stDot   = 'bg-teal-500';
                        } elseif ((int)$row['has_pending'] > 0) {
                            $stKey   = 'PENDING';
                            $stLabel = 'Pending Manual';
                            $stBadge = 'bg-blue-50 text-blue-700 border-blue-200';
                            $stDot   = 'bg-blue-500';
                        } else {
                            $stKey   = 'BELUM';
                            $stLabel = 'Belum hadir';
                            $stBadge = 'bg-rose-50 text-rose-700 border-rose-200';
                            $stDot   = 'bg-rose-500';
                        }
                        $jabTampil = !empty($row['sub_jabatan']) ? $row['sub_jabatan'] : $row['jabatan'];
                        ?>
                        <tr class="hover:bg-slate-50/80 transition dash-today-row"
                            data-search="<?= e(strtolower($row['nama'] . ' ' . $jabTampil)) ?>"
                            data-status="<?= e($stKey) ?>">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <?= renderAvatarProfil($row['foto_profil'] ?? null, $row['nama'], 'h-9 w-9', 'text-xs') ?>
                                    <span class="font-semibold text-slate-800 text-xs sm:text-sm"><?= e($row['nama']) ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-500"><?= e($jabTampil) ?></td>
                            <td class="px-4 py-3.5 font-mono text-xs font-semibold text-slate-700">
                                <?= !empty($row['jam_masuk']) ? e(substr((string)$row['jam_masuk'], 0, 5)) : '&mdash;' ?>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs font-semibold text-slate-700">
                                <?= !empty($row['jam_pulang']) ? e(substr((string)$row['jam_pulang'], 0, 5)) : '&mdash;' ?>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <?php if (!empty($row['metode'])): ?>
                                    <?php $mInfo = infoMetodeAbsensi($row['metode']); ?>
                                    <span class="px-2 py-0.5 rounded-full border font-bold text-[10px] <?= $mInfo['badgeClass'] ?>"><?= e($mInfo['label']) ?></span>
                                <?php else: ?>
                                    <span class="text-slate-400">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border <?= $stBadge ?>">
                                    <span class="h-1.5 w-1.5 rounded-full <?= $stDot ?>"></span>
                                    <?= e($stLabel) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span id="dash-today-counter">Menampilkan <?= count($daftarAbsensiHariIni) ?> dari <?= $totalPegawai ?> pegawai</span>
            <a href="<?= e(url('pages/absen.php')) ?>" class="font-semibold text-emerald-700 hover:underline">Lihat semua absensi &rarr;</a>
        </div>
    </div>

    <script>
    (function () {
        var inp = document.getElementById('dash-search-pegawai');
        var sel = document.getElementById('dash-filter-status');
        var rows = document.querySelectorAll('.dash-today-row');
        var counter = document.getElementById('dash-today-counter');
        if (!rows.length) return;

        function applyFilter() {
            var q = (inp ? inp.value : '').trim().toLowerCase();
            var st = sel ? sel.value : '';
            var shown = 0;
            rows.forEach(function (tr) {
                var okQ = !q || (tr.getAttribute('data-search') || '').indexOf(q) !== -1;
                var okS = !st || tr.getAttribute('data-status') === st;
                if (okQ && okS) {
                    tr.classList.remove('hidden');
                    shown++;
                } else {
                    tr.classList.add('hidden');
                }
            });
            if (counter) {
                counter.textContent = 'Menampilkan ' + shown + ' dari ' + rows.length + ' pegawai';
            }
        }

        if (inp) inp.addEventListener('input', applyFilter);
        if (sel) sel.addEventListener('change', applyFilter);
    })();
    </script>

<?php else: ?>
    <!-- Dashboard Khusus Pegawai Desa -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm md:col-span-2">
            <div class="text-xs font-semibold text-slate-500">Status Absensi Anda Hari Ini</div>
            <?php if ($myToday): ?>
                <?php $myMetodeInfo = infoMetodeAbsensi($myToday['metode']); ?>
                <div class="mt-2 flex items-center gap-3">
                    <span class="text-xl font-extrabold text-emerald-700">HADIR</span>
                    <span class="px-2.5 py-0.5 rounded-full border text-xs font-bold <?= $myMetodeInfo['badgeClass'] ?>">
                        <?= e($myMetodeInfo['label']) ?>
                    </span>
                </div>
                <div class="text-xs text-slate-600 mt-2">
                    Jam Masuk: <strong><?= $myToday['jam_masuk'] ? e(substr($myToday['jam_masuk'], 0, 5)) . ' WIB' : '-' ?></strong> |
                    Jam Pulang: <strong><?= $myToday['jam_pulang'] ? e(substr($myToday['jam_pulang'], 0, 5)) . ' WIB' : '-' ?></strong>
                </div>
            <?php else: ?>
                <div class="text-lg font-bold text-amber-700 mt-2">Belum Tercatat Hari Ini</div>
                <p class="text-xs text-slate-500 mt-1">Gunakan mesin fingerprint di kantor, atau klik <strong>Absen Manual Darurat</strong> jika mengalami kendala fisik/mesin.</p>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Kehadiran Bulan Ini</div>
            <div class="text-3xl font-extrabold text-emerald-700 mt-2"><?= (int)($myStats['total_hadir'] ?? 0) ?></div>
            <div class="text-xs text-slate-500 mt-1">
                QR: <?= (int)($myStats['total_qr'] ?? 0) ?> &bull;
                DL: <?= (int)($myStats['total_dl'] ?? 0) ?> &bull;
                Izin/Cuti: <?= (int)($myStats['total_izin'] ?? 0) ?> &bull;
                Telat: <?= (int)($myStats['total_telat'] ?? 0) ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-amber-200 shadow-sm">
            <div class="text-xs font-semibold text-amber-800">Pengajuan Menunggu ACC</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2"><?= $myPendingCount + $myPendingDlCount + $myPendingIcCount ?></div>
            <div class="text-[11px] text-slate-500 mt-1">
                Manual: <?= $myPendingCount ?> &bull; DL: <?= $myPendingDlCount ?> &bull; Izin/Cuti: <?= $myPendingIcCount ?>
            </div>
        </div>
    </div>

    <!-- Grafik Tren & Ringkasan Kehadiran Pribadi Pegawai -->
    <?php include __DIR__ . '/../components/grafik_kehadiran.php'; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
