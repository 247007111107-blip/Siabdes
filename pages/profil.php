<?php
// Halaman Profil & Ganti Password Mandiri untuk seluruh pengguna SIABDES

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureExtendedSchema($pdo);

$pageTitle  = 'Profil & Ganti Password';
$activeMenu = 'profil';

$stmt = $pdo->prepare('SELECT * FROM pegawai WHERE id = :id LIMIT 1');
$stmt->execute([':id' => (int)$currentUser['id']]);
$profil = $stmt->fetch();

if (!$profil) {
    redirect('pages/logout.php');
}

require_once __DIR__ . '/layout_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Kartu Identitas Pegawai -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-5">
        <div class="flex flex-col items-center text-center">
            <?= renderAvatarProfil($profil['foto_profil'] ?? null, $profil['nama'], 'h-24 w-24', 'text-2xl') ?>
            <h3 class="text-lg font-extrabold text-slate-800 mt-3"><?= e($profil['nama']) ?></h3>
            <p class="text-xs text-slate-500"><?= e($profil['sub_jabatan'] ?: $profil['jabatan']) ?></p>
            <span class="mt-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                <?= e(labelRole($profil['role'])) ?>
            </span>
        </div>

        <dl class="text-xs space-y-2.5 pt-4 border-t border-slate-200">
            <div class="flex justify-between gap-2">
                <dt class="text-slate-500">NIK</dt>
                <dd class="font-mono font-semibold text-slate-800"><?= e($profil['nik']) ?></dd>
            </div>
            <div class="flex justify-between gap-2">
                <dt class="text-slate-500">Username</dt>
                <dd class="font-mono font-semibold text-slate-800"><?= e($profil['username']) ?></dd>
            </div>
            <div class="flex justify-between gap-2">
                <dt class="text-slate-500">Fingerprint ID</dt>
                <dd class="font-mono font-semibold text-slate-800"><?= e($profil['fingerprint_id'] ?: '-') ?></dd>
            </div>
        </dl>
    </div>

    <!-- Form Update Kontak/Foto & Ubah Password -->
    <div class="lg:col-span-2 space-y-6">
        <form action="<?= e(url('proses/profil_update.php')) ?>" method="POST" enctype="multipart/form-data"
              class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="aksi" value="update_profil">

            <div>
                <h3 class="text-base font-bold text-slate-800">Perbarui Kontak &amp; Pas Foto</h3>
                <p class="text-xs text-slate-500">Perubahan nama, jabatan, NIK, dan role tetap dikelola Admin Desa.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nomor HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="<?= e($profil['no_hp'] ?? '') ?>" maxlength="20"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Ganti Pas Foto Profil (Opsional)</label>
                    <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp"
                           class="w-full text-xs file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:text-white file:font-semibold">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Alamat Domisili</label>
                <textarea name="alamat" rows="2"
                          class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none"><?= e($profil['alamat'] ?? '') ?></textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>

        <form action="<?= e(url('proses/profil_update.php')) ?>" method="POST"
              class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="aksi" value="ganti_password">

            <div>
                <h3 class="text-base font-bold text-slate-800">Ubah Password Akun</h3>
                <p class="text-xs text-slate-500">Gunakan password minimal 6 karakter yang tidak mudah ditebak.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Password Lama *</label>
                    <input type="password" name="password_lama" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Password Baru *</label>
                    <input type="password" name="password_baru" required minlength="6"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                    <input type="password" name="password_konfirmasi" required minlength="6"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-sm transition">
                    Perbarui Password
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
