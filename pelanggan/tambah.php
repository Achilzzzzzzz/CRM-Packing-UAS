<?php
/**
 * Tambah Pelanggan PackCRM
 * Anggota 3: CRUD pelanggan dan produk
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();

// Daftar sales untuk dropdown Admin
$salesUsers = $pdo->query("SELECT id, nama FROM users WHERE status = 'aktif' ORDER BY nama ASC")->fetchAll();

$errors = [];
$form = [
    'nama_pelanggan'  => '',
    'nama_perusahaan' => '',
    'no_whatsapp'     => '',
    'email'           => '',
    'alamat'          => '',
    'jenis_usaha'     => '',
    'status'          => 'Prospect',
    'sales_id'        => (int) $user['id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['nama_pelanggan']  = trim($_POST['nama_pelanggan'] ?? '');
    $form['nama_perusahaan'] = trim($_POST['nama_perusahaan'] ?? '');
    $form['no_whatsapp']     = trim($_POST['no_whatsapp'] ?? '');
    $form['email']           = trim($_POST['email'] ?? '');
    $form['alamat']          = trim($_POST['alamat'] ?? '');
    $form['jenis_usaha']     = trim($_POST['jenis_usaha'] ?? '');
    $form['status']          = $_POST['status'] ?? 'Prospect';
    $form['sales_id']        = $isAdmin ? (int) ($_POST['sales_id'] ?? $user['id']) : (int) $user['id'];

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
            "INSERT INTO pelanggan (nama_pelanggan, nama_perusahaan, no_whatsapp, email, alamat, jenis_usaha, status, sales_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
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
        ]);

        set_flash('success', 'Data pelanggan berhasil ditambahkan.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Tambah Pelanggan';
$activeMenu = 'pelanggan';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-12 col-lg-8">
    <div class="crm-card">
      <div class="crm-card-header">
        <h2 class="crm-card-title">Form Tambah Pelanggan</h2>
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

        <form method="POST" action="tambah.php">
          <?= csrf_field() ?>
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
              <input type="text" name="no_whatsapp" class="form-control" placeholder="0812xxxxxxxx" value="<?= e($form['no_whatsapp']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Email</label>
              <input type="email" name="email" class="form-control" placeholder="email@perusahaan.id" value="<?= e($form['email']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Jenis Usaha <span class="text-danger">*</span></label>
              <input type="text" name="jenis_usaha" class="form-control" placeholder="Misal: Minuman & Kopi, Snack, Herbal" value="<?= e($form['jenis_usaha']) ?>" required>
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
              <i class="bi bi-check-lg me-1"></i> Simpan Pelanggan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
