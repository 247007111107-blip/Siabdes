# Dokumentasi Fitur SIABDES — Desa Neglasari

**SIABDES (Sistem Informasi Absensi Desa Neglasari)**  
**Instansi:** Pemerintah Desa Neglasari, Kecamatan Jatiwaras, Kabupaten Tasikmalaya  
**Teknologi:** PHP Native 8.x (PDO Prepared Statement) • MySQL • Tailwind CSS • Aladhan Prayer Times API

Dokumen ini merangkum fitur tambahan terbaru yang telah diterapkan ke dalam proyek SIABDES, panduan konfigurasi untuk Admin Desa, serta rancangan rekomendasi fitur lanjutan.

---

## 1. Jam Live WIB Real-Time + Status Jam Kerja

**File komponen:** `components/jam.php`

### Kemampuan Utama
- Menampilkan jam digital real-time format **`HH:MM:SS WIB`** beserta hari dan tanggal lengkap Bahasa Indonesia (contoh: `Jumat, 11 Desember 2026`).
- Menggunakan zona waktu server **`Asia/Jakarta` (UTC+7)** yang disinkronkan melalui epoch server, sehingga jam tetap akurat meskipun jam atau zona waktu pada laptop/HP pengguna salah.
- Membaca pengaturan jam masuk, jam pulang, dan hari kerja aktif secara dinamis dari tabel `jadwal_kerja` (hasil pengaturan menu **Jadwal & Radius Kantor** / `pages/jadwal.php`).
- Menampilkan indikator status otomatis setiap detik:
  - **`Jam Kerja Berlangsung`** (badge hijau berkedip) saat berada pada hari kerja dan di antara jam masuk–jam pulang.
  - **`Di Luar Jam Kerja`** (badge abu/amber) di luar jam operasional atau saat hari libur.
- Otomatis tersembunyi saat halaman dicetak/export PDF (`class="no-print"`).

### Halaman yang Menampilkan Jam Live
- `pages/dashboard.php` (mode kartu standar)
- `pages/absen.php` (mode kartu standar)
- `laporan/laporan.php` (mode kartu standar)
- `jadwal_sholat.php` (mode kartu standar)
- `pages/login.php` (mode ringkas: `$jamMode = 'compact';`)

### Cara Memanggil di Halaman Baru
```php
<!-- Mode kartu standar -->
<?php include __DIR__ . '/../components/jam.php'; ?>

<!-- Mode ringkas (cocok untuk header sempit / halaman login) -->
<?php $jamMode = 'compact'; include __DIR__ . '/../components/jam.php'; ?>
```

---

## 2. Jadwal Sholat Otomatis + Display Masjid Modern

Fitur Jadwal Sholat dirancang modular dengan pemisahan konfigurasi, helper API, widget dashboard, tampilan harian, dan form edit fallback Admin.

### Daftar File
| File | Fungsi |
|---|---|
| `config/jadwal_sholat_config.php` | Konfigurasi lokasi (`kota`, `latitude`, `longitude`, `metode`). |
| `config/jadwal_sholat_helper.php` | Pengambilan data API Aladhan, cache harian, fallback offline, dan hitung mundur sholat berikutnya. |
| `components/jadwal_sholat_widget.php` | Widget ringkas di Dashboard dengan background masjid & highlight sholat berikutnya. |
| `jadwal_sholat.php` | Controller halaman khusus Jadwal Sholat + proses simpan/hapus fallback Admin. |
| `jadwal_sholat_tampil.php` | Tampilan Display Masjid penuh (jam emas besar, kartu sholat berikutnya, panel 7 waktu, filter tanggal). |
| `jadwal_sholat_edit.php` | Form khusus Admin untuk mengisi jadwal fallback manual per hari (Senin–Minggu) dan per tanggal tertentu. |
| `assets/img/bg_masjid.jpg` | Foto background masjid HD untuk widget & display penuh. |
| `data/` | Penyimpanan otomatis cache harian API (`jadwal_sholat_cache.json`) dan jadwal fallback Admin (`jadwal_sholat_manual.json`), dilindungi `.htaccess`. |

