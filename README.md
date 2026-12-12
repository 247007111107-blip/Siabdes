# SIABDES - Sistem Absensi Desa Neglasari

Aplikasi web **Absensi Hybrid** (Fingerprint sebagai metode utama + Absensi Manual via Web terverifikasi sebagai jalur darurat) untuk **Kantor Desa Neglasari**.

Dibangun menggunakan **PHP Native (PDO Prepared Statement) + MySQL + Tailwind CSS** dengan struktur file modular (< 300 baris per file) agar ringan di-hosting dan mudah di-debug.

## Panduan Instalasi Langkah demi Langkah (XAMPP)

1. **Install & Jalankan XAMPP**
   - Buka **XAMPP Control Panel**.
   - Klik **Start** pada layanan **Apache** dan **MySQL**.
2. **Lokasi Folder Proyek (Disk D)**
   - Proyek tersimpan di direktori `D:\xampp\htdocs\siabdes`.
3. **Import Database**
   - Buka browser dan akses `http://localhost/phpmyadmin`.
   - Klik tab **Import** -> pilih file `database.sql` di dalam folder `siabdes`.
   - Klik **Go / Import** di bagian bawah. Database `siabdes_neglasari` beserta tabel dan data dummy otomatis dibuat.
4. **Cek Koneksi Database (Opsional)**
   - Buka `config/koneksi.php`. Secara default konfigurasi sudah sesuai standar XAMPP (`host: localhost`, `user: root`, `pass: ""`, `db: siabdes_neglasari`).
5. **Jalankan Aplikasi**
   - Buka browser dan akses: `http://localhost/siabdes`

## Akun Demo (Data Dummy)

Semua akun dummy menggunakan password: **`password`**

| Role | Username | Nama | Keterangan |
|---|---|---|---|
| Admin / Operator Desa | `admin` | Ahmad Fauzi | Akses penuh (Pegawai, Jadwal, Import Fingerprint, Approve, Laporan) |
| Kepala Desa | `kades` | H. Asep Suryana, S.IP | Akses Dashboard, Approve/Tolak Manual, Pegawai, Laporan |
| Pegawai (Contoh Tangan Luka) | `kadus2` | Hendra Wijaya | Contoh pegawai dengan luka tangan yang menggunakan Absen Manual |
| Pegawai Lain | `sekdes`, `kaur_keu`, `kaur_umum`, `kadus1`, `staff1` | Perangkat Desa Neglasari | Akun pegawai lainnya |

## Catatan Pengujian GPS di Localhost

- Pada `http://localhost`, browser modern mengizinkan Geolocation API (GPS).
- Login sebagai `admin` -> buka menu **Jadwal & Radius Kantor** (`pages/jadwal.php`) -> klik **"Ambil Lokasi Saya Saat Ini"** -> **Simpan**. Dengan begitu, lokasi Anda saat pengujian otomatis berada di dalam radius Kantor Desa Neglasari.
- Untuk mengetes **Import Fingerprint**, buka `pages/fingerprint_import.php` lalu unggah file contoh `assets/uploads/fingerprint/sample_zkteco.csv`.

## Cara Mengganti Merk Mesin Fingerprint Nanti

Buka file `config/fingerprint_config.php`, lalu ubah baris `'active_brand'` sesuai merk alat yang digunakan (`zkteco`, `fingerspot`, `solution`, atau `custom`). Kode utama tidak perlu diubah.

## Fitur Tambahan Terbaru (Desa Neglasari, Kec. Jatiwaras, Kab. Tasikmalaya)

- **Jam Live WIB Real-Time (`components/jam.php`)**: Sinkron waktu server `Asia/Jakarta` + status live *Jam Kerja Berlangsung / Di Luar Jam Kerja* di Dashboard, Absen, Laporan, Jadwal Sholat, dan Login.
- **Jadwal Sholat Otomatis + Display Masjid (`jadwal_sholat.php`, `components/jadwal_sholat_widget.php`)**: Terhubung ke API Aladhan (Tasikmalaya, metode Kemenag RI / 20), highlight hitung mundur sholat berikutnya, serta fallback manual Admin saat offline. Lokasi dapat diubah melalui `config/jadwal_sholat_config.php`.
- **Nuansa Profil Desa Sunda & Foto Kantor Desa**: Sambutan dinamis khas Sunda (*Sampurasun, Wilujeng Sumping — Wilujeng Enjing/Siang/Sonten/Wengi*) dan latar foto asli Kantor Desa Neglasari (`assets/img/kantor_desa_neglasari.jpg`).
- **Pas Foto Profil Formal Pegawai (Khusus Admin)**: Pendaftaran mandiri dinonaktifkan demi keamanan; hanya Admin Desa yang dapat menambah pegawai baru beserta pas foto formal latar biru/merah melalui menu Data Pegawai (`pages/pegawai_tambah.php`).
- **Grafik Tren Kehadiran & Status Hari Ini (`components/grafik_kehadiran.php`)**: Grafik area persentase kehadiran 7/14/30 hari terakhir + grafik donut distribusi status hari ini (berbasis SVG siap offline) serta tabel daftar absensi hari ini dengan pencarian dan filter status di Dashboard.
- **Absensi QR Code Dinamis & Dinas Luar (`pages/qr_display.php`, `pages/qr_absen.php`, `pages/dinas_luar.php`)**: QR dinamis kantor (refresh 30 detik, opsi wajib GPS) dan pengajuan perjalanan dinas luar kota (bebas radius kantor, tetap rekam GPS + SPT + foto kegiatan).
- **Izin/Sakit/Cuti, Kalender Hari Libur, & Rekap Bulanan (`pages/izin_cuti.php`, `pages/hari_libur.php`, `laporan/laporan.php`)**: Pengajuan izin/cuti terverifikasi, pengecualian hari libur nasional/desa, dan rekap disiplin bulanan per pegawai (Web, Excel, PDF).
- **Profil Mandiri, Rate Limit Login, Audit Log, & Proteksi Upload (`pages/profil.php`, `pages/audit_log.php`, `proses/lihat_file.php`)**: Ganti password mandiri, kunci sementara 5 menit setelah 5x salah password, pencatatan aktivitas admin/verifikator, serta proxy file terautentikasi.

Selengkapnya baca dokumentasi lengkap di **[DOKUMENTASI_FITUR.md](DOKUMENTASI_FITUR.md)**.
