<?php
require_once __DIR__ . '/config/bootstrap.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('ID berkas tidak valid.');
}

$b = berkas_by_id($id);
// Otorisasi per objek: admin boleh melihat semua, siswa hanya berkas miliknya sendiri
if (!can_access_berkas($b, is_admin(), isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$file = __DIR__ . '/uploads/' . basename($b['nama_file']);
if (!is_file($file)) {
    http_response_code(404);
    exit('File berkas tidak ditemukan di server.');
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="berkas-' . $id . '.' . $ext . '"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-cache, must-revalidate');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
readfile($file);
