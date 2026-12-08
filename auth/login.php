<?php
/**
 * Halaman Login PackCRM
 * Anggota 1: Database, konfigurasi, authentication, dan integrasi
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

if (is_logged_in()) {
    header('Location: ../dashboard/index.php');
    exit;
}

$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $emailInput = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($emailInput === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nama, email, password, role, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$emailInput]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'aktif' && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int) $user['id'],
                'nama'  => $user['nama'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            set_flash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');
            header('Location: ../dashboard/index.php');
            exit;
        } else {
            $error = 'Email atau password salah, atau akun sedang nonaktif.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — PackCRM</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
  <div class="auth-card">
    <div class="d-flex align-items-center gap-3 mb-4">
      <img src="../assets/images/logo-packcrm.svg" alt="Logo PackCRM" width="44" height="44">
      <div>
        <h1 class="h4 fw-bold mb-0" style="font-family: 'Poppins', sans-serif;">PackCRM</h1>
        <p class="text-muted small mb-0">Mini CRM Perusahaan Pengemasan</p>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> py-2 small rounded-3">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger py-2 small rounded-3">
        <i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="email" class="form-label fw-medium small">Email</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
          <input type="email" class="form-control" id="email" name="email"
                 value="<?= e($emailInput) ?>" placeholder="nama@packcrm.id" required autofocus>
        </div>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label fw-medium small">Password</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
          <input type="password" class="form-control" id="password" name="password"
                 placeholder="Masukkan password" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke PackCRM
      </button>
    </form>

    <div class="mt-4 pt-3 border-top">
      <div class="small fw-semibold text-muted mb-2">Akun Pengujian (Demo):</div>
      <div class="d-flex flex-column gap-1 small text-muted bg-light p-2 rounded-3">
        <div><strong>Admin:</strong> <code>admin@packcrm.id</code> / <code>admin123</code></div>
        <div><strong>Sales 1:</strong> <code>budi@packcrm.id</code> / <code>sales123</code></div>
        <div><strong>Sales 2:</strong> <code>siti@packcrm.id</code> / <code>sales123</code></div>
      </div>
    </div>
  </div>
</body>
</html>
