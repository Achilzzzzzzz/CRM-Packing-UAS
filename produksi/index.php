<?php
/**
 * Modul Monitoring Produksi Pengemasan PackCRM
 * Anggota 5: Penawaran, pesanan, dan produksi
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();
$tahapList = ['Menunggu', 'Desain', 'Produksi', 'Quality Control', 'Selesai'];

// Update status & catatan produksi (khusus Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$isAdmin) {
        set_flash('danger', 'Hanya Admin yang dapat memperbarui progres tahapan produksi.');
        header('Location: index.php');
        exit;
    }

    $id             = (int) ($_POST['id'] ?? 0);
    $statusProduksi = $_POST['status_produksi'] ?? 'Menunggu';
    $tanggalMulai   = trim($_POST['tanggal_mulai'] ?? '');
    $tanggalSelesai = trim($_POST['tanggal_selesai'] ?? '');
    $catatan        = trim($_POST['catatan'] ?? '');

    if ($id <= 0 || !in_array($statusProduksi, $tahapList, true)) {
        set_flash('danger', 'Data produksi atau status tahap tidak valid.');
        header('Location: index.php');
        exit;
    }

    if ($statusProduksi !== 'Menunggu' && $tanggalMulai === '') {
        $tanggalMulai = date('Y-m-d');
    }
    if ($statusProduksi === 'Selesai' && $tanggalSelesai === '') {
        $tanggalSelesai = date('Y-m-d');
    } elseif ($statusProduksi !== 'Selesai') {
        $tanggalSelesai = '';
    }

    $stmt = $pdo->prepare(
        "UPDATE produksi
         SET status_produksi = ?, tanggal_mulai = ?, tanggal_selesai = ?, catatan = ?
         WHERE id = ?"
    );
    $stmt->execute([
        $statusProduksi,
        $tanggalMulai !== '' ? $tanggalMulai : null,
        $tanggalSelesai !== '' ? $tanggalSelesai : null,
        $catatan,
        $id,
    ]);

    // Sinkronkan status pesanan jika produksi selesai atau sedang berjalan
    $stOrd = $pdo->prepare('SELECT pesanan_id FROM produksi WHERE id = ?');
    $stOrd->execute([$id]);
    $pesananId = (int) $stOrd->fetchColumn();
    if ($pesananId > 0) {
        if ($statusProduksi === 'Selesai') {
            $pdo->prepare("UPDATE pesanan SET status = 'Selesai' WHERE id = ? AND status IN ('Menunggu', 'Diproses')")->execute([$pesananId]);
        } elseif (in_array($statusProduksi, ['Desain', 'Produksi', 'Quality Control'], true)) {
            $pdo->prepare("UPDATE pesanan SET status = 'Diproses' WHERE id = ? AND status = 'Menunggu'")->execute([$pesananId]);
        }
    }

    set_flash('success', 'Progres produksi berhasil diperbarui.');
    header('Location: index.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, $tahapList, true)) {
    $statusFilter = '';
}

$sql = "SELECT pr.*, ps.nomor_pesanan, ps.status AS status_pesanan, ps.sales_id,
               pl.nama_pelanggan, pl.nama_perusahaan,
               GROUP_CONCAT(CONCAT(pd.nama_produk, ' (', dp.jumlah, ' pcs)') SEPARATOR ', ') AS daftar_produk,
               COALESCE(SUM(dp.jumlah), 0) AS jumlah_produksi
        FROM produksi pr
        INNER JOIN pesanan ps ON ps.id = pr.pesanan_id
        INNER JOIN pelanggan pl ON pl.id = ps.pelanggan_id
        INNER JOIN detail_penawaran dp ON dp.penawaran_id = ps.penawaran_id
        INNER JOIN produk pd ON pd.id = dp.produk_id
        WHERE 1=1";
$params = [];

if (!$isAdmin) {
    $sql .= " AND ps.sales_id = ?";
    $params[] = $user['id'];
}
if ($statusFilter !== '') {
    $sql .= " AND pr.status_produksi = ?";
    $params[] = $statusFilter;
}

$sql .= " GROUP BY pr.id ORDER BY pr.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produksiList = $stmt->fetchAll();

// Ringkasan cepat per tahap
$countPerStage = array_fill_keys($tahapList, 0);
foreach ($produksiList as $row) {
    if (isset($countPerStage[$row['status_produksi']])) {
        $countPerStage[$row['status_produksi']]++;
    }
}

$pageTitle = 'Monitoring Produksi';
$activeMenu = 'produksi';
include __DIR__ . '/../includes/header.php';
?>

<!-- Ringkasan Tahap Produksi -->
<div class="row g-3 mb-4">
  <?php foreach ($tahapList as $tahap): ?>
    <div class="col-6 col-md">
      <div class="stat-card py-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="badge-soft <?= e(badge_class($tahap)) ?>"><?= e($tahap) ?></span>
          <span class="fw-bold fs-5"><?= e($countPerStage[$tahap]) ?></span>
        </div>
        <div class="progress mt-2" style="height: 6px;">
          <div class="progress-bar <?= $tahap === 'Selesai' ? 'bg-success' : 'bg-primary' ?>"
               style="width: <?= e(produksi_progress($tahap)) ?>%"></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="crm-card">
  <div class="crm-card-header">
    <div>
      <h2 class="crm-card-title">Monitoring Produksi Pengemasan</h2>
      <small class="text-muted">Pantau tahapan desain, cetak/produksi, quality control, hingga selesai</small>
    </div>
    <form method="GET" action="index.php" class="d-flex gap-2">
      <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Tahap</option>
        <?php foreach ($tahapList as $th): ?>
          <option value="<?= e($th) ?>" <?= $statusFilter === $th ? 'selected' : '' ?>><?= e($th) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>ID &amp; Pesanan</th>
          <th>Pelanggan</th>
          <th>Produk &amp; Jumlah</th>
          <th>Jadwal</th>
          <th>Progress Produksi</th>
          <th>Catatan</th>
          <?php if ($isAdmin): ?>
            <th class="text-end">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($produksiList)): ?>
          <tr><td colspan="<?= $isAdmin ? 7 : 6 ?>" class="text-center text-muted py-4">Belum ada antrean produksi.</td></tr>
        <?php else: ?>
          <?php foreach ($produksiList as $pr): ?>
            <?php $pct = produksi_progress($pr['status_produksi']); ?>
            <tr>
              <td>
                <div class="fw-semibold text-muted">#PRD-<?= str_pad((string) $pr['id'], 3, '0', STR_PAD_LEFT) ?></div>
                <div class="fw-semibold text-primary small"><?= e($pr['nomor_pesanan']) ?></div>
                <span class="badge-soft <?= e(badge_class($pr['status_pesanan'])) ?>" style="font-size: 0.7rem;">
                  Pesanan: <?= e($pr['status_pesanan']) ?>
                </span>
              </td>
              <td>
                <div class="fw-semibold"><?= e($pr['nama_perusahaan']) ?></div>
                <small class="text-muted"><?= e($pr['nama_pelanggan']) ?></small>
              </td>
              <td>
                <div class="small fw-medium"><?= e($pr['daftar_produk']) ?></div>
                <small class="text-muted">Total: <?= e(number_format((int) $pr['jumlah_produksi'], 0, ',', '.')) ?> pcs</small>
              </td>
              <td class="small text-nowrap">
                <div>Mulai: <?= e(format_tanggal($pr['tanggal_mulai'])) ?></div>
                <div class="text-danger">Deadline: <?= e(format_tanggal($pr['deadline'])) ?></div>
                <div>Selesai: <?= e(format_tanggal($pr['tanggal_selesai'])) ?></div>
              </td>
              <td style="min-width: 190px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="badge-soft <?= e(badge_class($pr['status_produksi'])) ?>"><?= e($pr['status_produksi']) ?></span>
                  <span class="small fw-bold"><?= e($pct) ?>%</span>
                </div>
                <div class="progress" style="height: 8px; border-radius: 999px;">
                  <div class="progress-bar <?= $pct === 100 ? 'bg-success' : 'bg-primary' ?>"
                       role="progressbar"
                       style="width: <?= e($pct) ?>%;"
                       aria-valuenow="<?= e($pct) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
              </td>
              <td class="small" style="max-width: 220px;"><?= e($pr['catatan'] ?: '-') ?></td>
              <?php if ($isAdmin): ?>
                <td class="text-end text-nowrap">
                  <button type="button"
                          class="btn btn-sm btn-outline-primary rounded-3 btn-edit-produksi"
                          data-bs-toggle="modal" data-bs-target="#modalEditProduksi"
                          data-id="<?= (int) $pr['id'] ?>"
                          data-pesanan="<?= e($pr['nomor_pesanan']) ?>"
                          data-status="<?= e($pr['status_produksi']) ?>"
                          data-mulai="<?= e($pr['tanggal_mulai'] ?? '') ?>"
                          data-selesai="<?= e($pr['tanggal_selesai'] ?? '') ?>"
                          data-catatan="<?= e($pr['catatan'] ?? '') ?>">
                    <i class="bi bi-sliders"></i> Update
                  </button>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($isAdmin): ?>
<!-- Modal Update Produksi -->
<div class="modal fade" id="modalEditProduksi" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="id" id="editProdId">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Update Produksi <span id="editProdPesanan" class="text-primary"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-medium">Tahap Produksi</label>
          <select name="status_produksi" id="editProdStatus" class="form-select">
            <?php foreach ($tahapList as $th): ?>
              <option value="<?= e($th) ?>"><?= e($th) ?> (<?= e(produksi_progress($th)) ?>%)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label fw-medium">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" id="editProdMulai" class="form-control">
          </div>
          <div class="col-6">
            <label class="form-label fw-medium">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" id="editProdSelesai" class="form-control">
          </div>
        </div>
        <div>
          <label class="form-label fw-medium">Catatan Produksi</label>
          <textarea name="catatan" id="editProdCatatan" rows="3" class="form-control"></textarea>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-3">Simpan Progres</button>
      </div>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('.btn-edit-produksi').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.getElementById('editProdId').value = btn.dataset.id;
    document.getElementById('editProdPesanan').textContent = btn.dataset.pesanan;
    document.getElementById('editProdStatus').value = btn.dataset.status;
    document.getElementById('editProdMulai').value = btn.dataset.mulai;
    document.getElementById('editProdSelesai').value = btn.dataset.selesai;
    document.getElementById('editProdCatatan').value = btn.dataset.catatan;
  });
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
