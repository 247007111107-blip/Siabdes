# Panduan Aktifkan Auto-Update Hosting dari VS Code (GitHub Actions + FTP)

File workflow sudah dipasang di `.github/workflows/deploy.yml`.  
Sekarang Anda cukup **setting 1 kali saja di cPanel & GitHub** — setelah itu setiap kali Anda **Commit → Push** dari VS Code, website SIABDES di hosting otomatis ter-update.

---

## Langkah 1: Buat Akun FTP di cPanel Hosting
1. Login ke **cPanel** hosting Anda.
2. Buka menu **FTP Accounts**.
3. Isi:
   - **Log In:** misalnya `deploy_siabdes` *(nanti username lengkapnya jadi `deploy_siabdes@domainanda.com`)*
   - **Password:** buat password yang kuat dan catat.
   - **Directory:** arahkan ke folder tempat file SIABDES berada (biasanya `public_html` atau `public_html/siabdes`).
4. Klik **Create FTP Account**.
5. Catat 3 data berikut (biasanya ada di bagian **Configure FTP Client**):
   - **FTP Server** (contoh: `ftp.domainanda.com` atau alamat IP server)
   - **FTP Username** (contoh: `deploy_siabdes@domainanda.com`)
   - **FTP Password**

---

## Langkah 2: Simpan Data FTP di GitHub Secrets (Rahasia & Aman)
1. Buka repository GitHub Anda: `https://github.com/247007111107-blip/Siabdes`
2. Klik tab **Settings** → menu kiri **Secrets and variables** → **Actions**.
3. Klik tombol hijau **New repository secret**, lalu tambahkan satu per satu:

| Name (harus persis huruf besar) | Value |
|---|---|
| `FTP_SERVER` | Alamat FTP Server dari cPanel (tanpa `ftp://`) |
| `FTP_USERNAME` | Username FTP lengkap (termasuk `@domainanda.com` jika ada) |
| `FTP_PASSWORD` | Password FTP yang tadi dibuat |
| `FTP_DIR` *(opsional)* | Isi `./` jika akun FTP sudah mengarah langsung ke folder web SIABDES. Jika akun FTP mengarah ke *home*, isi `public_html/` (atau `public_html/siabdes/`). |

---

## Langkah 3: Commit & Push dari VS Code
1. Di panel **Source Control** VS Code, **Commit & Push (Sync Changes)** perubahan terbaru Anda ke branch `main`.
2. Buka tab **Actions** di GitHub → klik workflow **Auto Deploy SIABDES ke Hosting (FTP)**.
3. Kalau muncul tanda centang **hijau (✓)**, artinya website di hosting sudah otomatis ter-update!
   *(Anda juga bisa klik **Run workflow** di tab Actions untuk menguji tanpa membuat commit baru.)*

---

## File yang Otomatis DILINDUNGI (Tidak Pernah Ditimpa / Dihapus)
- `config/koneksi.php` *(pengaturan database hosting tetap aman)*
- `assets/uploads/**` *(semua foto profil, selfie, bukti, SPT, dan surat izin pegawai tetap aman)*
- `data/**` *(cache & jadwal sholat fallback manual Admin tetap aman)*
- `database.sql`, `tools/**`, `buka_tunnel_klien.bat`, `*.md`, `.git*`, `.github/**`

> **Tips Aplikasi Android / PWA:** Kalau nanti Anda mengubah CSS, JS, atau ikon, naikkan angka versi `CACHE_NAME` di `sw.js` (misal `siabdes-pwa-v1` → `siabdes-pwa-v2`) supaya HP pegawai langsung memuat tampilan terbaru.
