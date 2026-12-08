<?php
session_start();
require_once __DIR__ . "database.php";

$id = (int)($_GET["id"] ?? 0);

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "DELETE FROM pelanggan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    try {
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION["flash"] = "Data pelanggan berhasil dihapus.";
        } else {
            $_SESSION["flash"] = "Gagal menghapus data pelanggan.";
        }
    } catch (mysqli_sql_exception $e) {
        $_SESSION["flash"] = "Pelanggan tidak bisa dihapus karena masih memiliki data terkait (lead, penawaran, atau pesanan).";
    }
}

header("Location: index.php");
exit;