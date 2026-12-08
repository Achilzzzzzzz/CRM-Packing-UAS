<?php
/**
 * Modul Pesanan PackCRM
 * Anggota 5: Penawaran, pesanan, dan produksi
 * Pesanan dibuat dari penawaran yang telah Disetujui.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();
$statusList = ['Menunggu', 'Diproses', 'Selesai', 'Dikirim', 'Dibatalkan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_from_penawaran') {
        $penawaranId      = (int) ($_POST['penawaran_id'] ?? 0);
        $tanggalPemesanan = trim($_POST['tanggal_pemesanan'] ?? date('Y-m-d'));
        $deadline         = trim($_POST['deadline'] ?? date('Y-m-d', strtotime('+14 days')));
        $catatan          = trim($_POST['catatan'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM penawaran WHERE id = ? LIMIT 1');
        $stmt->execute([$penawaranId]);
        $quo = $stmt->fetch();

        if (!$quo || (!$isAdmin && (int) $quo['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Penawaran tidak ditemukan atau bukan tanggung jawab Anda.');
            header('Location: index.php');
            exit;
        }

        if ($quo['status'] !== 'Disetujui') {
            set_flash('danger', 'Hanya penawaran berstatus Disetujui yang dapat dibuat menjadi pesanan.');
            header('Location: index.php');
            exit;
        }

        $chkDup = $pdo->prepare('SELECT nomor_pesanan FROM pesanan WHERE penawaran_id = ? LIMIT 1');
        $chkDup->execute([$penawaranId]);
        if ($dup = $chkDup->fetch()) {
            set_flash('warning', 'Penawaran ini sudah memiliki pesanan (' . $dup['nomor_pesanan'] . ').');
            header('Location: index.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stSum = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) FROM detail_penawaran WHERE penawaran_id = ?');
            $stSum->execute([$penawaranId]);
            $verifiedTotal = (float) $stSum->fetchColumn();

            $nomorPesanan = generate_nomor_dokumen($pdo, 'pesanan', 'nomor_pesanan', 'ORD');

            $ins = $pdo->prepare(
                "INSERT INTO pesanan (nomor_pesanan, penawaran_id, pelanggan_id, sales_id, tanggal_pemesanan, total_harga, deadline, catatan, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu')"
            );
            $ins->execute([
                $nomorPesanan,
                $penawaranId,
                (int) $quo['pelanggan_id'],
                (int) $quo['sales_id'],
                $tanggalPemesanan,
                $verifiedTotal,
                $deadline,
                $catatan,
            ]);
            $pesananId = (int) $pdo->lastInsertId();

            $insProd = $pdo->prepare(
                "INSERT INTO produksi (pesanan_id, deadline, status_produksi, catatan)
                 VALUES (?, ?, 'Menunggu', 'Menunggu antrean produksi.')"
            );
            $insProd->execute([$pesananId, $deadline]);

            $updPlg = $pdo->prepare("UPDATE pelanggan SET status = 'Customer' WHERE id = ? AND status = 'Prospect'");
            $updPlg->execute([(int) $quo['pelanggan_id']]);

            $pdo->commit();
            set_flash('success', 'Pesanan ' . $nomorPesanan . ' berhasil dibuat dan otomatis diteruskan ke modul Produksi.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash('danger', 'Gagal membuat pesanan. Pastikan penawaran belum pernah dipesan.');
        }

        header('Location: index.php');
        exit;
    }

    if ($action === 'update') {
        $id       = (int) ($_POST['id'] ?? 0);
        $status   = $_POST['status'] ?? 'Menunggu';
        $deadline = trim($_POST['deadline'] ?? '');
        $catatan  = trim($_POST['catatan'] ?? '');

        if (!in_array($status, $statusList, true) || $deadline === '') {
            set_flash('danger', 'Status atau deadline pesanan tidak valid.');
            header('Location: index.php');
            exit;
        }

        $chk = $pdo->prepare('SELECT sales_id FROM pesanan WHERE id = ?');
        $chk->execute([$id]);
        $row = $chk->fetch();
        if (!$row || (!$isAdmin && (int) $row['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare('UPDATE pesanan SET status = ?, deadline = ?, catatan = ? WHERE id = ?');
        $stmt->execute([$status, $deadline, $catatan, $id]);

        // Sinkronkan deadline ke tabel produksi
        $syncProd = $pdo->prepare('UPDATE produksi SET deadline = ? WHERE pesanan_id = ?');
        $syncProd->execute([$deadline, $id]);

        set_flash('success', 'Data pesanan berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, $statusList, true)) {
    $statusFilter = '';
}

$sql = "SELECT ps.*, pl.nama_pelanggan, pl.nama_perusahaan, pn.nomor_penawaran,
               u.nama AS nama_sales, pr.status_produksi
        FROM pesanan ps
        INNER JOIN pelanggan pl ON pl.id = ps.pelanggan_id
        INNER JOIN penawaran pn ON pn.id = ps.penawaran_id
        INNER JOIN users u ON u.id = ps.sales_id
        LEFT JOIN produksi pr ON pr.pesanan_id = ps.id
        WHERE 1=1";
$params = [];
if (!$isAdmin) {
    $sql .= " AND ps.sales_id = ?";
    $params[] = $user['id'];
}
if ($statusFilter !== '') {
    $sql .= " AND ps.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY ps.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pesananList = $stmt->fetchAll();

// Penawaran Disetujui yang belum memiliki pesanan
$sqlQuoReady = "SELECT pn.id, pn.nomor_penawaran, pn.total_harga, pl.nama_perusahaan
                FROM penawaran pn
                INNER JOIN pelanggan pl ON pl.id = pn.pelanggan_id
                LEFT JOIN pesanan ps ON ps.penawaran_id = pn.id
                WHERE pn.status = 'Disetujui' AND ps.id IS NULL";
$paramsReady = [];
if (!$isAdmin) {
    $sqlQuoReady .= " AND pn.sales_id = ?";
    $paramsReady[] = $user['id'];
}
$sqlQuoReady .= " ORDER BY pn.id DESC";
$stReady = $pdo->prepare($sqlQuoReady);
$stReady->execute($paramsReady);
$approvedQuotes = $stReady->fetchAll();

$pageTitle = 'Pesanan Pelanggan';
$activeMenu = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>

<div class="crm-card">
  <div class="crm-card-header">
    <div>
      <h2 class="crm-card-title">Daftar Pesanan</h2>
      <small class="text-muted">Pesanan aktif yang dihasilkan dari penawaran disetujui</small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <form method="GET" action="index.php" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">Semua Status</option>
          <?php foreach ($statusList as $st): ?>
            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <button type="button" class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#modalTambahPesanan">
        <i class="bi bi-plus-lg me-1"></i> Buat Pesanan
      </button>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>Nomor Pesanan</th>
          <th>Pelanggan</th>
          <th>No. Penawaran</th>
          <th>Tgl Pesan &amp; Deadline</th>
          <th>Total Harga</th>
          <th>Status Pesanan</th>
          <th>Produksi</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pesananList)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pesanan.</td></tr>
        <?php else: ?>
          <?php foreach ($pesananList as $o): ?>
            <tr>
              <td class="fw-semibold text-primary"><?= e($o['nomor_pesanan']) ?></td>
              <td>
                <div class="fw-semibold"><?= e($o['nama_perusahaan']) ?></div>
                <small class="text-muted"><?= e($o['nama_pelanggan']) ?> &middot; <?= e($o['nama_sales']) ?></small>
              </td>
              <td><span class="badge-soft badge-soft-secondary"><?= e($o['nomor_penawaran']) ?></span></td>
              <td class="small">
                <div>Pesan: <?= e(format_tanggal($o['tanggal_pemesanan'])) ?></div>
                <div class="text-danger fw-medium">Deadline: <?= e(format_tanggal($o['deadline'])) ?></div>
              </td>
              <td class="fw-bold text-nowrap"><?= e(format_rupiah($o['total_harga'])) ?></td>
              <td><span class="badge-soft <?= e(badge_class($o['status'])) ?>"><?= e($o['status']) ?></span></td>
              <td>
                <?php if ($o['status_produksi']): ?>
                  <a href="../produksi/index.php" class="badge-soft <?= e(badge_class($o['status_produksi'])) ?> text-decoration-none">
                    <?= e($o['status_produksi']) ?>
                  </a>
                <?php else: ?>
                  <span class="text-muted small">-</span>
                <?php endif; ?>
              </td>
              <td class="text-end text-nowrap">
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-3 btn-edit-pesanan"
                        data-bs-toggle="modal" data-bs-target="#modalEditPesanan"
                        data-id="<?= (int) $o['id'] ?>"
                        data-nomor="<?= e($o['nomor_pesanan']) ?>"
                        data-status="<?= e($o['status']) ?>"
                        data-deadline="<?= e($o['deadline']) ?>"
                        data-catatan="<?= e($o['catatan']) ?>"
                        title="Update Status & Deadline">
                  <i class="bi bi-pencil-square"></i> Update
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Buat Pesanan dari Penawaran Disetujui -->
<div class="modal fade" id="modalTambahPesanan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_from_penawaran">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Buat Pesanan dari Penawaran Disetujui</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <?php if (empty($approvedQuotes)): ?>
          <div class="alert alert-warning small mb-0 rounded-3">
            Belum ada penawaran berstatus <strong>Disetujui</strong> yang belum dibuatkan pesanan.
            Silakan ubah status penawaran menjadi Disetujui terlebih dahulu di modul Penawaran.
          </div>
        <?php else: ?>
          <div class="mb-3">
            <label class="form-label fw-medium">Pilih Penawaran Disetujui <span class="text-danger">*</span></label>
            <select name="penawaran_id" class="form-select" required>
              <option value="">-- Pilih Nomor Penawaran --</option>
              <?php foreach ($approvedQuotes as $aq): ?>
                <option value="<?= (int) $aq['id'] ?>">
                  <?= e($aq['nomor_penawaran']) ?> — <?= e($aq['nama_perusahaan']) ?> (<?= e(format_rupiah($aq['total_harga'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label fw-medium">Tanggal Pemesanan</label>
              <input type="date" name="tanggal_pemesanan" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label fw-medium">Deadline</label>
              <input type="date" name="deadline" class="form-control" value="<?= e(date('Y-m-d', strtotime('+14 days'))) ?>" required>
            </div>
          </div>
          <div>
            <label class="form-label fw-medium">Catatan Pesanan</label>
            <textarea name="catatan" rows="2" class="form-control"></textarea>
          </div>
        <?php endif; ?>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Tutup</button>
        <?php if (!empty($approvedQuotes)): ?>
          <button type="submit" class="btn btn-primary rounded-3">Simpan Pesanan</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Modal Update Pesanan -->
<div class="modal fade" id="modalEditPesanan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="editOrdId">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Update Pesanan <span id="editOrdNomor" class="text-primary"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-medium">Status Pesanan</label>
          <select name="status" id="editOrdStatus" class="form-select">
            <?php foreach ($statusList as $st): ?>
              <option value="<?= e($st) ?>"><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Deadline</label>
          <input type="date" name="deadline" id="editOrdDeadline" class="form-control" required>
        </div>
        <div>
          <label class="form-label fw-medium">Catatan</label>
          <textarea name="catatan" id="editOrdCatatan" rows="3" class="form-control"></textarea>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-3">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('.btn-edit-pesanan').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.getElementById('editOrdId').value = btn.dataset.id;
    document.getElementById('editOrdNomor').textContent = btn.dataset.nomor;
    document.getElementById('editOrdStatus').value = btn.dataset.status;
    document.getElementById('editOrdDeadline').value = btn.dataset.deadline;
    document.getElementById('editOrdCatatan').value = btn.dataset.catatan;
  });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
