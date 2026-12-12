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
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen relative flex items-center justify-center p-4 sm:p-6 bg-slate-950">
    <!-- Background Full Halaman Foto Kantor Desa Neglasari (Blur Halus Profesional) -->
    <div class="fixed inset-0 bg-cover bg-center scale-105 blur-[3px] opacity-40"
         style="background-image: url('<?= e($bgKantorUrl) ?>');"></div>
    <div class="fixed inset-0 bg-gradient-to-br from-emerald-950/90 via-slate-950/85 to-emerald-900/80"></div>

    <!-- Kartu Split Portal Profil Desa & Login -->
    <div class="relative z-10 w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12 border border-white/15">
        <!-- Panel Kiri: Foto Asli Kantor Desa Neglasari + Sambutan Khas Sunda -->
        <div class="md:col-span-6 relative min-h-[300px] md:min-h-[580px] flex flex-col justify-between p-6 sm:p-7 text-white overflow-hidden bg-emerald-950">
            <div class="absolute inset-0 bg-cover bg-center"
                 style="background-image: url('<?= e($bgKantorUrl) ?>');"></div>
            <div class="absolute inset-0 bg-gradient-to-b from-emerald-950/80 via-emerald-950/35 to-emerald-950/95"></div>

            <!-- Identitas Pemerintahan Desa -->
            <div class="relative z-10 flex items-center gap-3">
                <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa Neglasari"
                     class="h-12 w-12 object-contain shrink-0 drop-shadow-lg bg-white/10 backdrop-blur-sm rounded-xl p-1 border border-white/20">
                <div>
                    <div class="text-[10px] uppercase tracking-[0.18em] text-amber-300 font-bold">Pemerintah Desa Neglasari</div>
                    <h1 class="text-lg font-extrabold tracking-wide leading-tight">SIABDES</h1>
                    <p class="text-[11px] text-emerald-100/90">Kec. Jatiwaras &bull; Kab. Tasikmalaya</p>
                </div>
            </div>

            <!-- Sambutan Desa Sunda + Jam Live WIB -->
            <div class="relative z-10 space-y-4 mt-10 md:mt-0">
                <div class="rounded-2xl bg-slate-950/60 backdrop-blur-md border border-white/15 p-4 shadow-lg">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-300 text-[10px] font-bold uppercase tracking-wider">
                        <?= e($sunda['pembuka']) ?>
                    </span>
                    <h2 class="text-lg sm:text-xl font-extrabold text-white mt-2 leading-snug">
                        <?= e($sunda['waktu']) ?> di Portal Absensi Kantor Desa Neglasari
                    </h2>
                    <p class="text-xs text-emerald-100/90 mt-1.5 leading-relaxed">
                        <?= e($sunda['doa']) ?>
                    </p>
                </div>

                <!-- Jam Live WIB (Mode Ringkas) -->
                <?php $jamMode = 'compact'; include __DIR__ . '/../components/jam.php'; ?>
            </div>
        </div>

        <!-- Panel Kanan: Form Login -->
        <div class="md:col-span-6 p-6 sm:p-8 flex flex-col justify-center bg-white">
            <div class="mb-5">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Akses Perangkat &amp; Admin Desa</span>
                <h2 class="text-2xl font-extrabold text-slate-800 mt-0.5">Masuk ke SIABDES</h2>
                <p class="text-xs text-slate-500 mt-1">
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
                    <label for="username" class="block text-sm font-semibold text-slate-700 mb-1">Username / NIK</label>
                    <input type="text" id="username" name="username" required autofocus
                           placeholder="Masukkan username atau NIK"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Masukkan password"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm">
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm shadow-md transition">
                    Masuk ke SIABDES
                </button>
            </form>

            <div class="mt-5 text-center text-sm text-slate-600">
                Belum punya akun pegawai?
                <a href="<?= e(url('pages/register.php')) ?>" class="text-emerald-700 font-semibold hover:underline">Daftar di sini</a>
            </div>

            <div class="mt-6 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
                <div class="font-semibold text-slate-700">Akun Demo (Password: <code class="bg-slate-200 px-1 rounded">password</code>):</div>
                <div>&bull; Admin Desa: <strong>admin</strong></div>
                <div>&bull; Kepala Desa: <strong>kades</strong></div>
                <div>&bull; Pegawai (Tangan Luka): <strong>kadus2</strong> (Hendra Wijaya)</div>
            </div>
        </div>
    </div>
</body>
</html>
