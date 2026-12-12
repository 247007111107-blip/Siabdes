<?php
// File ini untuk halaman form tambah data pegawai baru Kantor Desa Neglasari

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin']);
$pageTitle   = 'Tambah Pegawai Desa';
$activeMenu  = 'pegawai';

require_once __DIR__ . '/layout_header.php';
?>

<div class="max-w-3xl bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-5 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-800">Formulir Pegawai Baru</h3>
            <p class="text-xs text-slate-500">Tambahkan perangkat desa beserta Fingerprint ID untuk sinkronisasi mesin absensi.</p>
        </div>
        <a href="<?= e(url('pages/pegawai.php')) ?>" class="text-xs font-semibold text-slate-600 hover:text-slate-900">&larr; Kembali</a>
    </div>

    <form action="<?= e(url('proses/pegawai_simpan.php')) ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <!-- Upload Pas Foto Profil Formal -->
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
            <img id="preview-foto-tambah"
                 src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 150'%3E%3Crect width='120' height='150' fill='%231d4ed8'/%3E%3Ccircle cx='60' cy='54' r='24' fill='%23e2e8f0'/%3E%3Cpath d='M22 142c4-28 20-42 38-42s34 14 38 42' fill='%23e2e8f0'/%3E%3C/svg%3E"
                 alt="Preview Pas Foto Formal"
                 class="h-24 w-20 rounded-xl object-cover object-top border-2 border-white shadow bg-blue-700 shrink-0">
            <div class="flex-1 w-full">
                <label class="block text-sm font-semibold text-slate-700 mb-1">Pas Foto Profil Formal (Latar Biru / Merah) *</label>
                <p class="text-[11px] text-slate-500 mb-2">Gunakan pas foto formal berpakaian dinas/rapi latar biru atau merah (JPG/PNG/WEBP, maks. 3 MB).</p>
                <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" required
                       onchange="if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){document.getElementById('preview-foto-tambah').src=e.target.result;};r.readAsDataURL(this.files[0]);}"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 cursor-pointer">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">NIK *</label>
                <input type="text" name="nik" required minlength="16" maxlength="20" placeholder="3204xxxxxxxxxxxx"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Fingerprint ID (PIN di Mesin)</label>
                <input type="text" name="fingerprint_id" maxlength="50" placeholder="Contoh: 1009"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" required placeholder="Nama lengkap pegawai"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Jabatan Utama *</label>
                <select name="jabatan" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="Kepala Desa">Kepala Desa</option>
                    <option value="Sekdes">Sekdes</option>
                    <option value="Kaur">Kaur</option>
                    <option value="Kadus">Kadus</option>
                    <option value="Staff" selected>Staff</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Rincian Jabatan (Opsional)</label>
                <input type="text" name="sub_jabatan" placeholder="Contoh: Kaur Keuangan / Kepala Dusun II"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
                <input type="text" name="no_hp" placeholder="08xxxxxxxxxx"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Alamat</label>
            <textarea name="alamat" rows="2" placeholder="Alamat domisili di Desa Neglasari"
                      class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Kondisi Khusus (Opsional)</label>
            <input type="text" name="catatan_kondisi" placeholder="Contoh: Tangan luka / disabilitas / kesulitan scan sidik jari"
                   class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>

        <hr class="border-slate-200">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Pengaturan Akun Login</div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Username *</label>
                <input type="text" name="username" required minlength="4" maxlength="50"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Password *</label>
                <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Role Akses *</label>
                <select name="role" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="pegawai" selected>Pegawai Desa</option>
                    <option value="kepala_desa">Kepala Desa (Bisa Approve)</option>
                    <option value="admin">Admin / Operator Desa</option>
                </select>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="<?= e(url('pages/pegawai.php')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition">
                Simpan Data Pegawai
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
