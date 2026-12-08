<?php
/**
 * Koneksi Database PDO untuk PackCRM
 * Anggota 1: Database, konfigurasi, authentication, dan integrasi
 *
 * Kredensial produksi tidak disimpan di repository GitHub.
 * Untuk konfigurasi khusus, salin config/database.example.php ke config/database.local.php.
 */

$localConfigFile = __DIR__ . '/database.local.php';
$dbConfig = [
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => getenv('DB_PORT') ?: '3306',
    'dbname'  => getenv('DB_NAME') ?: 'crm_packaging',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
];

if (file_exists($localConfigFile)) {
    $customConfig = require $localConfigFile;
    if (is_array($customConfig)) {
        $dbConfig = array_merge($dbConfig, $customConfig);
    }
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $dbConfig['host'],
    $dbConfig['port'],
    $dbConfig['dbname'],
    $dbConfig['charset']
);

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], $pdoOptions);
} catch (PDOException $e) {
    http_response_code(500);
    die('Koneksi ke database <strong>crm_packaging</strong> gagal. Pastikan MySQL aktif dan file <code>database/crm_packaging.sql</code> sudah diimpor ke phpMyAdmin.');
}
