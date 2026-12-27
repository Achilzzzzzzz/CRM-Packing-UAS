<?php
/**
 * Sidebar Navigasi PackCRM
 * Anggota 2: UI/UX, CSS, JavaScript, sidebar, dan dashboard
 */

$menuItems = [
    ['key' => 'dashboard',  'label' => 'Dashboard',  'icon' => 'bi-grid-1x2-fill',    'href' => '../dashboard/index.php'],
    ['key' => 'pelanggan',  'label' => 'Pelanggan',  'icon' => 'bi-people-fill',      'href' => '../pelanggan/index.php'],
    ['key' => 'produk',     'label' => 'Produk',     'icon' => 'bi-box-seam-fill',    'href' => '../produk/index.php'],
    ['key' => 'lead',       'label' => 'Lead',       'icon' => 'bi-funnel-fill',      'href' => '../lead/index.php'],
    ['key' => 'komunikasi', 'label' => 'Follow Up',  'icon' => 'bi-clipboard2-check-fill', 'href' => '../komunikasi/index.php'],
    ['key' => 'penawaran',  'label' => 'Penawaran',  'icon' => 'bi-file-earmark-text-fill', 'href' => '../penawaran/index.php'],
    ['key' => 'pesanan',    'label' => 'Pesanan',    'icon' => 'bi-cart-check-fill',  'href' => '../pesanan/index.php'],
    ['key' => 'produksi',   'label' => 'Produksi',   'icon' => 'bi-gear-wide-connected', 'href' => '../produksi/index.php'],
];
?>
<aside class="app-sidebar" id="appSidebar">
  <a href="../dashboard/index.php" class="sidebar-brand">
    <img src="../assets/images/logo-packcrm.svg" alt="Logo PackCRM">
    <div class="sidebar-brand-text">
      <span class="brand-title">PackCRM</span>
      <span class="brand-sub">Packaging Solutions</span>
    </div>
  </a>

  <nav class="sidebar-nav">
    <div class="sidebar-section-label">Menu Utama</div>
    <?php foreach ($menuItems as $item): ?>
      <a href="<?= e($item['href']) ?>"
         class="sidebar-link <?= ($activeMenu === $item['key']) ? 'active' : '' ?>"
         title="<?= e($item['label']) ?>">
        <i class="bi <?= e($item['icon']) ?>"></i>
        <span><?= e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="../auth/logout.php" class="sidebar-link logout-link" title="Logout"
       onclick="return confirm('Apakah Anda yakin ingin keluar dari PackCRM?');">
      <i class="bi bi-box-arrow-right"></i>
      <span>Logout</span>
    </a>
  </div>
</aside>