### Sumber Data & Sistem Fallback Offline
1. **Utama (Online):** Mengambil 7 waktu (**Imsak, Subuh, Terbit, Dzuhur, Ashar, Maghrib, Isya**) dari API gratis Aladhan (`https://api.aladhan.com/v1/timingsByCity`) dengan metode **20 (Kementerian Agama RI / Kemenag)**, lalu di-cache per hari agar halaman tetap cepat.
2. **Cadangan Koordinat:** Jika nama kota tidak ditemukan oleh geocoder API, sistem otomatis beralih menggunakan `latitude` dan `longitude` dari `config/jadwal_sholat_config.php`.
3. **Fallback Offline (Tanpa Internet / API Error):** Otomatis menampilkan jadwal manual yang diatur Admin melalui tab **Edit Fallback Manual (Admin)** di `jadwal_sholat.php` (prioritas: jadwal khusus per tanggal → jadwal default per hari Senin–Minggu).
4. **Highlight Sholat Berikutnya:** Menampilkan teks & hitung mundur live (misal: `Sholat Berikutnya: Maghrib - 18:05 (5 menit lagi)` + `-00:05:00`) dan menyorot kartu waktu sholat berikutnya dengan warna emas.

### Cara Ganti Kota / Lokasi Jadwal Sholat
Buka `config/jadwal_sholat_config.php` lalu ubah nilainya sesuai kebutuhan:

```php
return [
    'kota'      => 'Tasikmalaya', // Ubah nama kota/kabupaten, misal: 'Bandung', 'Garut', 'Ciamis'
    'latitude'  => -7.3506,       // Koordinat Desa Neglasari (salin dari Google Maps)
    'longitude' => 108.2172,      // Koordinat Desa Neglasari (salin dari Google Maps)
    'metode'    => 20,            // 20 = Kementerian Agama RI (Kemenag)
];
```

Setelah disimpan, buka `jadwal_sholat.php` dan klik tombol **"Refresh dari API Aladhan"** agar cache diperbarui dengan lokasi baru.

---

## 3. Konsep Web Profil Desa Sunda & Background Kantor Desa

### Sambutan Khas Desa Sunda
Fungsi `sapaanSunda()` pada `config/function.php` memberikan sapaan ramah khas Tatar Sunda secara otomatis mengikuti jam WIB:

| Rentang Jam (WIB) | Sapaan |
|---|---|
| `04:00 – 10:59` | *Sampurasun, Wilujeng Sumping! Wilujeng Enjing...* |
| `11:00 – 14:59` | *Sampurasun, Wilujeng Sumping! Wilujeng Siang...* |
| `15:00 – 17:59` | *Sampurasun, Wilujeng Sumping! Wilujeng Sonten...* |
| `18:00 – 03:59` | *Sampurasun, Wilujeng Sumping! Wilujeng Wengi...* |

Sapaan tampil pada:
- Notifikasi flash saat login berhasil (`proses/auth_login.php`).
- Panel kiri Portal Login (`pages/login.php`).
- Hero Banner Dashboard (`pages/dashboard.php`).

### Background Foto Asli Kantor Desa
- Disimpan di `assets/img/kantor_desa_neglasari.jpg` dan dipasang di **Halaman Login** serta **Hero Banner Dashboard**.
- **Cara mengganti foto:** Cukup timpa file `assets/img/kantor_desa_neglasari.jpg` (atau `assets/img/bg_masjid.jpg` untuk jadwal sholat) dengan foto baru berformat `.jpg` tanpa perlu mengubah kode PHP.
- **Tips visual:** Gunakan foto orientasi *landscape* (horizontal) beresolusi HD pada siang cerah tanpa watermark agar tampilan Hero Banner Dashboard lebih tajam.

---

## 4. Pas Foto Profil Formal Pegawai (Latar Biru / Merah)

### Perubahan Database
Tabel `pegawai` memiliki kolom tambahan:
```sql
ALTER TABLE pegawai ADD COLUMN foto_profil VARCHAR(255) DEFAULT NULL AFTER catatan_kondisi;
```
*(Sudah masuk ke `database.sql` dan otomatis dicek oleh helper `ensureFotoProfilColumn($pdo)`.)*

