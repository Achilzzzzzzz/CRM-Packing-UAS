<?php
/**
 * Header Layout Utama PackCRM
 * Anggota 2: UI/UX, CSS, JavaScript, sidebar, dan dashboard
 */

$pageTitle = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? '';
$useChartJs = $useChartJs ?? false;
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — PackCRM</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <?php if ($useChartJs): ?>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <?php endif; ?>
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="app-wrapper">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <div class="app-main">
    <header class="app-topbar">
      <div class="topbar-left">
        <button type="button" class="btn-sidebar-toggle" id="sidebarToggleBtn" title="Ciutkan / Buka Sidebar">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div>
          <h1 class="page-heading"><?= e($pageTitle) ?></h1>
        </div>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="user-pill">
          <div class="user-avatar">
            <?= e(strtoupper(substr($user['nama'] ?? 'U', 0, 1))) ?>
          </div>
          <div class="d-none d-sm-block lh-sm">
            <div class="fw-semibold" style="font-size: 0.85rem;"><?= e($user['nama'] ?? '') ?></div>
            <div class="text-muted" style="font-size: 0.72rem; text-transform: uppercase;">
              <?= e($user['role'] ?? '') ?>
            </div>
          </div>
        </div>
      </div>
    </header>
    <main class="app-content">
      <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
      <?php endif; ?>
