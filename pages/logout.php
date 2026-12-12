<?php
// File ini untuk memproses logout pengguna dan menghapus session SIABDES

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/function.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

session_start();
setFlash('success', 'Anda telah berhasil keluar dari SIABDES.');
redirect('pages/login.php');