### Alur Unggah & Validasi (Khusus Admin)
- **Pendaftaran Mandiri Dinonaktifkan:** Demi keamanan sistem pemerintahan desa, tautan *"Daftar di sini"* beserta halaman registrasi publik telah dihapus. Penambahan akun pegawai baru **hanya dapat dilakukan oleh Admin Desa**.
- **Kelola Pegawai oleh Admin (`pages/pegawai_tambah.php`, `pages/pegawai_edit.php`):** Admin wajib mengunggah pas foto formal berpakaian dinas/rapi berlatar **Biru** atau **Merah** (format JPG/PNG/WEBP, maks. 50 MB, dengan live preview 3x4) saat menambahkan pegawai baru, dan dapat menggantinya kapan saja melalui menu Edit Pegawai.
- **Lokasi File:** `assets/uploads/profil/`.
- **Penampilan Avatar:** Ditampilkan otomatis di **Hero Dashboard**, **Sidebar & Header** (`pages/layout_header.php`), serta daftar **Data Pegawai** (`pages/pegawai.php`) dengan `object-cover object-top` agar wajah pas foto tidak terpotong. Akun lama tanpa foto akan menampilkan inisial nama secara otomatis.

---

## 5. Grafik Kehadiran Interaktif & Daftar Absensi Hari Ini

**File komponen:** `components/grafik_kehadiran.php` (di-include di `pages/dashboard.php`)

### Kemampuan Utama
- **Grafik Area "Tren Kehadiran" (kiri, 8 kolom):**
  - Menampilkan persentase kehadiran pegawai harian (`0%`–`100%`) dengan garis hijau zamrud, gradasi area halus, titik putih berbingkai hijau, dan titik hijau solid untuk hari ini.
  - Dilengkapi pemilih rentang **7 Hari Terakhir**, **14 Hari Terakhir**, dan **30 Hari Terakhir** tanpa reload halaman.
  - Tooltip interaktif saat kursor diarahkan ke titik tanggal (menampilkan persentase, jumlah hadir, tepat waktu, dan terlambat).
- **Grafik Donut "Status Hari Ini" (kanan, 4 kolom):**
  - Menampilkan total pegawai aktif di tengah cincin donut beserta legenda berangka untuk **Tepat waktu**, **Terlambat**, **Pending Manual**, dan **Belum hadir**.
  - Otomatis menyesuaikan tampilan pribadi untuk akun role **Pegawai** (*Tren Kehadiran Saya* & *Status Bulan Ini*).
- **100% Siap Offline (SVG + Vanilla JS):** Tidak bergantung pada CDN grafik eksternal sehingga tetap tampil cepat dan tajam meskipun server XAMPP sedang offline.
- **Daftar Absensi Hari Ini (`pages/dashboard.php`):** Menampilkan seluruh pegawai aktif beserta avatar foto profil, jabatan, jam masuk/pulang, metode, badge status, pencarian live, filter status, dan tombol **Ekspor Excel**.

---

## 6. Alur Kerja Resmi & Kontrol Keamanan SIABDES

Seluruh alur kerja disesuaikan dengan tata kelola administrasi resmi Kantor Desa Neglasari:

### Hak Akses Berdasarkan Role
| Fitur / Aksi | Admin / Operator Desa | Kepala Desa | Pegawai Desa |
|---|:---:|:---:|:---:|
| Pendaftaran mandiri publik | Dihapus | Dihapus | Dihapus |
| Tambah / Edit / Hapus Data Pegawai | Ya | Lihat saja | Tidak |
| Pengaturan Jadwal Kerja, Radius GPS, & Hari Libur | Ya | Lihat Hari Libur | Lihat Hari Libur |
| Import Data Mesin Fingerprint | Ya | Tidak | Tidak |
| Edit Fallback Manual Jadwal Sholat | Ya | Tidak | Tidak |
| Display QR Code Kantor (Kiosk) | Ya | Ya | Tidak |
| Verifikasi Manual / Dinas Luar / Izin & Cuti | Ya *(selain milik sendiri)* | Ya *(selain milik sendiri)* | Tidak |
| Laporan Harian, Rekap Bulanan, & Export Excel/PDF | Ya | Ya | Tidak |
| Audit Log Aktivitas | Ya | Ya | Tidak |
| Absen QR Code, Dinas Luar, Izin/Cuti, & Manual Darurat | Ya | Ya | Ya |
| Profil & Ganti Password Mandiri | Ya | Ya | Ya |
| Riwayat Absensi & Jadwal Sholat | Semua pegawai | Semua pegawai | Milik sendiri |

