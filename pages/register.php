<?php
// File ini untuk halaman registrasi mandiri pegawai baru Kantor Desa Neglasari (wajib unggah pas foto profil formal)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

if (!empty($_SESSION['user'])) {
    redirect('pages/dashboard.php');
}

$flash       = getFlash();
$bgKantorUrl = url('assets/img/kantor_desa_neglasari.jpg');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Pegawai | <?= e(APP_FULL_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url(APP_LOGO)) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen relative flex items-center justify-center p-4 sm:p-6 bg-slate-950">
    <!-- Background Foto Kantor Desa Neglasari -->
    <div class="fixed inset-0 bg-cover bg-center scale-105 blur-[3px] opacity-35"
         style="background-image: url('<?= e($bgKantorUrl) ?>');"></div>
    <div class="fixed inset-0 bg-gradient-to-br from-emerald-950/90 via-slate-950/85 to-emerald-900/80"></div>

    <div class="relative z-10 w-full max-w-xl bg-white rounded-3xl shadow-2xl overflow-hidden border border-white/15">
        <div class="relative bg-emerald-900 px-6 py-6 text-center text-white overflow-hidden">
            <div class="absolute inset-0 bg-cover bg-center opacity-25"
                 style="background-image: url('<?= e($bgKantorUrl) ?>');"></div>
            <div class="relative z-10">
                <img src="<?= e(url(APP_LOGO)) ?>" alt="Logo Desa Neglasari" class="h-14 w-auto mx-auto mb-2 object-contain drop-shadow">
                <div class="text-[10px] font-bold uppercase tracking-[0.18em] text-amber-300">Sampurasun &bull; Wilujeng Sumping</div>
                <h1 class="text-lg font-extrabold mt-0.5">Registrasi Akun Pegawai Desa</h1>
                <p class="text-xs text-emerald-100 mt-0.5">Desa Neglasari, Kecamatan Jatiwaras, Kabupaten Tasikmalaya</p>
            </div>
        </div>

        <div class="p-6 sm:p-8">
            <?php if ($flash): ?>
                <?php $cls = $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>
                <div class="mb-4 px-4 py-3 rounded-xl border text-sm <?= $cls ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('proses/auth_register.php')) ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <!-- Upload Pas Foto Profil Formal (Wajib) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="flex flex-col sm:flex-row items-center gap-4">
                        <div class="relative shrink-0">
                            <img id="preview-foto-profil"
                                 src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 150'%3E%3Crect width='120' height='150' fill='%231d4ed8'/%3E%3Ccircle cx='60' cy='54' r='24' fill='%23e2e8f0'/%3E%3Cpath d='M22 142c4-28 20-42 38-42s34 14 38 42' fill='%23e2e8f0'/%3E%3C/svg%3E"
                                 alt="Preview Pas Foto Formal"
                                 class="h-28 w-24 rounded-xl object-cover object-top border-2 border-white shadow-md bg-blue-700">
                            <span class="absolute -bottom-2 left-1/2 -translate-x-1/2 px-2 py-0.5 rounded-full bg-emerald-700 text-white text-[9px] font-bold whitespace-nowrap shadow">
                                Pas Foto 3x4
                            </span>
                        </div>

                        <div class="flex-1 w-full">
                            <label for="foto_profil" class="block text-sm font-bold text-slate-800 mb-1">
                                Pas Foto Profil Formal *
                            </label>
                            <p class="text-[11px] text-slate-600 mb-2 leading-relaxed">
                                Wajib mengunggah pas foto formal (pakaian dinas/rapi) berlatar
                                <span class="inline-block px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold">Biru</span> atau
                                <span class="inline-block px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-semibold">Merah</span>.
                                Format JPG/PNG/WEBP, maksimal 3 MB.
                            </p>
                            <input type="file" id="foto_profil" name="foto_profil" accept="image/jpeg,image/png,image/webp" required
                                   onchange="previewPasFoto(this)"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 cursor-pointer">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">NIK (16 Digit) *</label>
                        <input type="text" name="nik" required minlength="16" maxlength="20" placeholder="3206xxxxxxxxxxxx"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Jabatan *</label>
                        <select name="jabatan" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                            <option value="Staff">Staff</option>
                            <option value="Kaur">Kaur</option>
                            <option value="Kadus">Kadus</option>
                            <option value="Sekdes">Sekdes</option>
                            <option value="Kepala Desa">Kepala Desa</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="nama" required placeholder="Nama lengkap beserta gelar"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Username *</label>
                        <input type="text" name="username" required minlength="4" maxlength="50" placeholder="contoh: asep_staff"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
                        <input type="text" name="no_hp" placeholder="08xxxxxxxxxx"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Password *</label>
                        <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Konfirmasi Password *</label>
                        <input type="password" name="password_confirm" required minlength="6" placeholder="Ulangi password"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm shadow-md transition">
                    Daftar Akun Pegawai
                </button>
            </form>

            <div class="mt-5 text-center text-sm text-slate-600">
                Sudah memiliki akun?
                <a href="<?= e(url('pages/login.php')) ?>" class="text-emerald-700 font-semibold hover:underline">Kembali ke Login</a>
            </div>
        </div>
    </div>

    <script>
    function previewPasFoto(input) {
        if (!input || !input.files || !input.files[0]) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            var img = document.getElementById('preview-foto-profil');
            if (img) img.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
    </script>
</body>
</html>
