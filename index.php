<?php
// File ini untuk titik masuk utama aplikasi SIABDES (mengarahkan ke dashboard atau login)

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/function.php';

if (!empty($_SESSION['user'])) {
    redirect('pages/dashboard.php');
}

redirect('pages/login.php');
