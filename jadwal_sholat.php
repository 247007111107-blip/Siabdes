<?php
// File ini untuk halaman utama Jadwal Sholat SIABDES (controller + manajemen form fallback manual Admin)
// Tampilan dipisah ke jadwal_sholat_tampil.php dan form edit Admin dipisah ke jadwal_sholat_edit.php

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/function.php';
require_once __DIR__ . '/config/jadwal_sholat_helper.php';

$currentUser = requireLogin();
$isAdmin     = ($currentUser['role'] === 'admin');
$pageTitle   = 'Jadwal Sholat';
$activeMenu  = 'jadwal_sholat';

$tanggalDipilih = trim($_GET['tanggal'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalDipilih)) {
    $tanggalDipilih = date('Y-m-d');
}

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';
$activeTab    = trim($_GET['tab'] ?? 'tampil');
if (!in_array($activeTab, ['tampil', 'edit'], true) || ($activeTab === 'edit' && !$isAdmin)) {
    $activeTab = 'tampil';
}

// =========================================================================
// PROSES POST KHUSUS ADMIN: Simpan / Hapus Jadwal Sholat Fallback Manual
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        setFlash('error', 'Hanya Admin Desa yang dapat mengubah jadwal sholat fallback manual.');
        redirect('jadwal_sholat.php');
    }

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.');
        redirect('jadwal_sholat.php?tab=edit');
    }

    $aksi       = trim($_POST['aksi'] ?? '');
    $manualData = jsGetManualData();
    $daftarKeys = array_keys(jsDaftarWaktu());

    if ($aksi === 'simpan_harian') {
        $inputHarian = $_POST['harian'] ?? [];
        $updatedHari = 0;

        foreach (jsDaftarHari() as $hari) {
            if (!isset($inputHarian[$hari]) || !is_array($inputHarian[$hari])) {
                continue;
            }
            $rowValid = [];
            foreach ($daftarKeys as $wKey) {
                $norm = jsNormalizeTime($inputHarian[$hari][$wKey] ?? null);
                if ($norm === null) {
                    setFlash('error', "Format waktu tidak valid pada hari {$hari} ({$wKey}). Gunakan format HH:MM.");
                    redirect('jadwal_sholat.php?tab=edit');
                }
                $rowValid[$wKey] = $norm;
            }
            $manualData['default_harian'][$hari] = $rowValid;
            $updatedHari++;
        }

        if ($updatedHari > 0 && jsSaveManualData($manualData, $currentUser['nama'])) {
            setFlash('success', 'Jadwal sholat fallback default per hari (Senin - Minggu) berhasil disimpan.');
        } else {
            setFlash('error', 'Gagal menyimpan jadwal fallback per hari. Pastikan folder data/ dapat ditulisi.');
        }
        redirect('jadwal_sholat.php?tab=edit');
    }

    if ($aksi === 'simpan_tanggal') {
        $tglForm = trim($_POST['tanggal_manual'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglForm)) {
            setFlash('error', 'Format tanggal tidak valid.');
            redirect('jadwal_sholat.php?tab=edit');
        }

        $rowValid = [];
        foreach ($daftarKeys as $wKey) {
            $norm = jsNormalizeTime($_POST['waktu'][$wKey] ?? null);
            if ($norm === null) {
                setFlash('error', "Format waktu {$wKey} tidak valid. Gunakan format HH:MM.");
                redirect('jadwal_sholat.php?tab=edit');
            }
            $rowValid[$wKey] = $norm;
        }

        $manualData['per_tanggal'][$tglForm] = $rowValid;
        ksort($manualData['per_tanggal']);

        if (jsSaveManualData($manualData, $currentUser['nama'])) {
            setFlash('success', 'Jadwal fallback manual untuk tanggal ' . jsFormatHariTanggalIndo($tglForm) . ' berhasil disimpan.');
        } else {
            setFlash('error', 'Gagal menyimpan jadwal fallback per tanggal.');
        }
        redirect('jadwal_sholat.php?tab=edit&tanggal=' . urlencode($tglForm));
    }

    if ($aksi === 'hapus_tanggal') {
        $tglHapus = trim($_POST['tanggal_hapus'] ?? '');
        if (isset($manualData['per_tanggal'][$tglHapus])) {
            unset($manualData['per_tanggal'][$tglHapus]);
            jsSaveManualData($manualData, $currentUser['nama']);
            setFlash('success', 'Jadwal fallback khusus tanggal ' . $tglHapus . ' berhasil dihapus.');
        }
        redirect('jadwal_sholat.php?tab=edit');
    }

    redirect('jadwal_sholat.php');
}

// Ambil data jadwal sholat (API Aladhan + cache harian + fallback otomatis jika offline)
$jadwalData   = jsGetJadwalSholat($tanggalDipilih, $forceRefresh);
$manualData   = jsGetManualData();
$daftarWaktu  = jsDaftarWaktu();
$daftarHari   = jsDaftarHari();
$sholatConfig = $jadwalData['config'];
$isHariIni    = ($tanggalDipilih === date('Y-m-d'));
$sholatNext   = jsGetSholatBerikutnya($jadwalData['timings'], time());

if ($forceRefresh) {
    if ($jadwalData['sumber'] === 'api') {
        setFlash('success', 'Jadwal sholat berhasil diperbarui langsung dari API Aladhan (' . $sholatConfig['kota'] . ').');
    } else {
        setFlash('warning', 'API Aladhan sedang tidak dapat dijangkau. Menampilkan jadwal fallback manual.');
    }
    redirect('jadwal_sholat.php?tanggal=' . urlencode($tanggalDipilih) . '&tab=' . urlencode($activeTab));
}

require_once __DIR__ . '/pages/layout_header.php';
?>

<!-- Jam Live WIB -->
<?php include __DIR__ . '/components/jam.php'; ?>

<!-- Navigasi Tab Halaman Jadwal Sholat -->
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-sm">
        <a href="<?= e(url('jadwal_sholat.php?tab=tampil&tanggal=' . urlencode($tanggalDipilih))) ?>"
           class="px-4 py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'tampil' ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
            Jadwal Sholat Harian
        </a>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('jadwal_sholat.php?tab=edit&tanggal=' . urlencode($tanggalDipilih))) ?>"
               class="px-4 py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'edit' ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                Edit Fallback Manual (Admin)
            </a>
        <?php endif; ?>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="<?= e(url('jadwal_sholat.php?tanggal=' . urlencode($tanggalDipilih) . '&tab=' . urlencode($activeTab) . '&refresh=1')) ?>"
           class="px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 font-semibold transition">
            Refresh dari API Aladhan
        </a>
        <a href="<?= e(url('pages/dashboard.php')) ?>"
           class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold transition">
            &larr; Kembali ke Dashboard
        </a>
    </div>
</div>

<?php
if ($activeTab === 'edit' && $isAdmin) {
    include __DIR__ . '/jadwal_sholat_edit.php';
} else {
    include __DIR__ . '/jadwal_sholat_tampil.php';
}
?>

<?php require_once __DIR__ . '/pages/layout_footer.php'; ?>
