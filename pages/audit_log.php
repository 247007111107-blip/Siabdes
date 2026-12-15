<?php
// Halaman Audit Log Aktivitas Admin & Verifikator (khusus Admin & Kepala Desa)

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$currentUser = requireRole(['admin', 'kepala_desa']);
ensureExtendedSchema($pdo);

$pageTitle  = 'Audit Log Aktivitas';
$activeMenu = 'audit_log';

$filterAksi = trim($_GET['aksi'] ?? '');
$aksiList   = $pdo->query('SELECT DISTINCT aksi FROM audit_log ORDER BY aksi ASC')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT * FROM audit_log';
$params = [];
if ($filterAksi !== '') {
    $sql .= ' WHERE aksi = :aksi';
    $params[':aksi'] = $filterAksi;
}
$sql .= ' ORDER BY created_at DESC, id DESC LIMIT 150';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

require_once __DIR__ . '/layout_header.php';
?>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-800">Riwayat Audit Aktivitas Sistem</h3>
            <p class="text-xs text-slate-500 mt-0.5">Menampilkan hingga 150 catatan aktivitas penting (perubahan pegawai, jadwal, hari libur, import, dan verifikasi).</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <select name="aksi" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold">
                <option value="">Semua Jenis Aksi</option>
                <?php foreach ($aksiList as $ak): ?>
                    <option value="<?= e($ak) ?>" <?= $filterAksi === $ak ? 'selected' : '' ?>><?= e($ak) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($filterAksi !== ''): ?>
                <a href="<?= e(url('pages/audit_log.php')) ?>" class="px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-600">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-100 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Pelaku</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Target</th>
                    <th class="px-4 py-3">Detail</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-xs">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada catatan aktivitas yang terekam.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono whitespace-nowrap text-slate-600"><?= e(date('d/m/Y H:i:s', strtotime($log['created_at']))) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= e($log['user_nama']) ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-mono text-[11px] font-bold">
                                    <?= e($log['aksi']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-700 font-medium"><?= e($log['target'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-slate-600 max-w-md"><?= e($log['detail'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-mono text-slate-400"><?= e($log['ip_address'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
