<?php
// File ini untuk halaman lengkapi / edit data profil mandiri oleh pegawai yang sedang login (Pegawai, Kepala Desa, maupun Admin)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireLogin();
ensureFotoProfilColumn($pdo);

$pageTitle  = 'Lengkapi / Edit Data Saya';
$activeMenu = 'pegawai';

$stmt = $pdo->prepare('SELECT * FROM pegawai WHERE id = :id LIMIT 1');
$stmt->execute([':id' => (int)$currentUser['id']]);
$saya = $stmt->fetch();

if (!$saya) {
    setFlash('error', 'Data profil Anda tidak ditemukan.');
    redirect('pages/dashboard.php');
}

// Deteksi data yang masih kosong agar pegawai langsung tahu bagian yang perlu dilengkapi
$dataKurang = [];
if (empty($saya['foto_profil']) || urlFotoProfil($saya['foto_profil']) === null) {
    $dataKurang[] = 'Pas Foto Profil Formal';
}
if (empty($saya['sub_jabatan'])) {
    $dataKurang[] = 'Rincian Jabatan';
}
if (empty($saya['no_hp'])) {
    $dataKurang[] = 'No. HP / WhatsApp';
}
if (empty($saya['alamat'])) {
    $dataKurang[] = 'Alamat Domisili';
}

require_once __DIR__ . '/layout_header.php';
?>

<div class="max-w-3xl space-y-5">
    <?php if (!empty($dataKurang)): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm">
            <div class="font-bold">Data Profil Belum Lengkap</div>
            <p class="mt-0.5">Silakan lengkapi data berikut: <strong><?= e(implode(', ', $dataKurang)) ?></strong>.</p>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-slate-800">Edit Data Profil Saya</h3>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Anda dapat melengkapi pas foto, rincian jabatan, No. HP, alamat, atau mengganti password akun Anda sendiri.</p>
            </div>
            <a href="<?= e(url('pages/pegawai.php')) ?>" class="text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 shrink-0">&larr; Kembali</a>
        </div>

        <form action="<?= e(url('proses/profil_simpan.php')) ?>" method="POST" enctype="multipart/form-data" class="p-5 sm:p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <!-- Pas Foto Profil Formal -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                <?php $fotoUrl = urlFotoProfil($saya['foto_profil'] ?? null); ?>
                <img id="preview-foto-saya"
                     src="<?= $fotoUrl ? e($fotoUrl) : "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 150'%3E%3Crect width='120' height='150' fill='%231d4ed8'/%3E%3Ccircle cx='60' cy='54' r='24' fill='%23e2e8f0'/%3E%3Cpath d='M22 142c4-28 20-42 38-42s34 14 38 42' fill='%23e2e8f0'/%3E%3C/svg%3E" ?>"
                     alt="Pas Foto <?= e($saya['nama']) ?>"
                     class="h-28 w-24 rounded-xl object-cover object-top border-2 border-white shadow bg-blue-700 shrink-0">
                <div class="flex-1 w-full">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Pas Foto Profil Formal (Latar Biru / Merah)</label>
                    <p class="text-xs text-slate-500 mb-2">Gunakan pas foto formal berpakaian dinas/rapi latar biru atau merah (JPG/PNG/WEBP, maks. 50 MB).</p>
                    <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp"
                           onchange="if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){document.getElementById('preview-foto-saya').src=e.target.result;};r.readAsDataURL(this.files[0]);}"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 cursor-pointer">
                </div>
            </div>

            <!-- Data Kepegawaian Tetap (Read-only untuk non-Admin) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-emerald-50/60 border border-emerald-200/80 text-xs sm:text-sm">
                <div>
                    <div class="text-emerald-700 font-semibold">NIPD</div>
                    <div class="font-mono font-bold text-slate-800 mt-0.5"><?= e($saya['nik']) ?></div>
                </div>
                <div>
                    <div class="text-emerald-700 font-semibold">Jabatan Utama</div>
                    <div class="font-bold text-slate-800 mt-0.5"><?= e($saya['jabatan']) ?></div>
                </div>
                <div>
                    <div class="text-emerald-700 font-semibold">Role Akses</div>
                    <div class="font-bold text-slate-800 mt-0.5"><?= e(labelRole($saya['role'])) ?></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="nama" required value="<?= e($saya['nama']) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Rincian Jabatan</label>
                    <input type="text" name="sub_jabatan" value="<?= e($saya['sub_jabatan']) ?>" placeholder="Contoh: Kaur Keuangan / Kepala Dusun II"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="<?= e($saya['no_hp']) ?>" placeholder="08xxxxxxxxxx"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Username Login *</label>
                    <input type="text" name="username" required minlength="4" maxlength="50" value="<?= e($saya['username']) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Alamat Domisili</label>
                <textarea name="alamat" rows="2" placeholder="Contoh: Kp. Neglasari RT 01/RW 01, Desa Neglasari, Kec. Jatiwaras"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none"><?= e($saya['alamat']) ?></textarea>
            </div>

            <hr class="border-slate-200">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Ubah Password (Opsional &mdash; Kosongkan jika tidak ingin diganti)</div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Password Baru</label>
                    <div class="relative">
                        <input type="password" id="profil_password" name="password" minlength="6" placeholder="Min. 6 karakter"
                               class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        <button type="button" onclick="togglePasswordVisibility('profil_password', this)"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-emerald-700"
                                aria-label="Tampilkan atau sembunyikan password baru" title="Lihat / Sembunyikan Password">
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
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <input type="password" id="profil_password_confirm" name="password_confirm" minlength="6" placeholder="Ulangi password baru"
                               class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        <button type="button" onclick="togglePasswordVisibility('profil_password_confirm', this)"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-emerald-700"
                                aria-label="Tampilkan atau sembunyikan konfirmasi password" title="Lihat / Sembunyikan Password">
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
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="<?= e(url('pages/pegawai.php')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm transition">
                    Simpan Data Saya
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
