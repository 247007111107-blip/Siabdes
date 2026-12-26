# Panduan Singkat Ubah Web SIABDES Jadi Aplikasi Android (.APK) — 100% Gratis

Proyek **SIABDES** sekarang sudah **siap PWA** (`manifest.webmanifest`, `sw.js`, `offline.html`, dan ikon aplikasi Desa Neglasari sudah terpasang otomatis).

---

## Syarat Wajib Sebelum Jadi APK
- SIABDES harus sudah **online di hosting dengan alamat `https://`** (contoh: `https://siabdes-neglasari.my.id`).
- Jangan pakai `http://localhost` atau link sementara Cloudflare Tunnel agar APK tidak mati saat komputer dimatikan.

---

## Cara 1: Langsung Install di HP Pegawai (Paling Cepat — 10 Detik)
1. Pegawai membuka link `https://...` SIABDES di **Google Chrome Android**.
2. Tekan tombol **"Install Aplikasi SIABDES di HP"** (atau menu titik tiga **⋮ → Tambahkan ke layar utama / Install aplikasi**).
3. Ikon **SIABDES** langsung muncul di menu HP seperti aplikasi asli, layar penuh tanpa address bar, dan kamera QR/selfie + GPS berjalan normal.

---

## Cara 2: Buat File `.APK` Gratis (Tanpa Iklan & Tanpa Watermark)
Kalau ingin file **`.apk`** yang bisa dikirim lewat WhatsApp ke perangkat desa:

1. Buka **[https://www.pwabuilder.com/](https://www.pwabuilder.com/)** di browser.
2. Masukkan alamat **HTTPS** website SIABDES Anda (misal `https://siabdes-neglasari.my.id`), lalu klik **Start**.
3. Tunggu beberapa detik sampai skor PWA muncul → klik **Package For Stores**.
4. Pilih **Android** → klik **Generate Package**.
   - **Package ID:** `id.desaneglasari.siabdes`
   - **App name:** `SIABDES`
   - **Short name:** `SIABDES`
   - Sisanya biarkan default.
5. Klik **Download Package** → ekstrak file `.zip` → Anda langsung mendapatkan file **`.apk`** (siap dibagikan & di-install di Android) dan `.aab` (kalau suatu hari mau diunggah ke Google Play Store).

---

## File PWA yang Sudah Dibuat
- `manifest.webmanifest` — Identitas aplikasi, warna tema `#064e3b`, layar penuh, dan shortcut menu cepat (*Absen QR*, *Absen Manual*, *Jadwal Sholat*).
- `sw.js` — Service Worker aman (data absensi & form PHP **tidak di-cache** agar selalu real-time).
- `offline.html` — Tampilan ramah saat HP pegawai sedang tidak ada sinyal internet.
- `assets/js/pwa.js` — Registrasi otomatis Service Worker & tombol install 1-klik.
- `assets/img/icons/` — Ikon resmi `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, dan `apple-touch-icon.png`.
