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
- Header Registrasi Pegawai (`pages/register.php`).
- Hero Banner Dashboard (`pages/dashboard.php`).

### Background Foto Asli Kantor Desa
- Disimpan di `assets/img/kantor_desa_neglasari.jpg` dan dipasang di **Halaman Login**, **Halaman Registrasi**, serta **Hero Banner Dashboard**.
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

### Alur Unggah & Validasi
- **Registrasi Pegawai (`pages/register.php` & `proses/auth_register.php`):** Pegawai baru **wajib** mengunggah pas foto formal berpakaian dinas/rapi berlatar **Biru** atau **Merah** (format JPG/PNG/WEBP, maks. 3 MB), dilengkapi pratinjau langsung ukuran 3x4.
- **Kelola Pegawai oleh Admin (`pages/pegawai_tambah.php`, `pages/pegawai_edit.php`):** Admin dapat menambahkan atau mengganti foto profil perangkat desa kapan saja.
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

## 6. Rancangan Rekomendasi Fitur Lanjutan: Absensi Dinas Luar / Perjalanan Dinas (DL)

Untuk operasional nyata **Kantor Desa Neglasari**, fitur **Dinas Luar / Tugas Luar Kota** sangat disarankan sebagai pengembangan tahap berikutnya karena perangkat desa sering bertugas ke Kecamatan Jatiwaras, DPMD/Pemkab Tasikmalaya, Bimtek, atau lapangan.

### Alasan Kebutuhan
- Perangkat yang bertugas di luar desa tidak dapat melakukan scan mesin fingerprint.
- Fitur *Absen Manual Darurat* saat ini membatasi validasi dalam **radius GPS 150 meter** dari kantor desa sehingga tidak dapat dipakai saat dinas luar kota.

### Rancangan Alur yang Disarankan
1. **Menu Terpisah di Sidebar:** `Dinas Luar / Tugas Luar` (`pages/dinas_luar.php`) agar tidak bercampur dengan absen manual darurat (luka jari / mesin error).
2. **Validasi Khusus:**
   - **Bebas batas radius kantor desa**, namun tetap merekam koordinat GPS lokasi tugas sebenarnya sebagai bukti kehadiran di lokasi kegiatan.
   - Wajib mengisi: **Tanggal Mulai–Selesai**, **Tujuan / Instansi**, **Keperluan Dinas**, unggah **Foto Surat Tugas (SPT)**, dan **Selfie/Foto Kegiatan di Lokasi**.
3. **Verifikasi & Rekap:**
   - Memerlukan persetujuan (**ACC**) Kepala Desa atau Admin.
   - Setelah disetujui, tercatat otomatis di riwayat `absensi` dan **Laporan Excel/PDF** dengan badge biru **`DINAS LUAR`** (tidak dihitung alpa maupun terlambat).

---

## 7. Checklist Pengujian Cepat di Localhost (XAMPP)

1. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Buka `http://localhost/siabdes/pages/login.php`:
   - Cek background foto asli Kantor Desa Neglasari, sambutan Sunda, dan Jam Live WIB.
3. Buka `http://localhost/siabdes/pages/register.php`:
   - Coba daftar pegawai baru dengan mengunggah pas foto formal (preview 3x4 tampil otomatis).
4. Login sebagai **`admin`** (password: `password`):
   - Cek notifikasi *Wilujeng Sumping*, Hero Dashboard berfoto kantor desa, Jam Live WIB + status Jam Kerja, serta Widget Jadwal Sholat dengan highlight sholat berikutnya.
5. Klik menu **Jadwal Sholat** (`http://localhost/siabdes/jadwal_sholat.php`):
   - Cek tampilan Display Masjid penuh, coba pilih tanggal lain, klik **Refresh dari API Aladhan**, dan coba tab **Edit Fallback Manual (Admin)**.
6. Buka menu **Data Pegawai** (`pages/pegawai.php`) → klik **Edit** pada salah satu pegawai untuk mengunggah/mengganti pas foto profil formal.
