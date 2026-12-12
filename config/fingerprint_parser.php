<?php
// File ini untuk mem-parsing file CSV dan Excel (.xlsx) hasil export mesin fingerprint menjadi array baris seragam

/**
 * Membaca seluruh baris dari file CSV atau XLSX (native PHP tanpa library eksternal)
 */
function parseFileFingerprint(string $filePath, string $ext, string $delimiter = ','): array
{
    $ext = strtolower($ext);
    if ($ext === 'xlsx') {
        return parseXlsxSimple($filePath);
    }
    return parseCsvSimple($filePath, $delimiter);
}

/**
 * Membaca file CSV / TXT dengan deteksi delimiter otomatis jika perlu
 */
function parseCsvSimple(string $filePath, string $delimiter = ','): array
{
    $rows = [];
    $handle = fopen($filePath, 'r');
    if ($handle === false) {
        return $rows;
    }

    // Deteksi delimiter jika baris pertama memakai ';' atau tab padahal config memakai ','
    $firstLine = fgets($handle);
    if ($firstLine !== false) {
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine); // Hapus UTF-8 BOM
        if (substr_count($firstLine, ';') > substr_count($firstLine, $delimiter)) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, $delimiter)) {
            $delimiter = "\t";
        }
        rewind($handle);
    }

    while (($data = fgetcsv($handle, 4096, $delimiter)) !== false) {
        if (empty($data) || (count($data) === 1 && trim((string)$data[0]) === '')) {
            continue;
        }
        $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$data[0]);
        $rows[] = array_map('trim', $data);
    }

    fclose($handle);
    return $rows;
}

/**
 * Membaca sheet pertama file Excel (.xlsx) menggunakan ZipArchive + SimpleXML bawaan XAMPP
 */
function parseXlsxSimple(string $filePath): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Ekstensi PHP ZipArchive tidak aktif. Silakan aktifkan php_zip di php.ini atau gunakan format CSV.');
    }

    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new RuntimeException('Gagal membuka file Excel (.xlsx). Pastikan file tidak rusak.');
    }

    // Baca Shared Strings (teks sel Excel)
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml !== false) {
        $xml = simplexml_load_string($ssXml);
        if ($xml && isset($xml->si)) {
            foreach ($xml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } elseif (isset($si->r)) {
                    $text = '';
                    foreach ($si->r as $run) {
                        $text .= (string)$run->t;
                    }
                    $sharedStrings[] = $text;
                } else {
                    $sharedStrings[] = '';
                }
            }
        }
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    if ($sheetXml === false) {
        throw new RuntimeException('Worksheet pertama tidak ditemukan dalam file Excel (.xlsx).');
    }

    $rows = [];
    $sheet = simplexml_load_string($sheetXml);
    if (!$sheet || !isset($sheet->sheetData->row)) {
        return $rows;
    }

    foreach ($sheet->sheetData->row as $row) {
        $rowData = [];
        foreach ($row->c as $cell) {
            $ref = (string)$cell['r'];
            preg_match('/^([A-Z]+)/', $ref, $m);
            $colIndex = excelColToIndex($m[1] ?? 'A');

            $type = (string)$cell['t'];
            $val  = isset($cell->v) ? (string)$cell->v : '';
            if ($type === 's') {
                $val = $sharedStrings[(int)$val] ?? '';
            } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                $val = (string)$cell->is->t;
            }
            $rowData[$colIndex] = trim($val);
        }
        if (!empty($rowData)) {
            $maxCol = max(array_keys($rowData));
            $normalized = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $normalized[] = $rowData[$i] ?? '';
            }
            $rows[] = $normalized;
        }
    }

    return $rows;
}

/**
 * Konversi huruf kolom Excel (A, B, ..., AA) ke indeks 0-based
 */
function excelColToIndex(string $letters): int
{
    $index = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
    }
    return max(0, $index - 1);
}

/**
 * Normalisasi nilai tanggal & waktu dari berbagai format mesin fingerprint (termasuk serial number Excel)
 */
function parseDateTimeFingerprint(?string $rawDateTime, ?string $rawDate, ?string $rawTime): ?array
{
    // Jika tanggal/waktu berupa angka serial Excel (misal 46155.33194)
    if ($rawDateTime !== null && is_numeric($rawDateTime) && (float)$rawDateTime > 20000) {
        $unix = (int)round(((float)$rawDateTime - 25569) * 86400);
        return [
            'tanggal' => gmdate('Y-m-d', $unix),
            'waktu'   => gmdate('H:i:s', $unix),
        ];
    }

    $combined = '';
    if ($rawDateTime !== null && trim($rawDateTime) !== '') {
        $combined = trim($rawDateTime);
    } elseif ($rawDate !== null && $rawTime !== null) {
        $combined = trim($rawDate) . ' ' . trim($rawTime);
    }

    if ($combined === '') {
        return null;
    }

    // Ubah format DD/MM/YYYY menjadi DD-MM-YYYY agar mudah dibaca strtotime
    $normalized = preg_replace('/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', '$1-$2-$3', $combined);
    $ts = strtotime($normalized);
    if ($ts === false) {
        return null;
    }

    return [
        'tanggal' => date('Y-m-d', $ts),
        'waktu'   => date('H:i:s', $ts),
    ];
}
