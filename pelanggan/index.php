<?php
/**
 * Daftar Pelanggan PackCRM
 * Anggota 3: CRUD pelanggan dan produk
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();

$keyword = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$allowedStatus = ['Prospect', 'Customer'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = '';
}

$sql = "SELECT p.*, u.nama AS nama_sales
        FROM pelanggan p
        INNER JOIN users u ON u.id = p.sales_id
        WHERE 1=1";
$params = [];

if (!$isAdmin) {
    $sql .= " AND p.sales_id = ?";
    $params[] = $user['id'];
}

if ($keyword !== '') {
    $sql .= " AND (p.nama_pelanggan LIKE ? OR p.nama_perusahaan LIKE ? OR p.no_whatsapp LIKE ? OR p.email LIKE ? OR p.jenis_usaha LIKE ?)";
    $like = '%' . $keyword . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

if ($statusFilter !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pelangganList = $stmt->fetchAll();

$pageTitle = 'Pelanggan';
$activeMenu = 'pelanggan';
include __DIR__ . '/../includes/header.php';
?>

<div class="crm-card">
  <div class="crm-card-header">
    <div>
      <h2 class="crm-card-title">Daftar Pelanggan</h2>
      <small class="text-muted">Kelola data prospek dan pelanggan pengemasan</small>
    </div>
    <a href="tambah.php" class="btn btn-primary rounded-3">
      <i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan
    </a>
  </div>

  <!-- Filter & Pencarian -->
  <div class="p-3 border-bottom bg-light bg-opacity-50">
    <form method="GET" action="index.php" class="row g-2 align-items-center">
      <div class="col-12 col-md-5">
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="text" class="form-control" name="q" value="<?= e($keyword) ?>"
                 placeholder="Cari nama, perusahaan, WhatsApp, jenis usaha...">
        </div>
      </div>
      <div class="col-6 col-md-3">
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <option value="Prospect" <?= $statusFilter === 'Prospect' ? 'selected' : '' ?>>Prospect</option>
          <option value="Customer" <?= $statusFilter === 'Customer' ? 'selected' : '' ?>>Customer</option>
        </select>
      </div>
      <div class="col-6 col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-outline-primary rounded-3">
          <i class="bi bi-funnel me-1"></i> Filter
        </button>
        <?php if ($keyword !== '' || $statusFilter !== ''): ?>
          <a href="index.php" class="btn btn-outline-secondary rounded-3">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama &amp; Perusahaan</th>
          <th>Kontak</th>
          <th>Jenis Usaha</th>
          <th>Status</th>
          <th>Sales PJ</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pelangganList)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">Tidak ada data pelanggan yang ditemukan.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($pelangganList as $row): ?>
            <tr>
              <td class="fw-semibold text-muted">#PLG-<?= str_pad((string) $row['id'], 3, '0', STR_PAD_LEFT) ?></td>
              <td>
                <div class="fw-semibold"><?= e($row['nama_pelanggan']) ?></div>
                <div class="text-muted small"><?= e($row['nama_perusahaan']) ?></div>
              </td>
              <td>
                <div class="small"><i class="bi bi-whatsapp text-success me-1"></i><?= e($row['no_whatsapp']) ?></div>
                <div class="small text-muted"><?= e($row['email'] ?: '-') ?></div>
              </td>
              <td><?= e($row['jenis_usaha']) ?></td>
              <td>
                <span class="badge-soft <?= e(badge_class($row['status'])) ?>"><?= e($row['status']) ?></span>
              </td>
              <td class="small"><?= e($row['nama_sales']) ?></td>
              <td class="text-end text-nowrap">
                <button type="button"
                        class="btn btn-sm btn-light border rounded-3 btn-detail-pelanggan"
                        data-bs-toggle="modal"
                        data-bs-target="#modalDetailPelanggan"
                        data-id="#PLG-<?= str_pad((string) $row['id'], 3, '0', STR_PAD_LEFT) ?>"
                        data-nama="<?= e($row['nama_pelanggan']) ?>"
                        data-perusahaan="<?= e($row['nama_perusahaan']) ?>"
                        data-wa="<?= e($row['no_whatsapp']) ?>"
                        data-email="<?= e($row['email'] ?: '-') ?>"
                        data-usaha="<?= e($row['jenis_usaha']) ?>"
                        data-alamat="<?= e($row['alamat'] ?: '-') ?>"
                        data-status="<?= e($row['status']) ?>"
                        data-sales="<?= e($row['nama_sales']) ?>"
                        title="Lihat Detail">
                  <i class="bi bi-eye"></i>
                </button>
                <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </a>
                <form method="POST" action="hapus.php" class="d-inline"
                      onsubmit="return confirm('Hapus pelanggan <?= e($row['nama_perusahaan']) ?>?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Detail Pelanggan -->
<div class="modal fade" id="modalDetailPelanggan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Detail Pelanggan <span id="detId" class="text-primary"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <dl class="row mb-0 small">
          <dt class="col-sm-4 text-muted">Nama Pelanggan</dt>
          <dd class="col-sm-8 fw-semibold" id="detNama"></dd>
          <dt class="col-sm-4 text-muted">Perusahaan</dt>
          <dd class="col-sm-8" id="detPerusahaan"></dd>
          <dt class="col-sm-4 text-muted">Nomor WhatsApp</dt>
          <dd class="col-sm-8" id="detWa"></dd>
          <dt class="col-sm-4 text-muted">Email</dt>
          <dd class="col-sm-8" id="detEmail"></dd>
          <dt class="col-sm-4 text-muted">Jenis Usaha</dt>
          <dd class="col-sm-8" id="detUsaha"></dd>
          <dt class="col-sm-4 text-muted">Status</dt>
          <dd class="col-sm-8" id="detStatus"></dd>
          <dt class="col-sm-4 text-muted">Sales PJ</dt>
          <dd class="col-sm-8" id="detSales"></dd>
          <dt class="col-sm-4 text-muted">Alamat</dt>
          <dd class="col-sm-8 mb-0" id="detAlamat"></dd>
        </dl>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.btn-detail-pelanggan').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.getElementById('detId').textContent = btn.dataset.id;
    document.getElementById('detNama').textContent = btn.dataset.nama;
    document.getElementById('detPerusahaan').textContent = btn.dataset.perusahaan;
    document.getElementById('detWa').textContent = btn.dataset.wa;
    document.getElementById('detEmail').textContent = btn.dataset.email;
    document.getElementById('detUsaha').textContent = btn.dataset.usaha;
    document.getElementById('detStatus').textContent = btn.dataset.status;
    document.getElementById('detSales').textContent = btn.dataset.sales;
    document.getElementById('detAlamat').textContent = btn.dataset.alamat;
  });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
