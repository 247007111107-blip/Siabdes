<?php
// File ini untuk helper/layanan Jadwal Sholat (fetch Aladhan API, cache harian, fallback manual Admin, dan hitung mundur sholat berikutnya)

date_default_timezone_set('Asia/Jakarta');

/**
 * Daftar 7 waktu sholat yang ditampilkan (urutan kronologis harian)
 */
function jsDaftarWaktu(): array
{
    return [
        'imsak'   => ['label' => 'Imsak',   'api_key' => 'Imsak',   'wajib' => false],
        'subuh'   => ['label' => 'Subuh',   'api_key' => 'Fajr',    'wajib' => true],
        'terbit'  => ['label' => 'Terbit',  'api_key' => 'Sunrise', 'wajib' => false],
        'dzuhur'  => ['label' => 'Dzuhur',  'api_key' => 'Dhuhr',   'wajib' => true],
        'ashar'   => ['label' => 'Ashar',   'api_key' => 'Asr',     'wajib' => true],
        'maghrib' => ['label' => 'Maghrib', 'api_key' => 'Maghrib', 'wajib' => true],
        'isya'    => ['label' => 'Isya',    'api_key' => 'Isha',    'wajib' => true],
    ];
}

/**
 * Daftar 7 nama hari Bahasa Indonesia
 */
function jsDaftarHari(): array
{
    return ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
}

/**
 * Mengambil konfigurasi dari config/jadwal_sholat_config.php
 */
function jsLoadConfig(): array
{
    $configFile = __DIR__ . '/jadwal_sholat_config.php';
    $cfg = file_exists($configFile) ? require $configFile : [];

    return [
        'kota'      => trim((string)($cfg['kota'] ?? 'Tasikmalaya')),
        'latitude'  => (float)($cfg['latitude'] ?? -7.3506),
        'longitude' => (float)($cfg['longitude'] ?? 108.2172),
        'metode'    => (int)($cfg['metode'] ?? 20),
    ];
}

/**
 * Label nama metode perhitungan
 */
function jsLabelMetode(int $metode): string
{
    $map = [
        20 => 'Kementerian Agama RI (Kemenag)',
        11 => 'MUIS (Singapura)',
        17 => 'JAKIM (Malaysia)',
        3  => 'Muslim World League (MWL)',
        4  => 'Umm Al-Qura, Makkah',
        5  => 'Egyptian General Authority',
    ];
    return $map[$metode] ?? ('Metode #' . $metode);
}

/**
 * Nama hari Bahasa Indonesia dari tanggal YYYY-MM-DD
 */
function jsNamaHariIndo(string $tanggal): string
{
    $map = [
        'Mon' => 'Senin',
        'Tue' => 'Selasa',
        'Wed' => 'Rabu',
        'Thu' => 'Kamis',
        'Fri' => 'Jumat',
        'Sat' => 'Sabtu',
        'Sun' => 'Minggu',
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return 'Senin';
    }
    return $map[date('D', $ts)] ?? 'Senin';
}

/**
 * Format hari & tanggal lengkap Bahasa Indonesia (contoh: Jumat, 11 Desember 2026)
 */
function jsFormatHariTanggalIndo(string $tanggal): string
{
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }
    $hari = jsNamaHariIndo($tanggal);
    return $hari . ', ' . (int)date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Direktori penyimpanan JSON cache & fallback manual Admin (tidak mengubah database.sql)
 */
