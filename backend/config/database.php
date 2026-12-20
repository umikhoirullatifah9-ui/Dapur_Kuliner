<?php
/**
 * Konfigurasi Database & Aplikasi
 * Sistem Pre-Order Makanan Multi-Tenant
 */

date_default_timezone_set('Asia/Jakarta');

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__, 2));
}

if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '');
    $scriptName = '/' . ltrim($scriptName, '/');
    $frontendPosition = stripos($scriptName, '/frontend/');

    if ($frontendPosition !== false) {
        $baseUrl = substr($scriptName, 0, $frontendPosition);
    } else {
        $baseUrl = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    }

    define('BASE_URL', $baseUrl !== '' ? $baseUrl : '');
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Dapur Kuliner');
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'preorder_makanan');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('Database Connection Error: ' . $e->getMessage());
    http_response_code(500);
    die('Gagal terhubung ke database MySQL. Pastikan MySQL di XAMPP aktif dan database <code>preorder_makanan</code> sudah diimpor.');
}
