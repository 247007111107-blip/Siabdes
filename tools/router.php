<?php
// Router ringan untuk menjalankan SIABDES langsung di root domain (misal http://127.0.0.1:8088 atau Cloudflare Tunnel)
// Memblokir akses publik ke folder sensitif (data/, tools/) serta file non-web (.sql, .bat, .md)

$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Blokir akses ke folder/file sensitif
if (preg_match('#^/(data|tools)(/|$)#i', $uriPath) || preg_match('/\.(sql|bat|md|htaccess|json)$/i', $uriPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

$rootDir = realpath(dirname(__DIR__));
$target  = realpath($rootDir . $uriPath);

// Jika file statis (CSS, JS, gambar, upload) ada di dalam folder proyek, biarkan PHP built-in server mengirimkannya
if ($target && strpos($target, $rootDir) === 0 && is_file($target) && pathinfo($target, PATHINFO_EXTENSION) !== 'php') {
    return false;
}

// Jika file PHP ada, jalankan langsung
if ($target && strpos($target, $rootDir) === 0 && is_file($target)) {
    require $target;
    return true;
}

// Root "/" arahkan ke index.php SIABDES
if ($uriPath === '/' || $uriPath === '') {
    require $rootDir . '/index.php';
    return true;
}

http_response_code(404);
echo '404 Not Found';
return true;
