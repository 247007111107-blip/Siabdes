<?php
// Helper bersama untuk mengambil data Laporan Harian dan Rekap Bulanan Per Pegawai (menghitung hari libur & jadwal kerja)

/**
 * Menghitung jumlah hari kerja aktif antara dua tanggal (mengacu jadwal_kerja & tabel hari_libur)
 */
function hitungHariKerjaRentang(string $dari, string $sampai, array $jadwal, PDO $pdo): int
{
    if ($sampai < $dari) {
        return 0;
    }
    $count  = 0;
    $period = new DatePeriod(
        new DateTime($dari),
        new DateInterval('P1D'),
        (new DateTime($sampai))->modify('+1 day')
    );
    foreach ($period as $dt) {
        if (isHariKerja($dt->format('Y-m-d'), $jadwal, $pdo)) {
            $count++;
        }
    }
    return $count;
}

/**
 * Mengambil Rekapitulasi Bulanan Per Pegawai untuk bulan YYYY-MM
 */
function getRekapBulananPegawai(PDO $pdo, string $bulanYm, int $pegawaiId = 0): array
{
    if (!preg_match('/^\d{4}-\d{2}$/', $bulanYm)) {
        $bulanYm = date('Y-m');
    }

    $tglAwal       = $bulanYm . '-01';
    $tglAkhirBulan = date('Y-m-t', strtotime($tglAwal));
    $hariIni       = date('Y-m-d');
    $tglBatas      = ($bulanYm === date('Y-m')) ? min($tglAkhirBulan, $hariIni) : ($bulanYm > date('Y-m') ? '' : $tglAkhirBulan);

    $jadwal            = getJadwalKerja($pdo);
    $hariKerjaBerjalan = $tglBatas !== '' ? hitungHariKerjaRentang($tglAwal, $tglBatas, $jadwal, $pdo) : 0;

    $sqlPeg = 'SELECT id, nik, nama, jabatan, sub_jabatan FROM pegawai WHERE status_aktif = 1';
    $paramsPeg = [];
    if ($pegawaiId > 0) {
        $sqlPeg .= ' AND id = :pid';
        $paramsPeg[':pid'] = $pegawaiId;
    }
    $sqlPeg .= ' ORDER BY FIELD(jabatan, "Kepala Desa", "Sekdes", "Kaur", "Kadus", "Staff"), nama ASC';
    $stmtPeg = $pdo->prepare($sqlPeg);
    $stmtPeg->execute($paramsPeg);
    $pegawaiList = $stmtPeg->fetchAll();

    $stmtAgg = $pdo->prepare(
        "SELECT
            pegawai_id,
            SUM(CASE WHEN status_kehadiran IN ('TEPAT_WAKTU', 'TERLAMBAT') THEN 1 ELSE 0 END) AS hadir_kerja,
            SUM(CASE WHEN status_kehadiran = 'TEPAT_WAKTU' THEN 1 ELSE 0 END) AS tepat_waktu,
            SUM(CASE WHEN status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS terlambat,
            SUM(COALESCE(menit_terlambat, 0)) AS total_menit_telat,
            SUM(CASE WHEN metode = 'FINGERPRINT' THEN 1 ELSE 0 END) AS fingerprint,
            SUM(CASE WHEN metode = 'QR_CODE' THEN 1 ELSE 0 END) AS qr_code,
            SUM(CASE WHEN metode = 'MANUAL' THEN 1 ELSE 0 END) AS manual,
            SUM(CASE WHEN metode = 'DINAS_LUAR' THEN 1 ELSE 0 END) AS dinas_luar,
            SUM(CASE WHEN status_kehadiran = 'IZIN' THEN 1 ELSE 0 END) AS izin,
            SUM(CASE WHEN status_kehadiran = 'SAKIT' THEN 1 ELSE 0 END) AS sakit,
            SUM(CASE WHEN status_kehadiran = 'CUTI' THEN 1 ELSE 0 END) AS cuti
         FROM absensi
         WHERE tanggal BETWEEN :awal AND :akhir
         GROUP BY pegawai_id"
    );
    $stmtAgg->execute([
        ':awal'  => $tglAwal,
        ':akhir' => $tglAkhirBulan,
    ]);
    $aggMap = [];
    foreach ($stmtAgg->fetchAll() as $a) {
        $aggMap[(int)$a['pegawai_id']] = $a;
    }

    $rows = [];
    foreach ($pegawaiList as $p) {
        $pid  = (int)$p['id'];
        $agg  = $aggMap[$pid] ?? [];
        $hadir = (int)($agg['hadir_kerja'] ?? 0);
        $izin  = (int)($agg['izin'] ?? 0);
        $sakit = (int)($agg['sakit'] ?? 0);
        $cuti  = (int)($agg['cuti'] ?? 0);
        $tercatat = $hadir + $izin + $sakit + $cuti;
        $alpa  = max(0, $hariKerjaBerjalan - $tercatat);
        $persen = $hariKerjaBerjalan > 0 ? min(100.0, round(($tercatat / $hariKerjaBerjalan) * 100, 1)) : 100.0;

        $rows[] = [
            'pegawai_id'        => $pid,
            'nik'               => $p['nik'],
            'nama'              => $p['nama'],
            'jabatan'           => $p['sub_jabatan'] ?: $p['jabatan'],
            'hadir_kerja'       => $hadir,
            'tepat_waktu'       => (int)($agg['tepat_waktu'] ?? 0),
            'terlambat'         => (int)($agg['terlambat'] ?? 0),
            'total_menit_telat' => (int)($agg['total_menit_telat'] ?? 0),
            'fingerprint'       => (int)($agg['fingerprint'] ?? 0),
            'qr_code'           => (int)($agg['qr_code'] ?? 0),
            'manual'            => (int)($agg['manual'] ?? 0),
            'dinas_luar'        => (int)($agg['dinas_luar'] ?? 0),
            'izin'              => $izin,
            'sakit'             => $sakit,
            'cuti'              => $cuti,
            'alpa'              => $alpa,
            'persen_kehadiran'  => $persen,
        ];
    }

    return [
        'bulan'               => $bulanYm,
        'tgl_awal'            => $tglAwal,
        'tgl_akhir'           => $tglAkhirBulan,
        'hari_kerja_berjalan' => $hariKerjaBerjalan,
        'rows'                => $rows,
    ];
}
