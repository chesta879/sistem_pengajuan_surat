<?php
declare(strict_types=1);

// Sesuaikan kredensial ini dengan pengaturan MySQL lokal di XAMPP.
$dbHost = '127.0.0.1';
$dbName = 'db_surat_sekolah';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database db_surat_sekolah sudah diimpor.');
}
