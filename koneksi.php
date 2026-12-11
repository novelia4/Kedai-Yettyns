<?php
// XAMPP: ubah empat nilai ini saat dipindah ke InfinityFree.
$host = '127.0.0.1';
$port = '3306';
$dbname = 'db_pertemuan14';
$username = 'root';
$password = '';
date_default_timezone_set('Asia/Jakarta');
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('Kedai Yettynys DB: '.$e->getMessage());
    http_response_code(500);
    $code = htmlspecialchars((string)($e->errorInfo[1] ?? $e->getCode()), ENT_QUOTES, 'UTF-8');
    exit('<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/style.css"><main class="container"><section class="panel"><h1>Koneksi database gagal</h1><p>Kode: '.$code.'</p><p>Periksa hostname, username, password, nama database dan apakah database telah diimpor. Untuk InfinityFree gunakan konfigurasi hosting, bukan root/localhost.</p><a class="btn" href="../index.php">Kembali ke proyek utama</a></section></main></html>');
}
