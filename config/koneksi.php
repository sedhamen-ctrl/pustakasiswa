<?php
/**
 * koneksi.php - Koneksi PHP ke MySQL/MariaDB memakai PDO.
 * Menghasilkan variabel $pdo yang dipakai di seluruh aplikasi.
 */
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    error_log('[PustakaSiswa] Koneksi gagal: ' . $e->getMessage());
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>Koneksi Gagal</title>'
       . '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:12vh auto;padding:0 20px;color:#1e293b">'
       . '<h2 style="margin-bottom:4px">Koneksi database gagal</h2>'
       . '<p style="color:#64748b">Pastikan MySQL/MariaDB sudah berjalan, database <b>' . htmlspecialchars(DB_NAME) . '</b> '
       . 'sudah di-import dari <code>database/pustakasiswa.sql</code>, dan kredensial di <code>config/config.php</code> sudah benar.</p>'
       . '</body>';
    exit;
}
