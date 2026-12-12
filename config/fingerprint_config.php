<?php
// File ini untuk konfigurasi merk alat fingerprint dan format file export (mudah diganti tanpa mengubah kode utama)

/*
 * ============================================================================
 * PANDUAN MENGGANTI MERK ALAT FINGERPRINT DI KANTOR DESA NEGLASARI
 * ============================================================================
 *
 * Jika Kantor Desa Neglasari sudah menentukan merk mesin absensi fingerprint
 * yang digunakan (misalnya ZKTeco, Fingerspot, Solution, atau merk lain),
 * Anda CUKUP mengubah nilai 'active_brand' di bawah ini TANPA mengubah kode
 * di halaman fingerprint_import.php maupun proses/fingerprint_proses.php!
 *
 * LANGKAH-LANGKAH MENGGANTI MERK ALAT:
 * 1. Export data absensi dari software bawaan mesin fingerprint (misal ZKTime.Net,
 *    Fingerspot Personnel, atau Attendance Management Solution) ke format .CSV atau .XLSX.
 * 2. Buka file CSV/Excel tersebut di Notepad / Excel untuk melihat urutan kolomnya
 *    (ingat: indeks kolom di komputer dimulai dari angka 0 -> Kolom A = 0, Kolom B = 1, dst).
 * 3. Ubah nilai 'active_brand' di bawah menjadi salah satu preset:
 *      - 'zkteco'      -> Untuk mesin ZKTeco (export standar: PIN, DateTime, Status)
 *      - 'fingerspot'  -> Untuk mesin Fingerspot (export standar: PIN, Tanggal, Jam, Status)
 *      - 'solution'    -> Untuk mesin Solution (export standar: AC-No, Name, Time, State)
 *      - 'custom'      -> Jika susunan kolom mesin Anda berbeda dari 3 merk di atas
 * 4. Jika memilih 'custom', sesuaikan nomor indeks kolom pada blok 'custom' di bawah:
 *      - 'id_col'       : Nomor kolom Fingerprint ID / PIN pegawai (harus cocok dengan kolom fingerprint_id di tabel pegawai)
 *      - 'datetime_col' : Nomor kolom jika Tanggal & Jam digabung dalam 1 kolom (isi null jika terpisah)
 *      - 'date_col'     : Nomor kolom Tanggal (jika terpisah dari jam, isi null jika gabung)
 *      - 'time_col'     : Nomor kolom Jam (jika terpisah dari tanggal, isi null jika gabung)
 *      - 'status_col'   : Nomor kolom kode Masuk/Pulang (isi null jika mesin tidak mengekspor kode status;
 *                         sistem otomatis menjadikan scan pertama = MASUK dan scan terakhir = PULANG)
 *      - 'delimiter'    : Pemisah CSV, biasanya ',' (koma), ';' (titik koma), atau "\t" (tab)
 *      - 'in_codes'     : Daftar teks/kode yang dianggap MASUK (contoh: ['0', 'C/In', 'Check In', 'Masuk'])
 *      - 'out_codes'    : Daftar teks/kode yang dianggap PULANG (contoh: ['1', 'C/Out', 'Check Out', 'Pulang'])
 * 5. Simpan file ini. Halaman Import Fingerprint otomatis menggunakan aturan merk baru tersebut!
 * ============================================================================
 */

return [
    // UBAH NILAI DI BAWAH INI SAAT MERK ALAT SUDAH DITENTUKAN:
    // Pilihan: 'zkteco', 'fingerspot', 'solution', 'custom'
    'active_brand' => 'zkteco',

    // Daftar Preset Format File per Merk Mesin Fingerprint
    'brands' => [
        'zkteco' => [
            'label'        => 'ZKTeco (Standar CSV / Excel)',
            'description'  => 'Format kolom: [0] Fingerprint ID / PIN, [1] Tanggal & Jam (YYYY-MM-DD HH:MM:SS), [2] Status (0/C-In = Masuk, 1/C-Out = Pulang)',
            'delimiter'    => ',',
            'skip_header'  => true,
            'id_col'       => 0,
            'datetime_col' => 1,
            'date_col'     => null,
            'time_col'     => null,
            'status_col'   => 2,
            'in_codes'     => ['0', 'in', 'c/in', 'c-in', 'check in', 'masuk', 'i'],
            'out_codes'    => ['1', 'out', 'c/out', 'c-out', 'check out', 'pulang', 'o'],
        ],

        'fingerspot' => [
            'label'        => 'Fingerspot (Fingerspot Personnel CSV / Excel)',
            'description'  => 'Format kolom: [0] PIN, [1] Nama (opsional), [2] Tanggal (YYYY-MM-DD / DD-MM-YYYY), [3] Jam (HH:MM:SS), [4] Scan Type',
            'delimiter'    => ',',
            'skip_header'  => true,
            'id_col'       => 0,
            'datetime_col' => null,
            'date_col'     => 2,
            'time_col'     => 3,
            'status_col'   => 4,
            'in_codes'     => ['0', '1', 'in', 'masuk', 'scan masuk', 'check in'],
            'out_codes'    => ['2', 'out', 'pulang', 'scan pulang', 'check out'],
        ],

        'solution' => [
            'label'        => 'Solution (Attendance Management CSV / Excel)',
            'description'  => 'Format kolom: [0] AC-No / ID, [1] Nama, [2] Date/Time, [3] New State (C/In atau C/Out)',
            'delimiter'    => ',',
            'skip_header'  => true,
            'id_col'       => 0,
            'datetime_col' => 2,
            'date_col'     => null,
            'time_col'     => null,
            'status_col'   => 3,
            'in_codes'     => ['0', 'c/in', 'in', 'masuk', 'check-in'],
            'out_codes'    => ['1', 'c/out', 'out', 'pulang', 'check-out'],
        ],

        'custom' => [
            'label'        => 'Custom / Merk Lain (Dapat Disesuaikan)',
            'description'  => 'Sesuaikan nomor indeks kolom pada blok custom di file config/fingerprint_config.php',
            'delimiter'    => ';',
            'skip_header'  => true,
            'id_col'       => 0,
            'datetime_col' => 1,
            'date_col'     => null,
            'time_col'     => null,
            'status_col'   => null, // null = otomatis scan paling awal = MASUK, paling akhir = PULANG
            'in_codes'     => ['0', 'in', 'masuk'],
            'out_codes'    => ['1', 'out', 'pulang'],
        ],
    ],
];
