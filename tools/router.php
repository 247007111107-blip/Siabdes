<?php
// Router ringan untuk menjalankan SIABDES langsung di root domain (misal http://127.0.0.1:8088 atau Cloudflare Tunnel)
// Memblokir akses publik ke folder sensitif (data/, tools/, config/, components/, assets/uploads/) serta file internal/non-web

$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$cleanUri = ltrim(preg_replace('#/+#', '/', str_replace('\\', '/', $uriPath)), '/');

$blockedDirPattern  = '#^(data|tools|config|components|assets/uploads|\.git)(/|$)#i';
$blockedFilePattern = '#(^|/)(cron_cleanup\.php|\.[^/]+)$|\.(sql|bat|md|htaccess|json|log|ini)$#i';

// Cek awal berdasarkan URL yang diminta
if (preg_match($blockedDirPattern, $cleanUri) || preg_match($blockedFilePattern, $cleanUri)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

$rootDir = realpath(dirname(__DIR__));
if ($rootDir === false) {
    http_response_code(500);
    echo '500 Internal Server Error';
    return true;
}

$target = realpath($rootDir . DIRECTORY_SEPARATOR . $cleanUri);

// Root "/" arahkan ke index.php SIABDES
if ($cleanUri === '') {
    require $rootDir . DIRECTORY_SEPARATOR . 'index.php';
    return true;
}

// Pastikan path benar-benar berada di dalam folder proyek (mencegah path traversal seperti /pages/../config/...)
$rootPrefix = $rootDir . DIRECTORY_SEPARATOR;
if ($target === false || stripos($target, $rootPrefix) !== 0) {
    http_response_code(404);
    echo '404 Not Found';
    return true;
}

$relPath = str_replace('\\', '/', substr($target, strlen($rootPrefix)));

// Cek ulang setelah path dinormalisasi (realpath)
if (preg_match($blockedDirPattern, $relPath) || preg_match($blockedFilePattern, $relPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

// Jika file statis (CSS, JS, gambar publik, manifest PWA) ada di dalam folder proyek
$ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
if (is_file($target) && $ext === 'webmanifest') {
    header('Content-Type: application/manifest+json; charset=UTF-8');
    header('Cache-Control: no-cache, must-revalidate');
    readfile($target);
    return true;
}
if (is_file($target) && strcasecmp($relPath, 'sw.js') === 0) {
    header('Content-Type: application/javascript; charset=UTF-8');
    header('Cache-Control: no-cache, must-revalidate');
    readfile($target);
    return true;
}
if (is_file($target) && $ext !== 'php') {
    return false;
}

// Jika file PHP publik ada, jalankan langsung
if (is_file($target)) {
    require $target;
    return true;
}

http_response_code(404);
echo '404 Not Found';
return true;
