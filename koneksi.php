<?php
$host     = 'localhost';
$dbname   = 'db_dishub'; // Ganti dengan nama database Anda di phpMyAdmin
$username = 'root';      // Default username Laragon
$password = '';          // Default password Laragon (kosong)

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    error_log('Koneksi database gagal: ' . $e->getMessage());
    die('Koneksi ke database gagal. Silakan periksa konfigurasi database Anda.');
}
?>