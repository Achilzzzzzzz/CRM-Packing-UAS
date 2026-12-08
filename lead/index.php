<?php
/**
 * Modul Lead & Sales Pipeline (Kanban + Tabel) PackCRM
 * Anggota 4: Lead, sales pipeline, komunikasi, dan follow-up
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();

$pipelineStages = ['New', 'Contacted', 'Qualified', 'Won', 'Lost'];
$prioritasList  = ['Rendah', 'Sedang', 'Tinggi'];
$sumberList     = ['WhatsApp', 'Website', 'Instagram', 'Pameran', 'Referensi', 'Telepon'];

// Proses POST: Tambah, Edit, Update Status Pipeline, Hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id              = (int) ($_POST['id'] ?? 0);
        $pelangganId     = (int) ($_POST['pelanggan_id'] ?? 0);
        $produkId        = (int) ($_POST['produk_id'] ?? 0);
        $judulLead       = trim($_POST['judul_lead'] ?? '');
        $jumlahKebutuhan = (int) ($_POST['jumlah_kebutuhan'] ?? 0);
        $sumberLead      = trim($_POST['sumber_lead'] ?? 'WhatsApp');
        $estimasiNilai   = (float) ($_POST['estimasi_nilai'] ?? 0);
        $prioritas       = $_POST['prioritas'] ?? 'Sedang';
        $statusPipeline  = $_POST['status_pipeline'] ?? 'New';
        $catatan         = trim($_POST['catatan_kebutuhan'] ?? '');
        $salesId         = $isAdmin ? (int) ($_POST['sales_id'] ?? $user['id']) : (int) $user['id'];

        if ($pelangganId <= 0 || $judulLead === '') {
            set_flash('danger', 'Pelanggan dan judul lead wajib diisi.');
            header('Location: index.php');
            exit;
        }
        if (!in_array($prioritas, $prioritasList, true) || !in_array($statusPipeline, $pipelineStages, true)) {
            set_flash('danger', 'Prioritas atau status pipeline tidak valid.');
            header('Location: index.php');
            exit;
        }

        // Validasi hak akses pelanggan untuk Sales
        if (!$isAdmin) {
            $chkPlg = $pdo->prepare('SELECT id FROM pelanggan WHERE id = ? AND sales_id = ?');
            $chkPlg->execute([$pelangganId, $user['id']]);
            if (!$chkPlg->fetch()) {
                set_flash('danger', 'Pelanggan yang dipilih bukan tanggung jawab Anda.');
                header('Location: index.php');
                exit;
            }
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                "INSERT INTO `lead` (pelanggan_id, produk_id, sales_id, judul_lead, jumlah_kebutuhan, sumber_lead, estimasi_nilai, prioritas, catatan_kebutuhan, status_pipeline)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $pelangganId,
                $produkId > 0 ? $produkId : null,
                $salesId,
                $judulLead,
                max(0, $jumlahKebutuhan),
                $sumberLead,
                max(0, $estimasiNilai),
                $prioritas,
                $catatan,
                $statusPipeline,
            ]);
            set_flash('success', 'Lead baru berhasil ditambahkan ke pipeline.');
        } else {
            $chk = $pdo->prepare('SELECT sales_id FROM `lead` WHERE id = ?');
            $chk->execute([$id]);
            $existing = $chk->fetch();
            if (!$existing || (!$isAdmin && (int) $existing['sales_id'] !== (int) $user['id'])) {
                set_flash('danger', 'Anda tidak memiliki izin mengubah lead ini.');
                header('Location: index.php');
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE `lead`
                 SET pelanggan_id = ?, produk_id = ?, sales_id = ?, judul_lead = ?, jumlah_kebutuhan = ?,
                     sumber_lead = ?, estimasi_nilai = ?, prioritas = ?, catatan_kebutuhan = ?, status_pipeline = ?
                 WHERE id = ?"
            );
            $stmt->execute([
                $pelangganId,
                $produkId > 0 ? $produkId : null,
                $isAdmin ? $salesId : (int) $existing['sales_id'],
                $judulLead,
                max(0, $jumlahKebutuhan),
                $sumberLead,
                max(0, $estimasiNilai),
                $prioritas,
                $catatan,
                $statusPipeline,
                $id,
            ]);
            set_flash('success', 'Data lead berhasil diperbarui.');
        }

        header('Location: index.php');
        exit;
    }

    if ($action === 'update_stage') {
        $id = (int) ($_POST['id'] ?? 0);
        $newStage = $_POST['status_pipeline'] ?? '';

        if (!in_array($newStage, $pipelineStages, true)) {
            set_flash('danger', 'Status pipeline tidak valid.');
            header('Location: index.php');
            exit;
        }

        $chk = $pdo->prepare('SELECT sales_id FROM `lead` WHERE id = ?');
        $chk->execute([$id]);
        $existing = $chk->fetch();

        if (!$existing || (!$isAdmin && (int) $existing['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare('UPDATE `lead` SET status_pipeline = ? WHERE id = ?');
        $stmt->execute([$newStage, $id]);
        set_flash('success', 'Status pipeline lead diperbarui menjadi ' . $newStage . '.');
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $chk = $pdo->prepare('SELECT sales_id FROM `lead` WHERE id = ?');
        $chk->execute([$id]);
        $existing = $chk->fetch();

        if (!$existing || (!$isAdmin && (int) $existing['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM `lead` WHERE id = ?');
        $stmt->execute([$id]);
        set_flash('success', 'Lead berhasil dihapus.');
        header('Location: index.php');
        exit;
    }
}

// Ambil data lead
$sqlLead = "SELECT l.*, pl.nama_pelanggan, pl.nama_perusahaan, pr.nama_produk, pr.harga_satuan, u.nama AS nama_sales
            FROM `lead` l
            INNER JOIN pelanggan pl ON pl.id = l.pelanggan_id
            LEFT JOIN produk pr ON pr.id = l.produk_id
            INNER JOIN users u ON u.id = l.sales_id
            WHERE 1=1";
$params = [];
if (!$isAdmin) {
    $sqlLead .= " AND l.sales_id = ?";
    $params[] = $user['id'];
}
$sqlLead .= " ORDER BY l.id DESC";
$stmt = $pdo->prepare($sqlLead);
$stmt->execute($params);
$leadList = $stmt->fetchAll();

// Kelompokkan untuk Kanban
$kanban = array_fill_keys($pipelineStages, []);
foreach ($leadList as $l) {
    if (isset($kanban[$l['status_pipeline']])) {
        $kanban[$l['status_pipeline']][] = $l;
    }
}

// Dropdown options
if ($isAdmin) {
    $pelangganOpts = $pdo->query('SELECT id, nama_pelanggan, nama_perusahaan FROM pelanggan ORDER BY nama_perusahaan ASC')->fetchAll();
} else {
    $stPlg = $pdo->prepare('SELECT id, nama_pelanggan, nama_perusahaan FROM pelanggan WHERE sales_id = ? ORDER BY nama_perusahaan ASC');
    $stPlg->execute([$user['id']]);
    $pelangganOpts = $stPlg->fetchAll();
}
$produkOpts = $pdo->query('SELECT id, kode_produk, nama_produk, harga_satuan FROM produk ORDER BY nama_produk ASC')->fetchAll();
$salesOpts  = $pdo->query("SELECT id, nama FROM users WHERE status = 'aktif' ORDER BY nama ASC")->fetchAll();

$pageTitle = 'Lead & Sales Pipeline';
$activeMenu = 'lead';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h2 class="h5 fw-bold mb-0" style="font-family: 'Poppins', sans-serif;">Sales Pipeline Kanban</h2>
    <small class="text-muted">Pantau peluang penjualan dan perbarui tahapan pipeline secara langsung</small>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#modalTambahLead">
      <i class="bi bi-plus-lg me-1"></i> Tambah Lead
    </button>
  </div>
</div>

<!-- Kanban Board -->
<div class="kanban-board mb-4">
  <?php foreach ($pipelineStages as $stage): ?>
    <div class="kanban-col">
      <div class="kanban-col-header">
        <span class="badge-soft <?= e(badge_class($stage)) ?>"><?= e($stage) ?></span>
        <span class="badge bg-white text-dark border rounded-pill"><?= count($kanban[$stage]) ?></span>
      </div>

      <?php if (empty($kanban[$stage])): ?>
        <div class="text-center text-muted small py-4 border border-dashed rounded-3 bg-white bg-opacity-50">
          Kosong
        </div>
      <?php else: ?>
        <?php foreach ($kanban[$stage] as $item): ?>
          <div class="kanban-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
              <span class="small fw-semibold text-muted">#LD-<?= str_pad((string) $item['id'], 3, '0', STR_PAD_LEFT) ?></span>
              <span class="badge-soft <?= e(badge_class($item['prioritas'])) ?>"><?= e($item['prioritas']) ?></span>
            </div>
            <div class="fw-semibold mb-1" style="font-size: 0.9rem;"><?= e($item['judul_lead']) ?></div>
            <div class="small text-muted mb-2">
              <i class="bi bi-building me-1"></i><?= e($item['nama_perusahaan']) ?>
            </div>
            <div class="small mb-2">
              <div class="text-primary fw-bold"><?= e(format_rupiah($item['estimasi_nilai'])) ?></div>
              <div class="text-muted" style="font-size: 0.76rem;">
                <?= e($item['nama_produk'] ?: 'Custom') ?> (<?= e(number_format((int) $item['jumlah_kebutuhan'], 0, ',', '.')) ?> pcs)
              </div>
            </div>

            <!-- Update Status Langsung -->
            <form method="POST" action="index.php" class="d-flex gap-1 align-items-center pt-2 border-top">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_stage">
              <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
              <select name="status_pipeline" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Ubah status pipeline">
                <?php foreach ($pipelineStages as $optStage): ?>
                  <option value="<?= e($optStage) ?>" <?= $item['status_pipeline'] === $optStage ? 'selected' : '' ?>>
                    <?= e($optStage) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button type="button"
                      class="btn btn-sm btn-light border btn-edit-lead"
                      data-bs-toggle="modal" data-bs-target="#modalEditLead"
                      data-id="<?= (int) $item['id'] ?>"
                      data-pelanggan="<?= (int) $item['pelanggan_id'] ?>"
                      data-produk="<?= (int) ($item['produk_id'] ?? 0) ?>"
                      data-sales="<?= (int) $item['sales_id'] ?>"
                      data-judul="<?= e($item['judul_lead']) ?>"
                      data-jumlah="<?= (int) $item['jumlah_kebutuhan'] ?>"
                      data-sumber="<?= e($item['sumber_lead']) ?>"
                      data-nilai="<?= (float) $item['estimasi_nilai'] ?>"
                      data-prioritas="<?= e($item['prioritas']) ?>"
                      data-status="<?= e($item['status_pipeline']) ?>"
                      data-catatan="<?= e($item['catatan_kebutuhan']) ?>"
                      title="Edit Lead">
                <i class="bi bi-pencil"></i>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<!-- Tabel Detail Seluruh Lead -->
<div class="crm-card">
  <div class="crm-card-header">
    <h2 class="crm-card-title">Daftar Detail Lead</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>ID</th>
          <th>Judul Lead &amp; Pelanggan</th>
          <th>Produk &amp; Kebutuhan</th>
          <th>Sumber</th>
          <th>Estimasi Nilai</th>
          <th>Prioritas</th>
          <th>Pipeline</th>
          <th>Sales PJ</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($leadList)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data lead.</td></tr>
        <?php else: ?>
          <?php foreach ($leadList as $l): ?>
            <tr>
              <td class="fw-semibold text-muted">#LD-<?= str_pad((string) $l['id'], 3, '0', STR_PAD_LEFT) ?></td>
              <td>
                <div class="fw-semibold"><?= e($l['judul_lead']) ?></div>
                <small class="text-muted"><?= e($l['nama_perusahaan']) ?> (<?= e($l['nama_pelanggan']) ?>)</small>
              </td>
              <td>
                <div class="small"><?= e($l['nama_produk'] ?: '-') ?></div>
                <small class="text-muted"><?= e(number_format((int) $l['jumlah_kebutuhan'], 0, ',', '.')) ?> pcs</small>
              </td>
              <td class="small"><?= e($l['sumber_lead']) ?></td>
              <td class="fw-semibold text-nowrap"><?= e(format_rupiah($l['estimasi_nilai'])) ?></td>
              <td><span class="badge-soft <?= e(badge_class($l['prioritas'])) ?>"><?= e($l['prioritas']) ?></span></td>
              <td><span class="badge-soft <?= e(badge_class($l['status_pipeline'])) ?>"><?= e($l['status_pipeline']) ?></span></td>
              <td class="small"><?= e($l['nama_sales']) ?></td>
              <td class="text-end text-nowrap">
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-3 btn-edit-lead"
                        data-bs-toggle="modal" data-bs-target="#modalEditLead"
                        data-id="<?= (int) $l['id'] ?>"
                        data-pelanggan="<?= (int) $l['pelanggan_id'] ?>"
                        data-produk="<?= (int) ($l['produk_id'] ?? 0) ?>"
                        data-sales="<?= (int) $l['sales_id'] ?>"
                        data-judul="<?= e($l['judul_lead']) ?>"
                        data-jumlah="<?= (int) $l['jumlah_kebutuhan'] ?>"
                        data-sumber="<?= e($l['sumber_lead']) ?>"
                        data-nilai="<?= (float) $l['estimasi_nilai'] ?>"
                        data-prioritas="<?= e($l['prioritas']) ?>"
                        data-status="<?= e($l['status_pipeline']) ?>"
                        data-catatan="<?= e($l['catatan_kebutuhan']) ?>"
                        title="Edit Lead">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <form method="POST" action="index.php" class="d-inline"
                      onsubmit="return confirm('Hapus lead ini?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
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

<!-- Modal Tambah Lead -->
<div class="modal fade" id="modalTambahLead" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Tambah Lead Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Pelanggan <span class="text-danger">*</span></label>
            <select name="pelanggan_id" class="form-select" required>
              <option value="">-- Pilih Pelanggan --</option>
              <?php foreach ($pelangganOpts as $po): ?>
                <option value="<?= (int) $po['id'] ?>"><?= e($po['nama_perusahaan']) ?> (<?= e($po['nama_pelanggan']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Judul Lead <span class="text-danger">*</span></label>
            <input type="text" name="judul_lead" class="form-control" placeholder="Misal: Pengadaan Standing Pouch 5000 pcs" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Produk yang Dibutuhkan</label>
            <select name="produk_id" id="addLeadProduk" class="form-select">
              <option value="0" data-harga="0">-- Custom / Lainnya --</option>
              <?php foreach ($produkOpts as $pr): ?>
                <option value="<?= (int) $pr['id'] ?>" data-harga="<?= (float) $pr['harga_satuan'] ?>">
                  <?= e($pr['nama_produk']) ?> (<?= e(format_rupiah($pr['harga_satuan'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-medium">Jumlah Kebutuhan</label>
            <input type="number" name="jumlah_kebutuhan" id="addLeadJumlah" class="form-control" min="0" value="1000">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-medium">Estimasi Nilai (Rp)</label>
            <input type="number" name="estimasi_nilai" id="addLeadNilai" class="form-control" min="0" step="1000" value="0">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Sumber Lead</label>
            <select name="sumber_lead" class="form-select">
              <?php foreach ($sumberList as $sb): ?>
                <option value="<?= e($sb) ?>"><?= e($sb) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Prioritas</label>
            <select name="prioritas" class="form-select">
              <?php foreach ($prioritasList as $pri): ?>
                <option value="<?= e($pri) ?>" <?= $pri === 'Sedang' ? 'selected' : '' ?>><?= e($pri) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Status Pipeline</label>
            <select name="status_pipeline" class="form-select">
              <?php foreach ($pipelineStages as $st): ?>
                <option value="<?= e($st) ?>"><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if ($isAdmin): ?>
          <div class="col-md-12">
            <label class="form-label fw-medium">Sales Penanggung Jawab</label>
            <select name="sales_id" class="form-select">
              <?php foreach ($salesOpts as $so): ?>
                <option value="<?= (int) $so['id'] ?>"><?= e($so['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="col-12">
            <label class="form-label fw-medium">Catatan Kebutuhan</label>
            <textarea name="catatan_kebutuhan" rows="2" class="form-control"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-3">Simpan Lead</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Lead -->
<div class="modal fade" id="modalEditLead" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="editLeadId">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Edit Lead</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Pelanggan</label>
            <select name="pelanggan_id" id="editLeadPelanggan" class="form-select" required>
              <?php foreach ($pelangganOpts as $po): ?>
                <option value="<?= (int) $po['id'] ?>"><?= e($po['nama_perusahaan']) ?> (<?= e($po['nama_pelanggan']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Judul Lead</label>
            <input type="text" name="judul_lead" id="editLeadJudul" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Produk yang Dibutuhkan</label>
            <select name="produk_id" id="editLeadProduk" class="form-select">
              <option value="0">-- Custom / Lainnya --</option>
              <?php foreach ($produkOpts as $pr): ?>
                <option value="<?= (int) $pr['id'] ?>"><?= e($pr['nama_produk']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-medium">Jumlah Kebutuhan</label>
            <input type="number" name="jumlah_kebutuhan" id="editLeadJumlah" class="form-control" min="0">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-medium">Estimasi Nilai (Rp)</label>
            <input type="number" name="estimasi_nilai" id="editLeadNilai" class="form-control" min="0" step="1000">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Sumber Lead</label>
            <select name="sumber_lead" id="editLeadSumber" class="form-select">
              <?php foreach ($sumberList as $sb): ?>
                <option value="<?= e($sb) ?>"><?= e($sb) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Prioritas</label>
            <select name="prioritas" id="editLeadPrioritas" class="form-select">
              <?php foreach ($prioritasList as $pri): ?>
                <option value="<?= e($pri) ?>"><?= e($pri) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Status Pipeline</label>
            <select name="status_pipeline" id="editLeadStatus" class="form-select">
              <?php foreach ($pipelineStages as $st): ?>
                <option value="<?= e($st) ?>"><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if ($isAdmin): ?>
          <div class="col-md-12">
            <label class="form-label fw-medium">Sales Penanggung Jawab</label>
            <select name="sales_id" id="editLeadSales" class="form-select">
              <?php foreach ($salesOpts as $so): ?>
                <option value="<?= (int) $so['id'] ?>"><?= e($so['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="col-12">
            <label class="form-label fw-medium">Catatan Kebutuhan</label>
            <textarea name="catatan_kebutuhan" id="editLeadCatatan" rows="2" class="form-control"></textarea>
          </div>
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
// Hitung otomatis estimasi nilai di modal tambah lead
(function () {
  const prodSel = document.getElementById('addLeadProduk');
  const qtyInp  = document.getElementById('addLeadJumlah');
  const valInp  = document.getElementById('addLeadNilai');
  function recalc() {
    if (!prodSel || !qtyInp || !valInp) return;
    const opt = prodSel.options[prodSel.selectedIndex];
    const harga = parseFloat(opt.dataset.harga || '0');
    const qty = parseInt(qtyInp.value || '0', 10);
    if (harga > 0 && qty > 0) {
      valInp.value = Math.round(harga * qty);
    }
  }
  if (prodSel && qtyInp) {
    prodSel.addEventListener('change', recalc);
    qtyInp.addEventListener('input', recalc);
  }
})();

// Isi modal edit lead
document.querySelectorAll('.btn-edit-lead').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.getElementById('editLeadId').value = btn.dataset.id;
    document.getElementById('editLeadPelanggan').value = btn.dataset.pelanggan;
    document.getElementById('editLeadProduk').value = btn.dataset.produk;
    document.getElementById('editLeadJudul').value = btn.dataset.judul;
    document.getElementById('editLeadJumlah').value = btn.dataset.jumlah;
    document.getElementById('editLeadSumber').value = btn.dataset.sumber;
    document.getElementById('editLeadNilai').value = btn.dataset.nilai;
    document.getElementById('editLeadPrioritas').value = btn.dataset.prioritas;
    document.getElementById('editLeadStatus').value = btn.dataset.status;
    document.getElementById('editLeadCatatan').value = btn.dataset.catatan;
    const salesSel = document.getElementById('editLeadSales');
    if (salesSel) salesSel.value = btn.dataset.sales;
  });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
