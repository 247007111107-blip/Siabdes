<?php
// Skrip opsional untuk Cron Job hosting (hanya dapat dijalankan lewat CLI / Terminal Cron, tidak bisa dibuka lewat browser publik)
// Contoh perintah Cron Job di cPanel/DirectAdmin (jalan tiap hari jam 02:00):
// 0 2 * * * /usr/local/bin/php /home/username/public_html/siabdes/cron_cleanup.php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan melalui CLI / Cron Job server.');
}

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/function.php';
require_once __DIR__ . '/config/retensi_helper.php';

$res = jalankanAutoCleanup($pdo, null, true, ['id' => null, 'nama' => 'Cron Server']);

echo '[SIABDES Auto-Cleanup] ' . date('Y-m-d H:i:s') . PHP_EOL;
echo 'Retensi aktif : ' . ($res['retensi_tahun'] > 0 ? $res['retensi_tahun'] . ' Tahun (hapus data < ' . $res['cutoff_date'] . ')' : 'Nonaktif') . PHP_EOL;
echo 'Baris dihapus : ' . $res['rows_deleted'] . PHP_EOL;
echo 'File dihapus  : ' . $res['files_deleted'] . ' (' . formatUkuranByte($res['bytes_freed']) . ')' . PHP_EOL;
