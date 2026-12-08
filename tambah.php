<?php
session_start();
require_once __DIR__ . "/database.php";

$error = "";
$data = [
    "nama" => "",
    "perusahaan" => "",
    "telepon" => "",
    "email" => "",
    "alamat" => ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data["nama"] = trim($_POST["nama"] ?? "");
    $data["perusahaan"] = trim($_POST["perusahaan"] ?? "");
    $data["telepon"] = trim($_POST["telepon"] ?? "");
    $data["email"] = trim($_POST["email"] ?? "");
    $data["alamat"] = trim($_POST["alamat"] ?? "");

    if ($data["nama"] === "") {
        $error = "Nama pelanggan wajib diisi.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO pelanggan (nama, perusahaan, telepon, email, alamat)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "sssss",
            $data["nama"],
            $data["perusahaan"],
            $data["telepon"],
            $data["email"],
            $data["alamat"]
        );

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION["flash"] = "Data pelanggan berhasil ditambahkan.";
            header("Location: index.php");
            exit;
        } else {
            $error = "Gagal menyimpan data: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pelanggan - PackCRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 720px;">
    <h2 class="mb-3">Tambah Pelanggan</h2>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Nama Pelanggan / Kontak <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required
                           value="<?= htmlspecialchars($data["nama"]) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Perusahaan / Usaha</label>
                    <input type="text" name="perusahaan" class="form-control"
                           value="<?= htmlspecialchars($data["perusahaan"]) ?>">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Telepon / WhatsApp</label>
                        <input type="text" name="telepon" class="form-control"
                               value="<?= htmlspecialchars($data["telepon"]) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($data["email"]) ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" rows="3" class="form-control"><?= htmlspecialchars($data["alamat"]) ?></textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="index.php" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>