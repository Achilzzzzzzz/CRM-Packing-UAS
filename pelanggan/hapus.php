<?php
/**
 * Hapus Pelanggan PackCRM (wajib POST + CSRF)
 * Anggota 3: CRUD pelanggan dan produk
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('warning', 'Metode penghapusan tidak diizinkan. Gunakan tombol Hapus.');
    header('Location: index.php');
    exit;
}

verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID pelanggan tidak valid.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, sales_id FROM pelanggan WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    set_flash('danger', 'Data pelanggan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if (!is_admin() && (int) $pelanggan['sales_id'] !== (int) current_user()['id']) {
    set_flash('danger', 'Anda tidak memiliki hak akses untuk menghapus pelanggan ini.');
    header('Location: index.php');
    exit;
}

try {
    $del = $pdo->prepare('DELETE FROM pelanggan WHERE id = ?');
    $del->execute([$id]);
    set_flash('success', 'Data pelanggan berhasil dihapus.');
} catch (PDOException $e) {
    set_flash('danger', 'Pelanggan tidak dapat dihapus karena sudah memiliki riwayat penawaran atau pesanan.');
}

header('Location: index.php');
exit;