function jsStorageDir(): string
{
    $dir = dirname(__DIR__) . '/data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    // Lindungi folder data agar file JSON tidak bisa diakses langsung lewat browser
    $htaccess = $dir . '/.htaccess';
    if (is_dir($dir) && !file_exists($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }
    return $dir;
}

/**
 * Jadwal default awal (estimasi wilayah Tasikmalaya WIB) jika file fallback manual belum pernah disimpan Admin
 */
function jsDefaultTimingsBase(): array
{
    return [
        'imsak'   => '04:10',
        'subuh'   => '04:20',
        'terbit'  => '05:38',
        'dzuhur'  => '11:48',
        'ashar'   => '15:08',
        'maghrib' => '17:55',
        'isya'    => '19:06',
    ];
}

/**
 * Membaca data jadwal fallback manual milik Admin (per hari Senin-Minggu & per tanggal spesifik)
 */
function jsGetManualData(): array
{
    $file = jsStorageDir() . '/jadwal_sholat_manual.json';
    $base = jsDefaultTimingsBase();

    $defaultHarian = [];
    foreach (jsDaftarHari() as $hari) {
        $defaultHarian[$hari] = $base;
    }

    $result = [
        'default_harian' => $defaultHarian,
        'per_tanggal'    => [],
        'updated_at'     => null,
        'updated_by'     => null,
    ];

    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $decoded = json_decode((string)$raw, true);
        if (is_array($decoded)) {
            if (!empty($decoded['default_harian']) && is_array($decoded['default_harian'])) {
                foreach (jsDaftarHari() as $hari) {
                    if (!empty($decoded['default_harian'][$hari]) && is_array($decoded['default_harian'][$hari])) {
                        $result['default_harian'][$hari] = array_merge($base, $decoded['default_harian'][$hari]);
                    }
                }
            }
            if (!empty($decoded['per_tanggal']) && is_array($decoded['per_tanggal'])) {
                $result['per_tanggal'] = $decoded['per_tanggal'];
            }
            $result['updated_at'] = $decoded['updated_at'] ?? null;
            $result['updated_by'] = $decoded['updated_by'] ?? null;
        }
    }

    return $result;
}

/**
 * Menyimpan data jadwal fallback manual milik Admin
 */
function jsSaveManualData(array $data, ?string $editorName = null): bool
{
    $file = jsStorageDir() . '/jadwal_sholat_manual.json';
    $data['updated_at'] = date('Y-m-d H:i:s');
    if ($editorName !== null) {
        $data['updated_by'] = $editorName;
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return @file_put_contents($file, $json, LOCK_EX) !== false;
}

/**
 * Normalisasi format jam ke HH:MM (misal "04:12 (WIB)" -> "04:12")
 */
function jsNormalizeTime(?string $val): ?string
{
    if ($val === null) {
        return null;
    }
    if (preg_match('/(\d{1,2}):(\d{2})/', trim($val), $m)) {
        $h = (int)$m[1];
        $i = (int)$m[2];
        if ($h >= 0 && $h <= 23 && $i >= 0 && $i <= 59) {
            return sprintf('%02d:%02d', $h, $i);
        }
    }
    return null;
}

/**
 * Request HTTP GET ringan dengan cURL (fallback ke file_get_contents) dan timeout singkat agar web tidak hang saat offline
 */
function jsHttpGetJson(string $url, int $timeoutSec = 5): array
{
    $body  = false;
    $error = '';
    $code  = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => $timeoutSec,
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_USERAGENT      => 'SIABDES-Desa-Neglasari/1.0',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body  = curl_exec($ch);
        $error = curl_error($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    }

    // Cadangan jika cURL tidak tersedia atau gagal sertifikat SSL di beberapa XAMPP lama
    if ($body === false && ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => $timeoutSec,
                'header'  => "Accept: application/json\r\nUser-Agent: SIABDES-Desa-Neglasari/1.0\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body !== false) {
            $code  = 200;
            $error = '';
        }
    }

    if ($body === false || $code < 200 || $code >= 300) {
        return [
            'ok'    => false,
            'error' => $error !== '' ? $error : ('HTTP status ' . $code),
            'data'  => null,
        ];
    }

    $decoded = json_decode((string)$body, true);
    if (!is_array($decoded) || (int)($decoded['code'] ?? 0) !== 200 || empty($decoded['data']['timings'])) {
        return [
            'ok'    => false,
            'error' => 'Format respons API Aladhan tidak valid.',
            'data'  => null,
        ];
    }

    return [
        'ok'    => true,
        'error' => '',
        'data'  => $decoded['data'],
    ];
}

/**
 * Mengambil cache harian API agar tidak memanggil server Aladhan berulang kali di hari yang sama
 */
function jsReadApiCache(string $cacheKey): ?array
{
    $file = jsStorageDir() . '/jadwal_sholat_cache.json';
    if (!file_exists($file)) {
        return null;
    }
    $all = json_decode((string)@file_get_contents($file), true);
    if (!is_array($all) || empty($all[$cacheKey])) {
        return null;
    }
    return $all[$cacheKey];
}

