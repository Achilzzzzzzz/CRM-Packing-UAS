<?php
/**
 * Edit Pelanggan PackCRM
 * Anggota 3: CRUD pelanggan dan produk
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    set_flash('danger', 'ID pelanggan tidak valid.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    set_flash('danger', 'Data pelanggan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

// Validasi hak akses Sales
if (!$isAdmin && (int) $pelanggan['sales_id'] !== (int) $user['id']) {
    set_flash('danger', 'Anda tidak memiliki izin mengubah data pelanggan ini.');
    header('Location: index.php');
    exit;
}

$salesUsers = $pdo->query("SELECT id, nama FROM users WHERE status = 'aktif' ORDER BY nama ASC")->fetchAll();

$errors = [];
$form = $pelanggan;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['nama_pelanggan']  = trim($_POST['nama_pelanggan'] ?? '');
    $form['nama_perusahaan'] = trim($_POST['nama_perusahaan'] ?? '');
    $form['no_whatsapp']     = trim($_POST['no_whatsapp'] ?? '');
    $form['email']           = trim($_POST['email'] ?? '');
    $form['alamat']          = trim($_POST['alamat'] ?? '');
    $form['jenis_usaha']     = trim($_POST['jenis_usaha'] ?? '');
    $form['status']          = $_POST['status'] ?? 'Prospect';
    $form['sales_id']        = $isAdmin ? (int) ($_POST['sales_id'] ?? $pelanggan['sales_id']) : (int) $pelanggan['sales_id'];

    if ($form['nama_pelanggan'] === '') {
        $errors[] = 'Nama pelanggan wajib diisi.';
    }
    if ($form['nama_perusahaan'] === '') {
        $errors[] = 'Nama perusahaan wajib diisi.';
    }
    if ($form['no_whatsapp'] === '') {
        $errors[] = 'Nomor WhatsApp wajib diisi.';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($form['jenis_usaha'] === '') {
        $errors[] = 'Jenis usaha wajib diisi.';
    }
    if (!in_array($form['status'], ['Prospect', 'Customer'], true)) {
        $errors[] = 'Status pelanggan tidak valid.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE pelanggan
             SET nama_pelanggan = ?, nama_perusahaan = ?, no_whatsapp = ?, email = ?,
                 alamat = ?, jenis_usaha = ?, status = ?, sales_id = ?
             WHERE id = ?"
        );
        $stmt->execute([
            $form['nama_pelanggan'],
            $form['nama_perusahaan'],
            $form['no_whatsapp'],
            $form['email'] !== '' ? $form['email'] : null,
            $form['alamat'] !== '' ? $form['alamat'] : null,
            $form['jenis_usaha'],
            $form['status'],
            $form['sales_id'],
            $id,
        ]);

        set_flash('success', 'Data pelanggan berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Edit Pelanggan';
$activeMenu = 'pelanggan';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-12 col-lg-8">
    <div class="crm-card">
      <div class="crm-card-header">
        <h2 class="crm-card-title">Edit Pelanggan #PLG-<?= str_pad((string) $id, 3, '0', STR_PAD_LEFT) ?></h2>
        <a href="index.php" class="btn btn-sm btn-outline-secondary rounded-3">
          <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
      </div>
      <div class="p-4">
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger rounded-3">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="POST" action="edit.php?id=<?= (int) $id ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-medium">Nama Pelanggan <span class="text-danger">*</span></label>
              <input type="text" name="nama_pelanggan" class="form-control" value="<?= e($form['nama_pelanggan']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Nama Perusahaan <span class="text-danger">*</span></label>
              <input type="text" name="nama_perusahaan" class="form-control" value="<?= e($form['nama_perusahaan']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Nomor WhatsApp <span class="text-danger">*</span></label>
              <input type="text" name="no_whatsapp" class="form-control" value="<?= e($form['no_whatsapp']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Email</label>
              <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Jenis Usaha <span class="text-danger">*</span></label>
              <input type="text" name="jenis_usaha" class="form-control" value="<?= e($form['jenis_usaha']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Status Pelanggan <span class="text-danger">*</span></label>
              <select name="status" class="form-select">
                <option value="Prospect" <?= $form['status'] === 'Prospect' ? 'selected' : '' ?>>Prospect</option>
                <option value="Customer" <?= $form['status'] === 'Customer' ? 'selected' : '' ?>>Customer</option>
              </select>
            </div>
            <?php if ($isAdmin): ?>
            <div class="col-md-12">
              <label class="form-label fw-medium">Sales Penanggung Jawab <span class="text-danger">*</span></label>
              <select name="sales_id" class="form-select">
                <?php foreach ($salesUsers as $su): ?>
                  <option value="<?= (int) $su['id'] ?>" <?= (int) $form['sales_id'] === (int) $su['id'] ? 'selected' : '' ?>>
                    <?= e($su['nama']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php endif; ?>
            <div class="col-12">
              <label class="form-label fw-medium">Alamat</label>
              <textarea name="alamat" rows="3" class="form-control"><?= e($form['alamat']) ?></textarea>
            </div>
          </div>

          <div class="mt-4 d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-light border rounded-3">Batal</a>
            <button type="submit" class="btn btn-primary rounded-3 px-4">
              <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