### Aturan Logis & Keamanan yang Diterapkan
1. **Tanpa Registrasi Publik:** Hanya Admin yang berhak menambahkan akun pegawai baru beserta pas foto profil formal (validasi ketat di sisi server).
2. **Validasi Akun Aktif Real-Time (`requireLogin()`):** Jika Admin menonaktifkan (`status_aktif = 0`) atau menghapus akun pegawai, sesi pegawai tersebut langsung terputus otomatis pada permintaan berikutnya dan perubahan role langsung tersinkronisasi.
3. **Anti Self-Approval:** Admin maupun Kepala Desa tidak dapat menyetujui atau menolak pengajuan (Absen Manual, Dinas Luar, Izin/Cuti) milik dirinya sendiri — wajib diverifikasi oleh pejabat verifikator lain.
4. **Proteksi Admin Terakhir:** Admin tidak bisa menonaktifkan/menghapus akunnya sendiri maupun menurunkan satu-satunya Admin aktif tersisa di sistem.
5. **Validasi Hari Kerja, Libur, & Urutan MASUK → PULANG:** Absen QR Code dan Absen Manual Darurat hanya dibuka pada hari kerja aktif non-libur (`jadwal_kerja.hari_kerja` dikurangi `hari_libur`), dan pegawai tidak dapat melakukan absen **PULANG** sebelum absen **MASUK** tercatat (atau diajukan untuk manual).
6. **Integritas Jadwal & Fingerprint:** Pengaturan jadwal memvalidasi `jam_pulang > jam_masuk` dan koordinat GPS valid; import fingerprint hanya memproses pegawai berstatus aktif dan tidak menimpa `DINAS_LUAR`, `IZIN`, `SAKIT`, `CUTI`, maupun `MANUAL`/`QR_CODE` yang lebih awal.
7. **Rate Limit Login & Proteksi Upload:** Login gagal 5x berturut-turut dikunci sementara 5 menit (`login_attempts`), seluruh file sensitif (`selfie`, `bukti`, `spt`, `dinas_luar`, `izin_cuti`, `profil`) dilayani lewat proxy terautentikasi [proses/lihat_file.php](proses/lihat_file.php) + `.htaccess`, dan aktivitas penting dicatat di `audit_log`.

---

## 7. Fitur Lengkap Absensi Hybrid & Administrasi Terpasang

1. **Absensi QR Code Dinamis (`pages/qr_display.php` & `pages/qr_absen.php`):** QR Kantor Desa diperbarui tiap 30 detik (token valid 60 detik), mendukung mode layar Kiosk (`?kiosk=1`), scanner kamera HP/gambar QR, dan opsi wajib/opsional GPS di menu Jadwal.
2. **Dinas Luar / Tugas Luar Kota (`pages/dinas_luar.php` & `pages/dinas_luar_approve.php`):** Bebas batas radius kantor desa namun tetap merekam koordinat GPS lokasi tugas, wajib unggah SPT (gambar/PDF) + foto kegiatan, serta verifikasi Admin/Kades.
3. **Izin, Sakit, & Cuti (`pages/izin_cuti.php` & `pages/izin_cuti_approve.php`):** Pengajuan rentang tanggal hari kerja beserta lampiran opsional surat dokter/izin agar tidak dihitung Alpa.
4. **Kalender Hari Libur & Rekap Bulanan (`pages/hari_libur.php` & `laporan/laporan.php?mode=bulanan`):** Hari libur nasional/desa otomatis memotong hitungan hari kerja berjalan dan menampilkan rekap disiplin bulanan per pegawai (Web, Excel `.xls`, dan PDF).
5. **Profil & Ganti Password Mandiri (`pages/profil.php`):** Pegawai dapat memperbarui kontak, alamat, pas foto, dan mengganti password akunnya secara mandiri.

---

## 8. Langkah Awal Persiapan Data Produksi

1. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Login di `http://localhost/siabdes/pages/login.php` menggunakan akun Admin awal (`username: admin`, `password: password`).
3. Buka menu **Data Pegawai** (`pages/pegawai.php`):
   - Edit akun `Admin Desa Neglasari` untuk mengisi NIPD/Nama asli, mengunggah pas foto profil formal, dan **mengganti password default**.
   - Tambahkan data sungguhan **Kepala Desa**, **Sekdes**, **Kaur**, **Kadus**, dan **Staff** beserta Fingerprint ID & pas foto formal (hanya Admin yang dapat menambah akun pegawai).
4. Cek menu **Jadwal & Radius Kantor** (`pages/jadwal.php`) — koordinat default sudah mengarah ke titik **Kantor Kepala Desa Neglasari** (`-7.46684070, 108.22251010`, radius 150 m).
5. Cek menu **Jadwal Sholat** (`jadwal_sholat.php`) dan isi cadangan jadwal di tab **Edit Fallback Manual (Admin)** untuk antisipasi saat internet kantor sedang mati.
