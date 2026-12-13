<?php
require_once __DIR__ . '/env.php';

$dbHost = env('DB_HOST', 'localhost');
$dbPort = (int)env('DB_PORT', 3306);
$dbName = env('DB_NAME', 'db_ppdb_smk');
$dbUser = env('DB_USER', 'root');
$dbPass = env('DB_PASS', '');

try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif, file .env sesuai, dan database db_ppdb_smk sudah diimpor.');
}
