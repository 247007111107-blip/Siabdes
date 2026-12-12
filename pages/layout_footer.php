<?php
// File ini untuk template footer dan script toggle sidebar mobile SIABDES
?>
        </main>

        <footer class="no-print py-4 px-6 border-t border-slate-200 bg-white text-center text-xs text-slate-500">
            &copy; <?= date('Y') ?> <strong><?= e(APP_FULL_NAME) ?></strong> &mdash; <?= e(INSTANSI_NAME) ?>. Sistem Absensi Hybrid (Fingerprint + Manual Terverifikasi).
        </footer>
    </div>
</div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (!sidebar || !backdrop) return;
    sidebar.classList.toggle('-translate-x-full');
    backdrop.classList.toggle('hidden');
}
</script>
</body>
</html>
