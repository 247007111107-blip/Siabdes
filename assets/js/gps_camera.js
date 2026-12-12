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
     * Deteksi GPS bersama (watchPosition singkat agar akurat) untuk Absen Manual & Absen QR Code
     */
    let activeWatchId = null;
    let activeWatchTimer = null;

    function initRadiusGPS(options) {
        const latInput = document.getElementById(options.latId || 'latitude');
        const lonInput = document.getElementById(options.lonId || 'longitude');
        const statusBox = document.getElementById(options.statusId || 'gps-status');
        const btnSubmit = options.submitId ? document.getElementById(options.submitId) : null;
        const jarakLabel = document.getElementById(options.jarakId || 'gps-jarak-text');
        const notify = typeof options.onChange === 'function' ? options.onChange : function () {};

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
                info: 'bg-slate-50 border-slate-200 text-slate-700',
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

        if (options.optional && !options.required) {
            setStatus('info', '<strong>Validasi GPS Opsional:</strong> Admin menonaktifkan kewajiban radius GPS untuk absen QR Code.');
            if (jarakLabel) jarakLabel.textContent = 'Tidak diwajibkan';
            if (btnSubmit) btnSubmit.disabled = false;
            notify(true, null);
            return;
        }

        if (!navigator.geolocation) {
            setStatus('error', '<strong>GPS Tidak Didukung:</strong> Browser Anda tidak mendukung Geolocation. Gunakan HP/browser modern.');
            if (btnSubmit) btnSubmit.disabled = true;
            notify(false, null);
            return;
        }

        setStatus('loading', 'Sedang mengunci titik GPS paling akurat... Pastikan izin lokasi (Location) aktif.');

        let bestPos = null;

        function renderPosition(pos) {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;
            const acc = Math.round(pos.coords.accuracy || 0);
            const jarak = hitungJarakMeter(lat, lon, options.kantorLat, options.kantorLon);

            latInput.value = lat.toFixed(8);
            lonInput.value = lon.toFixed(8);
            if (jarakLabel) {
                jarakLabel.textContent = formatJarak(jarak) + ' (Maksimal ' + options.maxRadius + ' meter)';
            }

            const lowAccNote = acc > 150
                ? '<div class="text-[11px] mt-1.5 text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">Catatan: Akurasi lokasi perangkat saat ini masih kasar (±' + acc + ' m, umum terjadi di laptop/PC tanpa chip GPS). Untuk hasil paling presisi, buka dari HP dengan GPS aktif atau klik Muat Ulang GPS.</div>'
                : '';

            if (options.noRadiusLimit || jarak <= options.maxRadius) {
                const statusTitle = options.noRadiusLimit
                    ? 'Lokasi Tugas Luar Kota Terdeteksi (Bebas Batas Radius Kantor)'
                    : 'Lokasi Valid — Dalam Radius Kantor Desa Neglasari';
                setStatus(
                    'ok',
                    '<div class="font-semibold">' + statusTitle + '</div>' +
                    '<div class="text-xs mt-1">Koordinat Anda: <span class="font-mono">' + lat.toFixed(6) + ', ' + lon.toFixed(6) + '</span>' +
                    ' | Jarak dari Kantor: <strong>' + formatJarak(jarak) + '</strong>' +
                    (options.noRadiusLimit ? '' : ' (Batas: ' + options.maxRadius + ' m)') + ' | Akurasi ±' + acc + ' m</div>' +
                    lowAccNote
                );
                if (btnSubmit) btnSubmit.disabled = false;
                notify(true, { lat, lon, jarak });
            } else {
                setStatus(
                    'error',
                    '<div class="font-semibold">Lokasi Di Luar Radius Kantor Desa Neglasari!</div>' +
                    '<div class="text-xs mt-1">Jarak terdeteksi: <strong>' + formatJarak(jarak) + '</strong> (maksimal ' + options.maxRadius + ' meter).</div>' +
                    '<div class="text-[11px] mt-1 opacity-90">Koordinat Anda: <span class="font-mono">' + lat.toFixed(6) + ', ' + lon.toFixed(6) + '</span> (±' + acc + ' m) &bull; Titik Kantor: <span class="font-mono">' + Number(options.kantorLat).toFixed(6) + ', ' + Number(options.kantorLon).toFixed(6) + '</span></div>' +
                    lowAccNote
                );
                if (btnSubmit) btnSubmit.disabled = true;
                notify(false, { lat, lon, jarak });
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
                const jarakNow = hitungJarakMeter(pos.coords.latitude, pos.coords.longitude, options.kantorLat, options.kantorLon);
                if (jarakNow <= options.maxRadius && (pos.coords.accuracy || 999) <= 50) {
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
                notify(false, null);
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
        // Hentikan watch setelah 8 detik agar hemat baterai
        activeWatchTimer = setTimeout(stopWatch, 8000);
    }

    /**
     * Inisialisasi GPS pada halaman absen_manual.php
     */
    window.initAbsenGPS = function (kantorLat, kantorLon, maxRadius) {
        initRadiusGPS({
            kantorLat,
            kantorLon,
            maxRadius,
            required: true,
            submitId: 'btn-submit-manual',
            outOfRangeMessage: 'Absensi manual hanya dapat diajukan dari area Kantor Desa Neglasari.'
        });
    };

    /**
     * Inisialisasi GPS pada halaman qr_absen.php
     */
    window.initQrGPS = function (kantorLat, kantorLon, maxRadius, wajibGps, onChange) {
        initRadiusGPS({
            kantorLat,
            kantorLon,
            maxRadius,
            required: Boolean(wajibGps),
            optional: !wajibGps,
            submitId: 'btn-submit-qr-manual',
            outOfRangeMessage: 'Absen QR Code hanya dapat dilakukan di area Kantor Desa Neglasari.',
            onChange: onChange
        });
    };

    /**
     * Inisialisasi GPS pada halaman dinas_luar.php (bebas radius kantor desa, tetap rekam koordinat lokasi tugas)
     */
    window.initDinasLuarGPS = function (kantorLat, kantorLon, maxRadius) {
        initRadiusGPS({
            kantorLat,
            kantorLon,
            maxRadius,
            required: true,
            noRadiusLimit: true,
            submitId: 'btn-submit-dinas'
        });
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
