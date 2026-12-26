// Service Worker SIABDES (PWA)
// Strategi aman untuk aplikasi PHP + MySQL absensi:
// - Halaman PHP, form POST, proses/*, laporan/*, dan file upload TIDAK PERNAH disimpan di cache (selalu ambil data terbaru dari server).
// - Hanya menyimpan file tampilan offline (offline.html) & aset statis (ikon/CSS/JS/gambar publik) sebagai cadangan saat koneksi terputus.

const CACHE_NAME = 'siabdes-pwa-v1';
const BASE_SCOPE = self.registration.scope; // otomatis mendukung root "/" maupun subfolder "/siabdes/"
const OFFLINE_URL = new URL('offline.html', BASE_SCOPE).href;

const PRECACHE_ASSETS = [
    OFFLINE_URL,
    new URL('assets/img/icons/icon-192.png', BASE_SCOPE).href,
    new URL('assets/img/icons/icon-512.png', BASE_SCOPE).href,
    new URL('assets/img/logo_desa_neglasari.png', BASE_SCOPE).href
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(function (cache) {
                return cache.addAll(PRECACHE_ASSETS);
            })
            .catch(function () {
                // Jangan gagalkan instalasi jika salah satu aset gagal di-cache
            })
            .then(function () {
                return self.skipWaiting();
            })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (keys) {
                return Promise.all(
                    keys.filter(function (key) {
                        return key !== CACHE_NAME;
                    }).map(function (key) {
                        return caches.delete(key);
                    })
                );
            })
            .then(function () {
                return self.clients.claim();
            })
    );
});

self.addEventListener('fetch', function (event) {
    const req = event.request;

    // Hanya tangani GET dari domain yang sama
    if (req.method !== 'GET') {
        return;
    }

    const reqUrl = new URL(req.url);
    if (reqUrl.origin !== self.location.origin) {
        return;
    }

    const scopePath = new URL(BASE_SCOPE).pathname;
    const relPath = reqUrl.pathname.startsWith(scopePath)
        ? reqUrl.pathname.slice(scopePath.length)
        : reqUrl.pathname.replace(/^\/+/, '');

    // Jangan pernah cache endpoint proses, laporan, upload sensitif, config, atau data
    if (/^(proses|laporan|config|components|data|tools|assets\/uploads)\//i.test(relPath)) {
        return;
    }

    // Navigasi halaman PHP: selalu ambil langsung dari server; tampilkan offline.html hanya jika internet mati
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(function () {
                return caches.match(OFFLINE_URL);
            })
        );
        return;
    }

    // Aset statis publik (CSS, JS, gambar tema): Network-First dengan cadangan cache
    if (/^assets\/(css|js|img)\//i.test(relPath) && !/^assets\/uploads\//i.test(relPath)) {
        event.respondWith(
            fetch(req)
                .then(function (res) {
                    if (res && res.ok && res.type === 'basic') {
                        const clone = res.clone();
                        caches.open(CACHE_NAME).then(function (cache) {
                            cache.put(req, clone);
                        });
                    }
                    return res;
                })
                .catch(function () {
                    return caches.match(req);
                })
        );
    }
});
