<?php
// File ini untuk halaman login pengguna SIABDES (konsep Web Profil Desa Sunda + Foto Kantor Desa Neglasari)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

if (!empty($_SESSION['user'])) {
    redirect('pages/dashboard.php');
}

$flash        = getFlash();
$sunda        = sapaanSunda();
$bgKantorUrl  = url('assets/img/kantor_desa_neglasari.jpg');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= e(APP_FULL_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url(APP_LOGO)) ?>">
    <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/icons/apple-touch-icon.png')) ?>">
    <meta name="theme-color" content="#064e3b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SIABDES">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=2')) ?>">
</head>
<body class="min-h-screen relative flex items-center justify-center p-3 sm:p-6 bg-slate-950">
    <!-- Background Full Halaman Foto Kantor Desa Neglasari (Blur Halus Profesional) -->
    <div class="fixed inset-0 bg-cover bg-center scale-105 blur-[3px] opacity-40"
         style="background-image: url('<?= e($bgKantorUrl) ?>');"></div>
    <div class="fixed inset-0 bg-gradient-to-br from-emerald-950/90 via-slate-950/85 to-emerald-900/80"></div>

    <!-- Kartu Split Portal Profil Desa & Login -->
    <div class="relative z-10 w-full max-w-4xl bg-white rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12 border border-white/15 my-2">
        <!-- Panel Kiri: Foto Asli Kantor Desa Neglasari + Sambutan Khas Sunda -->
        <div class="md:col-span-6 relative min-h-[240px] md:min-h-[580px] flex flex-col justify-between p-5 sm:p-7 text-white overflow-hidden bg-emerald-950">
            <div class="absolute inset-0 bg-cover bg-center"
                 style="background-image: url('<?= e($bgKantorUrl) ?>');"></div>
            <div class="absolute inset-0 bg-gradient-to-b from-emerald-950/80 via-emerald-950/35 to-emerald-950/95"></div>

            <!-- Identitas Pemerintahan Desa -->
            <div class="relative z-10 flex items-center gap-3">
                <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa Neglasari"
                     class="h-14 w-14 sm:h-16 sm:w-16 object-contain shrink-0 drop-shadow-lg bg-white/15 backdrop-blur-sm rounded-2xl p-1.5 border border-white/25">
                <div>
                    <div class="text-[11px] sm:text-xs uppercase tracking-[0.15em] text-amber-300 font-bold">Pemerintah Desa Neglasari</div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-wide leading-tight">SIABDES</h1>
                    <p class="text-xs sm:text-sm text-emerald-100 font-medium">Kec. Jatiwaras &bull; Kab. Tasikmalaya</p>
                </div>
            </div>

            <!-- Sambutan Desa Sunda + Jam Live WIB -->
            <div class="relative z-10 space-y-3 sm:space-y-4 mt-6 md:mt-0">
                <div class="rounded-2xl bg-slate-950/65 backdrop-blur-md border border-white/20 p-4 sm:p-5 shadow-lg">
                    <span class="inline-block px-2.5 sm:px-3 py-1 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-300 text-[11px] sm:text-xs font-bold uppercase tracking-wider">
                        Sampurasun! &bull; <?= e($sunda['waktu']) ?>
                    </span>
                    <h2 class="text-lg sm:text-2xl font-extrabold text-white mt-2 leading-snug">
                        Wilujeng Sumping di Portal Absensi Kantor Desa Neglasari
                    </h2>
                    <p class="text-xs sm:text-sm text-emerald-50 mt-1.5 sm:mt-2 leading-relaxed">
                        <?= e($sunda['doa']) ?>
                    </p>
                </div>

                <!-- Jam Live WIB (Mode Ringkas) -->
                <?php $jamMode = 'compact'; include __DIR__ . '/../components/jam.php'; ?>
            </div>
        </div>

        <!-- Panel Kanan: Form Login -->
        <div class="md:col-span-6 p-5 sm:p-8 flex flex-col justify-center bg-white">
            <div class="mb-5">
                <span class="text-xs sm:text-sm font-bold uppercase tracking-wider text-emerald-700">Akses Perangkat &amp; Admin Desa</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-800 mt-1">Masuk ke SIABDES</h2>
                <p class="text-sm text-slate-600 mt-1">
                    Sistem Informasi Absensi Hybrid &mdash; Desa Neglasari, Kecamatan Jatiwaras, Kabupaten Tasikmalaya.
                </p>
            </div>

            <?php if ($flash): ?>
                <?php $cls = $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>
                <div class="mb-4 px-4 py-3 rounded-xl border text-xs sm:text-sm <?= $cls ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('proses/auth_login.php')) ?>" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <div>
                    <label for="username" class="block text-base font-semibold text-slate-700 mb-1.5">Username / NIPD</label>
                    <input type="text" id="username" name="username" required autofocus
                           placeholder="Masukkan username atau NIPD"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-base">
                </div>

                <div>
                    <label for="password" class="block text-base font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                               placeholder="Masukkan password"
                               class="w-full pl-4 pr-12 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-base">
                        <button type="button" onclick="toggleLoginPassword(this)"
                                class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-500 hover:text-emerald-700"
                                aria-label="Tampilkan atau sembunyikan password" title="Lihat / Sembunyikan Password">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 js-eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 js-eye-closed hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-base shadow-md transition">
                    Masuk ke SIABDES
                </button>
            </form>

            <button type="button" onclick="installSiabdesApp()"
                    class="js-pwa-install-btn hidden mt-3 w-full py-2.5 px-4 rounded-xl border-2 border-emerald-700 text-emerald-800 hover:bg-emerald-50 font-bold text-sm flex items-center justify-center gap-2 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                </svg>
                <span>Install Aplikasi SIABDES di HP</span>
            </button>

            <div class="mt-5 text-center text-sm text-slate-600">
                Belum memiliki akun? Hubungi <strong class="text-slate-800">Admin / Operator Desa Neglasari</strong> untuk pendaftaran perangkat desa.
            </div>

            <div class="mt-6 p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs sm:text-sm text-emerald-900 text-center leading-relaxed">
                Portal resmi <strong>Pemerintah Desa Neglasari</strong>, Kecamatan Jatiwaras, Kabupaten Tasikmalaya. Jaga kerahasiaan username dan password Anda.
            </div>
        </div>
    </div>
    <script>
    function toggleLoginPassword(btn) {
        var inp = document.getElementById('password');
        if (!inp) return;
        var isHidden = inp.type === 'password';
        inp.type = isHidden ? 'text' : 'password';
        if (btn) {
            var eyeOpen = btn.querySelector('.js-eye-open');
            var eyeClosed = btn.querySelector('.js-eye-closed');
            if (eyeOpen) eyeOpen.classList.toggle('hidden', isHidden);
            if (eyeClosed) eyeClosed.classList.toggle('hidden', !isHidden);
        }
    }
    </script>
    <script src="<?= e(url('assets/js/pwa.js?v=1')) ?>"
            data-sw-url="<?= e(url('sw.js')) ?>"
            data-sw-scope="<?= e(url('')) ?>"
            defer></script>
</body>
</html>
