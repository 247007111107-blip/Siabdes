# SIABDES - Sistem Absensi Desa Neglasari

Aplikasi web **Absensi Hybrid** (Fingerprint, QR Code Dinamis Kantor, Absensi Manual Darurat Terverifikasi, dan Dinas Luar) untuk **Pemerintah Desa Neglasari, Kecamatan Jatiwaras, Kabupaten Tasikmalaya**.

Dibangun menggunakan **PHP Native (PDO Prepared Statement) + MySQL + Tailwind CSS** dengan struktur file modular agar ringan di-hosting dan mudah dikelola oleh Operator Desa.

## Panduan Instalasi (XAMPP / Hosting)

1. **Jalankan Apache & MySQL**
   - Buka **XAMPP Control Panel** lalu klik **Start** pada **Apache** dan **MySQL**.
2. **Lokasi Folder Proyek**
   - `D:\xampp\htdocs\siabdes`
3. **Import Database Produksi (Bersih Tanpa Data Demo)**
   - Buka `http://localhost/phpmyadmin` → tab **Import** → pilih file `database.sql` → klik **Go / Import**.
   - Database `siabdes_neglasari` dibuat bersih dengan 11 tabel lengkap, 1 akun **Admin awal**, dan koordinat resmi **Kantor Kepala Desa Neglasari** (`-7.46684070, 108.22251010`).
4. **Akses Aplikasi**
   - Buka browser ke `http://localhost/siabdes`

## Langkah Awal Penggunaan Produksi

Login pertama kali menggunakan akun Admin awal:
- **Username:** `admin`
- **Password awal:** `password`

**Yang wajib dilakukan setelah login pertama:**
1. Buka menu **Data Pegawai** (`pages/pegawai.php`) → klik **Edit** pada akun `Admin Desa Neglasari` untuk mengganti **NIPD asli, Nama asli, Pas Foto Formal, dan Password baru yang kuat**.
2. Klik **+ Tambah Pegawai** untuk memasukkan seluruh data sungguhan perangkat desa (**Kepala Desa, Sekdes, Kaur, Kadus, Staff**) beserta **NIPD** dan **Pas Foto Formal** (data tambahan seperti rincian jabatan, No. HP, alamat, dan password juga dapat dilengkapi sendiri oleh pegawai melalui menu **Profil Saya**).
3. Cek menu **Jadwal & Radius Kantor** (`pages/jadwal.php`) untuk memastikan jam masuk/pulang, hari kerja, dan radius GPS sesuai kebijakan kantor desa.

## Fitur Utama SIABDES

- **Absensi Hybrid Lengkap:** Import Fingerprint (CSV/XLSX/TXT), Absen QR Code Dinamis (refresh 30 detik), Absen Manual Darurat (GPS + Selfie + Bukti + Approval), dan Dinas Luar / Tugas Luar Kota.
- **Jam Live WIB Real-Time (`components/jam.php`):** Sinkron waktu server `Asia/Jakarta` + status live *Jam Kerja Berlangsung / Di Luar Jam Kerja*.
- **Jadwal Sholat Otomatis + Display Masjid (`jadwal_sholat.php`, `components/jadwal_sholat_widget.php`):** API Aladhan (Tasikmalaya, metode Kemenag RI / 20), hitung mundur sholat berikutnya, serta fallback manual Admin saat offline. Lokasi dapat diubah di `config/jadwal_sholat_config.php`.
- **Grafik Tren Kehadiran & Status Hari Ini (`components/grafik_kehadiran.php`):** Grafik area 7/14/30 hari + donut status harian berbasis SVG siap offline.
- **Nuansa Profil Desa Sunda & Responsif Lintas Perangkat:** Sambutan Basa Sunda Lemes otomatis sesuai waktu, latar foto asli Kantor Desa Neglasari, serta navigasi bawah khusus HP & sidebar sticky di laptop.
- **Batas Unggah File hingga 50 MB + Kompresi Otomatis:** Foto ukuran besar (&gt; 350 KB) otomatis diperkecil &amp; dikompres di server agar hemat ruang hosting.
- **Hapus Otomatis Retensi 1 atau 2 Tahun (`config/retensi_helper.php`, `cron_cleanup.php`):** Riwayat absensi, log, dan file lampiran lama otomatis dibersihkan tiap 24 jam (tanpa perlu Cron Job di hosting biasa; opsional tersedia skrip CLI `cron_cleanup.php`). Data pegawai &amp; pas foto profil tidak pernah dihapus, dan periode retensi (1 Tahun / 2 Tahun / Nonaktif) dapat diatur di menu **Jadwal &amp; Radius**.
- **Absensi Masuk Fleksibel (Datang &gt; Jam 08:00 Tetap Bisa Masuk &amp; Pulang):** Pegawai yang datang melewati jam masuk (misal pukul 10:00 WIB) tetap dapat mencatat absensi MASUK (via QR Code maupun Absen Manual dengan alasan *Datang Terlambat / Menyusul* + keterangan &amp; jam masuk aktual) sehingga tetap dapat melakukan absensi PULANG.
- **Izin/Sakit/Cuti, Kalender Hari Libur, & Rekap Bulanan (`pages/izin_cuti.php`, `pages/hari_libur.php`, `laporan/laporan.php`):** Pengajuan izin/cuti terverifikasi, pengecualian hari libur nasional/desa, dan rekap disiplin bulanan per pegawai (Web, Excel, PDF).
- **Profil Mandiri, Rate Limit Login, Audit Log, & Proteksi Upload (`pages/profil_saya.php`, `pages/audit_log.php`, `proses/lihat_file.php`):** Lengkapi data profil & ganti password mandiri (dengan tombol lihat password), kunci sementara 5 menit setelah 5x salah password, pencatatan aktivitas admin/verifikator, serta proxy file terautentikasi.

## Cara Mengganti Merk Mesin Fingerprint

Buka `config/fingerprint_config.php`, lalu ubah baris `'active_brand'` sesuai merk alat yang digunakan (`zkteco`, `fingerspot`, `solution`, atau `custom`). Kode utama tidak perlu diubah.

Selengkapnya baca dokumentasi lengkap di **[DOKUMENTASI_FITUR.md](DOKUMENTASI_FITUR.md)**.
