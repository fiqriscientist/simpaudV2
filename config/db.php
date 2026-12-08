<?php
// Konfigurasi Database SIMPAUD Ceria (XAMPP & cPanel Hosting Ready)
date_default_timezone_set('Asia/Jakarta');

$DB_HOST = 'localhost';
$DB_NAME = 'simpaud_db';
$DB_USER = 'root';
$DB_PASS = ''; // Default XAMPP kosong; ubah saat upload ke hosting cPanel

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #fca5a5;background:#fef2f2;border-radius:12px;color:#991b1b;">
        <h3 style="margin-top:0;">Koneksi Database Gagal</h3>
        <p>Pastikan MySQL di XAMPP sudah aktif dan file <code>database.sql</code> sudah di-import ke database <strong>' . htmlspecialchars($DB_NAME) . '</strong>.</p>
        <p style="font-size:13px;color:#7f1d1d;">Detail: ' . htmlspecialchars($e->getMessage()) . '</p>
    </div>');
}
