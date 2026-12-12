<?php
// File ini untuk konfigurasi lokasi dan metode perhitungan Jadwal Sholat (Aladhan API)
// Admin cukup mengubah nilai di file ini jika lokasi Desa Neglasari berbeda, tanpa mengubah file kode lain.

/*
 * ============================================================================
 * PANDUAN GANTI KOTA / LOKASI JADWAL SHOLAT
 * ============================================================================
 * 1. Ubah 'kota' sesuai nama kota/kabupaten terdekat (contoh: 'Tasikmalaya',
 *    'Bandung', 'Garut', 'Ciamis', 'Banjar', 'Jakarta').
 * 2. Sesuaikan 'latitude' dan 'longitude' dengan titik koordinat Desa Neglasari
 *    (bisa disalin dari Google Maps). Koordinat ini digunakan sebagai cadangan
 *    otomatis jika nama kota tidak dikenali oleh API.
 * 3. 'metode' = 20 adalah standar resmi Kementerian Agama Republik Indonesia
 *    (Kemenag RI). Sebaiknya tetap menggunakan angka 20 untuk wilayah Indonesia.
 * 4. Setelah menyimpan file ini, buka halaman jadwal_sholat.php lalu klik
 *    tombol "Refresh dari API" agar jadwal langsung diperbarui.
 * ============================================================================
 */

return [
    'kota'      => 'Tasikmalaya', // Lokasi Kabupaten / Kota Tasikmalaya (Desa Neglasari, Kec. Jatiwaras)
    'latitude'  => -7.4668407,    // Koordinat Kantor Kepala Desa Neglasari, Kec. Jatiwaras, Kab. Tasikmalaya
    'longitude' => 108.2225101,   // Koordinat Kantor Kepala Desa Neglasari, Kec. Jatiwaras, Kab. Tasikmalaya
    'metode'    => 20,            // 20 = Kementerian Agama Republik Indonesia (Kemenag RI)
];
