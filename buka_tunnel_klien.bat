@echo off
title SIABDES - Domain Publik HTTPS untuk Klien (Langsung ke SIABDES)
color 0A
echo ============================================================================
echo   SIABDES - DESA NEGLASARI (KEC. JATIWARAS, KAB. TASIKMALAYA)
echo   Membuka Domain Publik HTTPS Langsung ke Halaman SIABDES
echo ============================================================================
echo.
echo [!] Pastikan MySQL di XAMPP Control Panel sudah aktif (Running).
echo [!] Link https://xxxxx.trycloudflare.com yang muncul di bawah bisa LANGSUNG
echo     dibuka oleh klien (tidak perlu mengetik /siabdes lagi).
echo [!] Jangan tutup jendela ini selama klien sedang mencoba sistem.
echo.
start "SIABDES-PHP-Server" /MIN D:\xampp\php\php.exe -d upload_max_filesize=50M -d post_max_size=110M -S 127.0.0.1:8088 -t "%~dp0" "%~dp0tools\router.php"
timeout /t 2 /nobreak >nul
"%~dp0tools\cloudflared.exe" tunnel --url http://127.0.0.1:8088
echo.
pause
