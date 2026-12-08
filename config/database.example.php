<?php
/**
 * Contoh konfigurasi database lokal / produksi.
 * Salin file ini menjadi `database.local.php` lalu sesuaikan kredensial Anda.
 * File `database.local.php` diabaikan oleh Git (.gitignore) agar kredensial aman.
 */

return [
    'host'    => '127.0.0.1',
    'port'    => '3306',
    'dbname'  => 'crm_packaging',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];