/**
 * Menyimpan cache harian API (simpan maksimal 35 entri terbaru agar file tetap ringan)
 */
function jsWriteApiCache(string $cacheKey, array $entry): void
{
    $file = jsStorageDir() . '/jadwal_sholat_cache.json';
    $all  = [];
    if (file_exists($file)) {
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (is_array($decoded)) {
            $all = $decoded;
        }
    }
    $all[$cacheKey] = $entry;
    if (count($all) > 35) {
        $all = array_slice($all, -35, null, true);
    }
    @file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * Fungsi utama: Mengambil jadwal sholat untuk tanggal tertentu (default hari ini WIB)
 * Prioritas:
 * 1. API Aladhan timingsByCity (kota + Indonesia + metode Kemenag 20) dengan cache harian.
 * 2. Jika timingsByCity gagal, coba API Aladhan timings berdasarkan latitude & longitude dari config.
 * 3. Jika API error / tidak ada internet, otomatis pakai Fallback Manual Admin (per tanggal -> per hari).
 */
function jsGetJadwalSholat(?string $tanggal = null, bool $forceRefresh = false): array
{
    $tanggal = ($tanggal && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) ? $tanggal : date('Y-m-d');
    $config  = jsLoadConfig();
    $daftar  = jsDaftarWaktu();

    $cacheKey = md5($tanggal . '|' . strtolower($config['kota']) . '|' . $config['latitude'] . '|' . $config['longitude'] . '|' . $config['metode']);

    if (!$forceRefresh) {
        $cached = jsReadApiCache($cacheKey);
        if ($cached !== null && !empty($cached['timings'])) {
            $cached['dari_cache'] = true;
            return $cached;
        }
    }

    // Format tanggal Aladhan: DD-MM-YYYY
    $aladhanDate = date('d-m-Y', strtotime($tanggal));

    // 1. Endpoint utama sesuai spesifikasi: timingsByCity
    $urlByCity = 'https://api.aladhan.com/v1/timingsByCity/' . rawurlencode($aladhanDate)
        . '?city=' . rawurlencode($config['kota'])
        . '&country=Indonesia'
        . '&method=' . (int)$config['metode'];

    $res = jsHttpGetJson($urlByCity, 5);
    $endpointDipakai = 'timingsByCity';

    // 2. Cadangan via koordinat jika nama kota tidak dikenali geocoder Aladhan
    if (!$res['ok'] && ($config['latitude'] != 0.0 || $config['longitude'] != 0.0)) {
        $urlByCoords = 'https://api.aladhan.com/v1/timings/' . rawurlencode($aladhanDate)
            . '?latitude=' . rawurlencode((string)$config['latitude'])
            . '&longitude=' . rawurlencode((string)$config['longitude'])
            . '&method=' . (int)$config['metode'];
        $resCoords = jsHttpGetJson($urlByCoords, 5);
        if ($resCoords['ok']) {
            $res = $resCoords;
            $endpointDipakai = 'timings (Koordinat)';
        }
    }

    if ($res['ok']) {
        $rawTimings = $res['data']['timings'];
        $timings = [];
        foreach ($daftar as $key => $meta) {
            $norm = jsNormalizeTime($rawTimings[$meta['api_key']] ?? null);
            $timings[$key] = $norm ?? jsDefaultTimingsBase()[$key];
        }

        $hijriInfo = '';
        if (!empty($res['data']['date']['hijri'])) {
            $h = $res['data']['date']['hijri'];
            $hijriInfo = trim(($h['day'] ?? '') . ' ' . ($h['month']['en'] ?? '') . ' ' . ($h['year'] ?? '') . ' H');
        }

        $payload = [
            'tanggal'         => $tanggal,
            'tanggal_indo'    => jsFormatHariTanggalIndo($tanggal),
            'hijriah'         => $hijriInfo,
            'timings'         => $timings,
            'sumber'          => 'api',
            'sumber_label'    => 'API Aladhan (' . $endpointDipakai . ')',
            'dari_cache'      => false,
            'api_error'       => null,
            'config'          => $config,
            'metode_label'    => jsLabelMetode($config['metode']),
            'fetched_at'      => date('Y-m-d H:i:s'),
        ];

        jsWriteApiCache($cacheKey, $payload);
        return $payload;
    }

    // 3. Fallback Manual Admin (saat API error / tidak ada koneksi internet)
    $manual   = jsGetManualData();
    $namaHari = jsNamaHariIndo($tanggal);

    if (!empty($manual['per_tanggal'][$tanggal]) && is_array($manual['per_tanggal'][$tanggal])) {
        $fallbackTimings = array_merge(jsDefaultTimingsBase(), $manual['per_tanggal'][$tanggal]);
        $fallbackLabel   = 'Fallback Manual Admin (Khusus Tanggal ' . $tanggal . ')';
    } else {
        $fallbackTimings = $manual['default_harian'][$namaHari] ?? jsDefaultTimingsBase();
        $fallbackLabel   = 'Fallback Manual Default (Hari ' . $namaHari . ')';
    }

    return [
        'tanggal'      => $tanggal,
        'tanggal_indo' => jsFormatHariTanggalIndo($tanggal),
        'hijriah'      => '',
        'timings'      => $fallbackTimings,
        'sumber'       => 'fallback',
        'sumber_label' => $fallbackLabel,
        'dari_cache'   => false,
        'api_error'    => $res['error'] ?: 'Tidak dapat terhubung ke server Aladhan API.',
        'config'       => $config,
        'metode_label' => jsLabelMetode($config['metode']),
        'fetched_at'   => date('Y-m-d H:i:s'),
    ];
}

/**
 * Menghitung waktu sholat wajib berikutnya (Subuh, Dzuhur, Ashar, Maghrib, Isya)
 * beserta sisa waktu dalam detik dan teks ramah pengguna (misal: "5 menit lagi").
 */
function jsGetSholatBerikutnya(array $timings, ?int $nowTs = null): array
{
    $nowTs   = $nowTs ?? time();
    $today   = date('Y-m-d', $nowTs);
    $wajib   = [
        'subuh'   => 'Subuh',
        'dzuhur'  => 'Dzuhur',
        'ashar'   => 'Ashar',
        'maghrib' => 'Maghrib',
        'isya'    => 'Isya',
    ];

    foreach ($wajib as $key => $nama) {
        $jam = $timings[$key] ?? null;
        if (!$jam) {
            continue;
        }
        $targetTs = strtotime($today . ' ' . $jam . ':00');
        if ($targetTs !== false && $targetTs > $nowTs) {
            $sisaDetik = $targetTs - $nowTs;
            return [
                'key'        => $key,
                'nama'       => $nama,
                'waktu'      => $jam,
                'target_ts'  => $targetTs,
                'sisa_detik' => $sisaDetik,
                'sisa_teks'  => jsFormatSisaWaktu($sisaDetik),
                'besok'      => false,
            ];
        }
    }

    // Jika sudah lewat Isya, sholat berikutnya adalah Subuh besok
    $subuhJam = $timings['subuh'] ?? '04:20';
    $besokTgl = date('Y-m-d', strtotime('+1 day', $nowTs));
    $targetTs = strtotime($besokTgl . ' ' . $subuhJam . ':00');
    $sisaDetik = max(0, $targetTs - $nowTs);

    return [
        'key'        => 'subuh',
        'nama'       => 'Subuh',
        'waktu'      => $subuhJam,
        'target_ts'  => $targetTs,
        'sisa_detik' => $sisaDetik,
        'sisa_teks'  => jsFormatSisaWaktu($sisaDetik),
        'besok'      => true,
    ];
}

/**
 * Format sisa detik menjadi teks ringkas (contoh: "5 menit lagi", "1 jam 12 menit lagi")
 */
function jsFormatSisaWaktu(int $detik): string
{
    if ($detik <= 0) {
        return 'Sekarang';
    }
    $jam   = intdiv($detik, 3600);
    $menit = intdiv($detik % 3600, 60);
    $sisaD = $detik % 60;

    if ($jam > 0) {
        return $menit > 0 ? "{$jam} jam {$menit} menit lagi" : "{$jam} jam lagi";
    }
    if ($menit > 0) {
        return "{$menit} menit lagi";
    }
    return "{$sisaD} detik lagi";
}
