<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Larang browser menyimpan halaman ke cache maupun Back-Forward Cache (bfcache)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

// Jika belum login atau sudah logout, paksa kembali ke login.php
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header('Location: login.php');
    exit;
}