<?php
// File ini untuk halaman form edit data pegawai Kantor Desa Neglasari (khusus Admin)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);
$pageTitle   = 'Edit Pegawai Desa';
$activeMenu  = 'pegawai';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM pegawai WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pegawai = $stmt->fetch();

if (!$pegawai) {
    setFlash('error', 'Data pegawai tidak ditemukan.');
    redirect('pages/pegawai.php');
}

require_once __DIR__ . '/layout_header.php';
?>

<div class="max-w-3xl bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-5 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-800">Edit Data: <?= e($pegawai['nama']) ?></h3>
            <p class="text-xs text-slate-500">Perbarui biodata, jabatan, pas foto, atau reset password pegawai.</p>
        </div>
        <a href="<?= e(url('pages/pegawai.php')) ?>" class="text-xs font-semibold text-slate-600 hover:text-slate-900 shrink-0">&larr; Kembali</a>
    </div>

    <form action="<?= e(url('proses/pegawai_update.php')) ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int)$pegawai['id'] ?>">

        <!-- Pas Foto Profil Formal -->
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
            <?php $existingFotoUrl = urlFotoProfil($pegawai['foto_profil'] ?? null); ?>
            <img id="preview-foto-edit"
                 src="<?= $existingFotoUrl ? e($existingFotoUrl) : "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 150'%3E%3Crect width='120' height='150' fill='%231d4ed8'/%3E%3Ccircle cx='60' cy='54' r='24' fill='%23e2e8f0'/%3E%3Cpath d='M22 142c4-28 20-42 38-42s34 14 38 42' fill='%23e2e8f0'/%3E%3C/svg%3E" ?>"
                 alt="Pas Foto <?= e($pegawai['nama']) ?>"
                 class="h-24 w-20 rounded-xl object-cover object-top border-2 border-white shadow bg-blue-700 shrink-0">
            <div class="flex-1 w-full">
                <label class="block text-sm font-semibold text-slate-700 mb-1">Ganti Pas Foto Profil Formal (Opsional)</label>
                <p class="text-[11px] text-slate-500 mb-2">Pas foto formal latar biru atau merah (JPG/PNG/WEBP, maks. 50 MB). Kosongkan jika tidak ingin mengubah foto.</p>
                <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp"
                       onchange="if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){document.getElementById('preview-foto-edit').src=e.target.result;};r.readAsDataURL(this.files[0]);}"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 cursor-pointer">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">NIPD (Nomor Induk Perangkat Desa) *</label>
                <input type="text" name="nik" required maxlength="30" value="<?= e($pegawai['nik']) ?>" placeholder="Contoh: 3206122001001"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" required value="<?= e($pegawai['nama']) ?>"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Jabatan Utama *</label>
                <select name="jabatan" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <?php foreach (['Kepala Desa', 'Sekdes', 'Kaur', 'Kadus', 'Staff'] as $j): ?>
                        <option value="<?= e($j) ?>" <?= $pegawai['jabatan'] === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Rincian Jabatan</label>
                <input type="text" name="sub_jabatan" value="<?= e($pegawai['sub_jabatan']) ?>" placeholder="Contoh: Kaur Keuangan / Kepala Dusun II"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
                <input type="text" name="no_hp" value="<?= e($pegawai['no_hp']) ?>" placeholder="08xxxxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Alamat</label>
                <input type="text" name="alamat" value="<?= e($pegawai['alamat']) ?>" placeholder="Alamat domisili di Desa Neglasari"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
        </div>

        <hr class="border-slate-200">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Username *</label>
                <input type="text" name="username" required value="<?= e($pegawai['username']) ?>"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Password Baru (Kosongkan jika tidak diubah)</label>
                <div class="relative">
                    <input type="password" id="edit_password" name="password" minlength="6" placeholder="Isi hanya jika ingin reset password"
                           class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <button type="button" onclick="togglePasswordVisibility('edit_password', this)"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-emerald-700"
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
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Role Akses *</label>
                <select name="role" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="pegawai" <?= $pegawai['role'] === 'pegawai' ? 'selected' : '' ?>>Pegawai Desa</option>
                    <option value="kepala_desa" <?= $pegawai['role'] === 'kepala_desa' ? 'selected' : '' ?>>Kepala Desa (Bisa Approve)</option>
                    <option value="admin" <?= $pegawai['role'] === 'admin' ? 'selected' : '' ?>>Admin / Operator Desa</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Status Akun *</label>
                <select name="status_aktif" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="1" <?= (int)$pegawai['status_aktif'] === 1 ? 'selected' : '' ?>>Aktif</option>
                    <option value="0" <?= (int)$pegawai['status_aktif'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="<?= e(url('pages/pegawai.php')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
