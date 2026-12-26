<?php
// File ini untuk template footer, navigasi bawah khusus HP/Tablet, dan script toggle sidebar SIABDES
$footerActive = $activeMenu ?? '';
$mobNavCls = static function (string $key) use ($footerActive): string {
    return $footerActive === $key
        ? 'flex flex-col items-center justify-center gap-0.5 py-2 text-emerald-700 font-bold'
        : 'flex flex-col items-center justify-center gap-0.5 py-2 text-slate-500 hover:text-emerald-700 font-medium';
};
?>
        </main>

        <footer class="no-print py-4 px-4 sm:px-6 pb-20 lg:pb-4 border-t border-slate-200 bg-white text-center text-xs sm:text-sm text-slate-500">
            &copy; <?= date('Y') ?> <strong><?= e(APP_FULL_NAME) ?></strong> &mdash; <?= e(INSTANSI_NAME) ?>. Sistem Absensi Hybrid (Fingerprint, QR Code &amp; Manual Terverifikasi).
        </footer>
    </div>
</div>

<!-- Navigasi Cepat Bawah Khusus HP & Tablet (Otomatis Tersembunyi di Laptop/Desktop) -->
<nav class="no-print mobile-bottom-nav lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-4px_16px_rgba(15,23,42,0.06)]">
    <div class="grid grid-cols-5 text-[11px]">
        <a href="<?= e(url('pages/dashboard.php')) ?>" class="<?= $mobNavCls('dashboard') ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span>Beranda</span>
        </a>
        <a href="<?= e(url('pages/qr_absen.php')) ?>" class="<?= $mobNavCls('qr_absen') ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 3h3m3 0h-3m0 0v3m0-3v-3" />
            </svg>
            <span>Absen QR</span>
        </a>
        <a href="<?= e(url('pages/absen_manual.php')) ?>" class="<?= $mobNavCls('absen_manual') ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Manual</span>
        </a>
        <a href="<?= e(url('jadwal_sholat.php')) ?>" class="<?= $mobNavCls('jadwal_sholat') ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
            </svg>
            <span>Sholat</span>
        </a>
        <button type="button" onclick="toggleSidebar()" class="flex flex-col items-center justify-center gap-0.5 py-2 text-slate-600 hover:text-emerald-700 font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <span>Menu</span>
        </button>
    </div>
</nav>

<script>
function toggleSidebar(forceClose) {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (!sidebar || !backdrop) return;

    const isCurrentlyOpen = !sidebar.classList.contains('-translate-x-full');
    const shouldClose = forceClose === true || isCurrentlyOpen;

    if (shouldClose) {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    } else {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        toggleSidebar(true);
    }
});

function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    if (btn) {
        const eyeOpen = btn.querySelector('.js-eye-open');
        const eyeClosed = btn.querySelector('.js-eye-closed');
        if (eyeOpen) eyeOpen.classList.toggle('hidden', isHidden);
        if (eyeClosed) eyeClosed.classList.toggle('hidden', !isHidden);
    }
}
</script>
<script src="<?= e(url('assets/js/pwa.js?v=1')) ?>"
        data-sw-url="<?= e(url('sw.js')) ?>"
        data-sw-scope="<?= e(url('')) ?>"
        defer></script>
</body>
</html>
