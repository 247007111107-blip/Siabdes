// File ini untuk mengambil lokasi GPS otomatis (Geolocation API), menghitung jarak ke Kantor Desa Neglasari, dan preview foto selfie/bukti

(function () {
    'use strict';

    /**
     * Rumus Haversine menghitung jarak meter antara 2 titik GPS
     */
    function hitungJarakMeter(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const toRad = (deg) => (deg * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return Math.round(R * c);
    }

    /**
     * Inisialisasi GPS pada halaman absen_manual.php
     * Menggunakan watchPosition singkat agar mengambil bacaan GPS paling akurat (bukan sinyal kasar pertama).
     */
    let activeWatchId = null;
    let activeWatchTimer = null;

    window.initAbsenGPS = function (kantorLat, kantorLon, maxRadius) {
        const latInput = document.getElementById('latitude');
        const lonInput = document.getElementById('longitude');
        const statusBox = document.getElementById('gps-status');
        const btnSubmit = document.getElementById('btn-submit-manual');
        const jarakLabel = document.getElementById('gps-jarak-text');

        if (!latInput || !lonInput || !statusBox) return;

        if (activeWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(activeWatchId);
            activeWatchId = null;
        }
        if (activeWatchTimer !== null) {
            clearTimeout(activeWatchTimer);
            activeWatchTimer = null;
        }

        function setStatus(type, html) {
            const styles = {
                loading: 'bg-sky-50 border-sky-200 text-sky-800',
                ok: 'bg-emerald-50 border-emerald-200 text-emerald-800',
                error: 'bg-rose-50 border-rose-200 text-rose-800',
            };
            statusBox.className = 'p-4 rounded-xl border text-sm transition ' + (styles[type] || styles.loading);
            statusBox.innerHTML = html;
        }

        function formatJarak(meter) {
            if (meter >= 1000) {
                return (meter / 1000).toFixed(2) + ' km (' + meter + ' m)';
            }
            return meter + ' meter';
        }

        if (!navigator.geolocation) {
            setStatus('error', '<strong>GPS Tidak Didukung:</strong> Browser Anda tidak mendukung Geolocation. Gunakan HP/browser modern.');
            if (btnSubmit) btnSubmit.disabled = true;
            return;
        }

        setStatus('loading', 'Sedang mengunci titik GPS paling akurat... Pastikan izin lokasi (Location) aktif.');

        let bestPos = null;

        function renderPosition(pos) {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;
            const acc = Math.round(pos.coords.accuracy || 0);
            const jarak = hitungJarakMeter(lat, lon, kantorLat, kantorLon);

            latInput.value = lat.toFixed(8);
            lonInput.value = lon.toFixed(8);
            if (jarakLabel) {
                jarakLabel.textContent = formatJarak(jarak) + ' (Maksimal ' + maxRadius + ' meter)';
            }

            const lowAccNote = acc > 150
                ? '<div class="text-[11px] mt-1.5 text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">Catatan: Akurasi lokasi perangkat saat ini masih kasar (±' + acc + ' m, umum terjadi di laptop/PC tanpa chip GPS). Untuk hasil paling presisi, buka dari HP dengan GPS aktif atau klik Muat Ulang GPS.</div>'
                : '';

            if (jarak <= maxRadius) {
                setStatus(
                    'ok',
                    '<div class="font-semibold">Lokasi Valid — Dalam Radius Kantor Desa Neglasari</div>' +
                    '<div class="text-xs mt-1">Koordinat Anda: <span class="font-mono">' + lat.toFixed(6) + ', ' + lon.toFixed(6) + '</span>' +
                    ' | Jarak: <strong>' + formatJarak(jarak) + '</strong> (Batas: ' + maxRadius + ' m) | Akurasi ±' + acc + ' m</div>' +
                    lowAccNote
                );
                if (btnSubmit) btnSubmit.disabled = false;
            } else {
                setStatus(
                    'error',
                    '<div class="font-semibold">Lokasi Di Luar Radius Kantor Desa Neglasari!</div>' +
                    '<div class="text-xs mt-1">Jarak terdeteksi: <strong>' + formatJarak(jarak) + '</strong> (maksimal ' + maxRadius + ' meter).</div>' +
                    '<div class="text-[11px] mt-1 opacity-90">Koordinat Anda: <span class="font-mono">' + lat.toFixed(6) + ', ' + lon.toFixed(6) + '</span> (±' + acc + ' m) &bull; Titik Kantor: <span class="font-mono">' + Number(kantorLat).toFixed(6) + ', ' + Number(kantorLon).toFixed(6) + '</span></div>' +
                    lowAccNote
                );
                if (btnSubmit) btnSubmit.disabled = true;
            }
        }

        function stopWatch() {
            if (activeWatchId !== null && navigator.geolocation) {
                navigator.geolocation.clearWatch(activeWatchId);
                activeWatchId = null;
            }
            if (activeWatchTimer !== null) {
                clearTimeout(activeWatchTimer);
                activeWatchTimer = null;
            }
        }

        activeWatchId = navigator.geolocation.watchPosition(
            function (pos) {
                // Simpan bacaan yang lebih akurat (atau bacaan pertama)
                if (!bestPos || (pos.coords.accuracy || 99999) <= (bestPos.coords.accuracy || 99999)) {
                    bestPos = pos;
                    renderPosition(bestPos);
                }
                const jarakNow = hitungJarakMeter(pos.coords.latitude, pos.coords.longitude, kantorLat, kantorLon);
                if (jarakNow <= maxRadius && (pos.coords.accuracy || 999) <= 50) {
                    stopWatch();
                }
            },
            function (err) {
                stopWatch();
                if (bestPos) return;
                let pesan = 'Gagal mendapatkan lokasi GPS.';
                if (err.code === 1) pesan = 'Izin akses lokasi ditolak. Mohon izinkan akses GPS di browser Anda lalu klik Muat Ulang GPS.';
                if (err.code === 2) pesan = 'Sinyal lokasi tidak tersedia. Pastikan GPS/Location perangkat aktif.';
                if (err.code === 3) pesan = 'Waktu pencarian GPS habis (timeout). Silakan coba lagi.';
                setStatus('error', '<strong>Gagal Deteksi GPS:</strong> ' + pesan);
                if (btnSubmit) btnSubmit.disabled = true;
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );

        // Hentikan watch setelah 8 detik agar hemat baterai
        activeWatchTimer = setTimeout(stopWatch, 8000);
    };

    /**
     * Preview gambar instan saat pegawai memilih foto selfie / bukti
     */
    window.bindImagePreview = function (inputId, previewId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        if (!input || !preview) return;

        input.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                preview.classList.add('hidden');
                preview.src = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });
    };

    /**
     * Helper di jadwal.php untuk mengisi koordinat kantor dari lokasi Admin saat ini
     */
    window.ambilLokasiKantorSekarang = function () {
        const latField = document.getElementById('latitude_kantor');
        const lonField = document.getElementById('longitude_kantor');
        const info = document.getElementById('kantor-gps-info');
        if (!navigator.geolocation) {
            alert('Browser tidak mendukung Geolocation.');
            return;
        }
        if (info) info.textContent = 'Mengambil koordinat GPS Anda...';
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                if (latField) latField.value = pos.coords.latitude.toFixed(8);
                if (lonField) lonField.value = pos.coords.longitude.toFixed(8);
                if (info) info.textContent = 'Koordinat berhasil diperbarui dari GPS perangkat Anda. Klik Simpan Pengaturan.';
            },
            function () {
                if (info) info.textContent = 'Gagal mengambil lokasi. Pastikan izin lokasi browser aktif.';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    };
})();
