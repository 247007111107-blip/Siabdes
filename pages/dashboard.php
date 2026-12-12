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
$sunda       = sapaanSunda();
$bgKantorUrl = url('assets/img/kantor_desa_neglasari.jpg');

if ($isAdminOrKades) {
    $totalPegawai = (int)$pdo->query('SELECT COUNT(*) FROM pegawai WHERE status_aktif = 1')->fetchColumn();

    $stmtHadir = $pdo->prepare('SELECT COUNT(*) FROM absensi WHERE tanggal = :tgl');
    $stmtHadir->execute([':tgl' => $hariIni]);
    $hadirHariIni = (int)$stmtHadir->fetchColumn();

    $stmtTelat = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = :tgl AND status_kehadiran = 'TERLAMBAT'");
    $stmtTelat->execute([':tgl' => $hariIni]);
    $telatHariIni = (int)$stmtTelat->fetchColumn();

    $pendingManual = (int)$pdo->query("SELECT COUNT(*) FROM absensi_manual WHERE status_approval = 'MENUNGGU'")->fetchColumn();

    $stmtListPending = $pdo->query(
        "SELECT am.id, am.tanggal, am.waktu_pengajuan, am.jenis, am.alasan, p.nama, p.jabatan
         FROM absensi_manual am
         JOIN pegawai p ON p.id = am.pegawai_id
         WHERE am.status_approval = 'MENUNGGU'
         ORDER BY am.created_at DESC
         LIMIT 5"
    );
    $listPending = $stmtListPending->fetchAll();

    $stmtAbsenToday = $pdo->prepare(
        'SELECT a.*, p.nama, p.jabatan
         FROM absensi a
         JOIN pegawai p ON p.id = a.pegawai_id
         WHERE a.tanggal = :tgl
         ORDER BY a.jam_masuk ASC'
    );
    $stmtAbsenToday->execute([':tgl' => $hariIni]);
    $absenTodayList = $stmtAbsenToday->fetchAll();
} else {
    $stmtMyToday = $pdo->prepare('SELECT * FROM absensi WHERE pegawai_id = :pid AND tanggal = :tgl LIMIT 1');
    $stmtMyToday->execute([':pid' => $currentUser['id'], ':tgl' => $hariIni]);
    $myToday = $stmtMyToday->fetch();

    $bulanIni = date('Y-m') . '%';
    $stmtMyMonth = $pdo->prepare(
        'SELECT
            COUNT(*) AS total_hadir,
            SUM(CASE WHEN status_kehadiran = "TERLAMBAT" THEN 1 ELSE 0 END) AS total_telat,
            SUM(CASE WHEN metode = "MANUAL" THEN 1 ELSE 0 END) AS total_manual
         FROM absensi
         WHERE pegawai_id = :pid AND tanggal LIKE :bln'
    );
    $stmtMyMonth->execute([':pid' => $currentUser['id'], ':bln' => $bulanIni]);
    $myStats = $stmtMyMonth->fetch();

    $stmtMyPending = $pdo->prepare("SELECT COUNT(*) FROM absensi_manual WHERE pegawai_id = :pid AND status_approval = 'MENUNGGU'");
    $stmtMyPending->execute([':pid' => $currentUser['id']]);
    $myPendingCount = (int)$stmtMyPending->fetchColumn();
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
            <a href="<?= e(url('pages/absen_manual.php')) ?>"
               class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-amber-950 text-xs font-extrabold shadow transition">
                Absen Manual Darurat
            </a>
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
<?php include __DIR__ . '/../components/jam.php'; ?>
<?php include __DIR__ . '/../components/jadwal_sholat_widget.php'; ?>

<?php if ($isAdminOrKades): ?>
    <!-- Kartu Statistik Admin / Kepala Desa -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Pegawai Aktif</div>
            <div class="text-3xl font-extrabold text-slate-800 mt-2"><?= $totalPegawai ?></div>
            <div class="text-xs text-slate-400 mt-1">Perangkat Desa Neglasari</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-emerald-200 shadow-sm">
            <div class="text-xs font-semibold text-emerald-700">Hadir Hari Ini</div>
            <div class="text-3xl font-extrabold text-emerald-700 mt-2"><?= $hadirHariIni ?></div>
            <div class="text-xs text-slate-400 mt-1">Fingerprint &amp; Manual Sah</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-rose-200 shadow-sm">
            <div class="text-xs font-semibold text-rose-700">Terlambat Hari Ini</div>
            <div class="text-3xl font-extrabold text-rose-600 mt-2"><?= $telatHariIni ?></div>
            <div class="text-xs text-slate-400 mt-1">Melewati batas toleransi</div>
        </div>
        <a href="<?= e(url('pages/absen_manual_approve.php?status=MENUNGGU')) ?>"
           class="bg-amber-50 hover:bg-amber-100 rounded-2xl p-5 border border-amber-300 shadow-sm transition block">
            <div class="text-xs font-semibold text-amber-800">Pengajuan Manual Pending</div>
            <div class="text-3xl font-extrabold text-amber-700 mt-2"><?= $pendingManual ?></div>
            <div class="text-xs text-amber-700 font-semibold mt-1">Klik untuk verifikasi &rarr;</div>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Pengajuan Manual Pending -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <h4 class="text-sm font-bold text-slate-800">Menunggu Verifikasi Manual</h4>
                <a href="<?= e(url('pages/absen_manual_approve.php')) ?>" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-200">
                <?php if (empty($listPending)): ?>
                    <div class="p-6 text-center text-xs text-slate-500">Semua pengajuan absen manual sudah diverifikasi.</div>
                <?php else: ?>
                    <?php foreach ($listPending as $lp): ?>
                        <div class="p-4 flex items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-slate-800"><?= e($lp['nama']) ?> <span class="font-normal text-slate-500">(<?= e($lp['jabatan']) ?>)</span></div>
                                <div class="text-amber-800 font-medium mt-0.5"><?= e($lp['alasan']) ?> &bull; <?= e($lp['jenis']) ?> (<?= e(substr($lp['waktu_pengajuan'], 0, 5)) ?>)</div>
                            </div>
                            <a href="<?= e(url('pages/absen_manual_approve.php?status=MENUNGGU')) ?>"
                               class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold shrink-0">
                                Verifikasi
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kehadiran Hari Ini -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <h4 class="text-sm font-bold text-slate-800">Kehadiran Hari Ini (<?= e(formatTanggalIndo($hariIni)) ?>)</h4>
                <a href="<?= e(url('pages/absen.php')) ?>" class="text-xs font-semibold text-emerald-700 hover:underline">Riwayat Lengkap</a>
            </div>
            <div class="divide-y divide-slate-200 max-h-80 overflow-y-auto">
                <?php if (empty($absenTodayList)): ?>
                    <div class="p-6 text-center text-xs text-slate-500">Belum ada data kehadiran tercatat hari ini.</div>
                <?php else: ?>
                    <?php foreach ($absenTodayList as $at): ?>
                        <div class="p-3.5 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-semibold text-slate-800"><?= e($at['nama']) ?></div>
                                <div class="text-slate-500"><?= e($at['jabatan']) ?> &bull; Masuk: <strong><?= e(substr((string)$at['jam_masuk'], 0, 5)) ?></strong></div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <?php if ($at['metode'] === 'MANUAL'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">MANUAL</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">FINGERPRINT</span>
                                <?php endif; ?>
                                <?php if ($at['status_kehadiran'] === 'TERLAMBAT'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-semibold text-[10px]">Telat</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Dashboard Khusus Pegawai Desa -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm md:col-span-2">
            <div class="text-xs font-semibold text-slate-500">Status Absensi Anda Hari Ini</div>
            <?php if ($myToday): ?>
                <div class="mt-2 flex items-center gap-3">
                    <span class="text-xl font-extrabold text-emerald-700">HADIR</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $myToday['metode'] === 'MANUAL' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                        <?= e($myToday['metode']) ?>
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
            <div class="text-xs text-slate-500 mt-1">Manual: <?= (int)($myStats['total_manual'] ?? 0) ?> &bull; Telat: <?= (int)($myStats['total_telat'] ?? 0) ?></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-amber-200 shadow-sm">
            <div class="text-xs font-semibold text-amber-800">Manual Menunggu ACC</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2"><?= $myPendingCount ?></div>
            <a href="<?= e(url('pages/absen_manual.php')) ?>" class="text-xs text-emerald-700 font-semibold hover:underline mt-1 inline-block">Lihat status &rarr;</a>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
