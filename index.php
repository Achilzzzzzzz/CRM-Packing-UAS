<<<<<<< HEAD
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
=======
<?php
session_start();
require_once __DIR__ . "/database.php";

$keyword = trim($_GET["q"] ?? "");

if ($keyword !== "") {
    $like = "%" . $keyword . "%";
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, nama, perusahaan, telepon, email, alamat
         FROM pelanggan
         WHERE nama LIKE ? OR perusahaan LIKE ? OR telepon LIKE ? OR email LIKE ?
         ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query(
        $conn,
        "SELECT id, nama, perusahaan, telepon, email, alamat
         FROM pelanggan
         ORDER BY id DESC"
    );
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - PackCRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-0">Data Pelanggan</h2>
            <small class="text-muted">PackCRM - Master Data Pelanggan Packaging</small>
        </div>
        <a href="tambah.php" class="btn btn-primary">+ Tambah Pelanggan</a>
    </div>

    <?php if (!empty($_SESSION["flash"])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION["flash"]) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION["flash"]); ?>
    <?php endif; ?>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control"
                   placeholder="Cari nama, perusahaan, telepon, atau email..."
                   value="<?= htmlspecialchars($keyword) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Cari</button>
            <?php if ($keyword !== ""): ?>
                <a href="index.php" class="btn btn-link text-decoration-none">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;">No</th>
                        <th>Nama</th>
                        <th>Perusahaan</th>
                        <th>Telepon</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row["nama"]) ?></td>
                            <td><?= htmlspecialchars($row["perusahaan"] ?? "-") ?></td>
                            <td><?= htmlspecialchars($row["telepon"] ?? "-") ?></td>
                            <td><?= htmlspecialchars($row["email"] ?? "-") ?></td>
                            <td><?= htmlspecialchars($row["alamat"] ?? "-") ?></td>
                            <td>
                                <a href="edit.php?id=<?= (int)$row["id"] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="hapus.php?id=<?= (int)$row["id"] ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Yakin ingin menghapus data pelanggan ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data pelanggan.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
>>>>>>> 398e48db40ade7bcdab3c08211024f302519f3df
