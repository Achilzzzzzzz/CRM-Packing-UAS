<?php
/**
 * Entry Point Utama PackCRM
 * Mengarahkan ke dashboard jika sudah login, atau ke halaman login.
 */

require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    header('Location: dashboard/index.php');
} else {
    header('Location: auth/login.php');
}
exit;
