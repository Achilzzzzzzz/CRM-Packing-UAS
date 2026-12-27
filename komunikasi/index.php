<?php
/**
 * Modul Follow Up & Tindak Lanjut Pelanggan PackCRM
 * Anggota 4: Lead, sales pipeline, dan follow up pelanggan
 * Mencakup tindak lanjut komunikasi (WhatsApp, Telepon, Email, Pertemuan Langsung)
 * maupun non-komunikasi (Pembuatan Sample, Pengiriman Sample, Kunjungan Lokasi).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();

$jenisKomunikasiGroup = ['WhatsApp', 'Telepon', 'Email', 'Pertemuan Langsung'];
$jenisTindakLanjutGroup = ['Pembuatan Sample', 'Pengiriman Sample', 'Kunjungan Lokasi'];
$jenisList = array_merge($jenisKomunikasiGroup, $jenisTindakLanjutGroup);

function followup_badge_class(string $jenis): string
{
    if (in_array($jenis, ['Pembuatan Sample', 'Pengiriman Sample'], true)) {
        return 'badge-soft-purple';
    }
    if ($jenis === 'Kunjungan Lokasi') {
        return 'badge-soft-primary';
    }
    return 'badge-soft-info';
}

// Proses POST: Tambah follow up, Tandai Follow-up Selesai, Hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $pelangganId       = (int) ($_POST['pelanggan_id'] ?? 0);
        $leadId            = (int) ($_POST['lead_id'] ?? 0);
        $tanggalKomunikasi = trim($_POST['tanggal_komunikasi'] ?? '');
        $jenisKomunikasi   = $_POST['jenis_komunikasi'] ?? 'WhatsApp';
        $catatan           = trim($_POST['catatan'] ?? '');
        $hasil             = trim($_POST['hasil'] ?? '');
        $jadwalFollowup    = trim($_POST['jadwal_followup'] ?? '');
        $salesId           = $isAdmin ? (int) ($_POST['sales_id'] ?? $user['id']) : (int) $user['id'];

        if ($pelangganId <= 0 || $tanggalKomunikasi === '' || $catatan === '' || $hasil === '') {
            set_flash('danger', 'Pelanggan, tanggal, detail aktivitas, dan hasil follow up wajib diisi.');
            header('Location: index.php');
            exit;
        }
        if (!in_array($jenisKomunikasi, $jenisList, true)) {
            set_flash('danger', 'Jenis follow up tidak valid.');
            header('Location: index.php');
            exit;
        }

        if (!$isAdmin) {
            $chkPlg = $pdo->prepare('SELECT id FROM pelanggan WHERE id = ? AND sales_id = ?');
            $chkPlg->execute([$pelangganId, $user['id']]);
            if (!$chkPlg->fetch()) {
                set_flash('danger', 'Anda hanya dapat mencatat follow up untuk pelanggan yang ditugaskan kepada Anda.');
                header('Location: index.php');
                exit;
            }
        }

        $tglSql = str_replace('T', ' ', $tanggalKomunikasi);
        if (strlen($tglSql) === 16) $tglSql .= ':00';

        $fuSql = null;
        if ($jadwalFollowup !== '') {
            $fuSql = str_replace('T', ' ', $jadwalFollowup);
            if (strlen($fuSql) === 16) $fuSql .= ':00';
        }

        $stmt = $pdo->prepare(
            "INSERT INTO komunikasi (pelanggan_id, lead_id, sales_id, tanggal_komunikasi, jenis_komunikasi, catatan, hasil, jadwal_followup, status_followup)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $pelangganId,
            $leadId > 0 ? $leadId : null,
            $salesId,
            $tglSql,
            $jenisKomunikasi,
            $catatan,
            $hasil,
            $fuSql,
            $fuSql ? 'Terjadwal' : 'Selesai',
        ]);

        set_flash('success', 'Aktivitas follow up berhasil disimpan.');
        header('Location: index.php');
        exit;
    }

    if ($action === 'mark_done') {
        $id = (int) ($_POST['id'] ?? 0);
        $chk = $pdo->prepare('SELECT sales_id FROM komunikasi WHERE id = ?');
        $chk->execute([$id]);
        $row = $chk->fetch();

        if (!$row || (!$isAdmin && (int) $row['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare("UPDATE komunikasi SET status_followup = 'Selesai' WHERE id = ?");
        $stmt->execute([$id]);
        set_flash('success', 'Status follow-up ditandai Selesai.');
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $chk = $pdo->prepare('SELECT sales_id FROM komunikasi WHERE id = ?');
        $chk->execute([$id]);
        $row = $chk->fetch();

        if (!$row || (!$isAdmin && (int) $row['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM komunikasi WHERE id = ?');
        $stmt->execute([$id]);
        set_flash('success', 'Catatan follow up dihapus.');
        header('Location: index.php');
        exit;
    }
}

// Ambil jadwal follow-up yang akan datang / terjadwal
$sqlFu = "SELECT k.*, pl.nama_pelanggan, pl.nama_perusahaan, pl.no_whatsapp, pl.alamat, l.judul_lead, u.nama AS nama_sales
          FROM komunikasi k
          INNER JOIN pelanggan pl ON pl.id = k.pelanggan_id
          LEFT JOIN `lead` l ON l.id = k.lead_id
          INNER JOIN users u ON u.id = k.sales_id
          WHERE k.jadwal_followup IS NOT NULL AND k.status_followup = 'Terjadwal'";
$paramsFu = [];
if (!$isAdmin) {
    $sqlFu .= " AND k.sales_id = ?";
    $paramsFu[] = $user['id'];
}
$sqlFu .= " ORDER BY k.jadwal_followup ASC";
$stFu = $pdo->prepare($sqlFu);
$stFu->execute($paramsFu);
$followupList = $stFu->fetchAll();

// Ambil seluruh riwayat follow up
$jenisFilter = $_GET['jenis'] ?? '';
if (!in_array($jenisFilter, $jenisList, true)) {
    $jenisFilter = '';
}

$sqlKom = "SELECT k.*, pl.nama_pelanggan, pl.nama_perusahaan, l.judul_lead, u.nama AS nama_sales
           FROM komunikasi k
           INNER JOIN pelanggan pl ON pl.id = k.pelanggan_id
           LEFT JOIN `lead` l ON l.id = k.lead_id
           INNER JOIN users u ON u.id = k.sales_id
           WHERE 1=1";
$paramsKom = [];
if (!$isAdmin) {
    $sqlKom .= " AND k.sales_id = ?";
    $paramsKom[] = $user['id'];
}
if ($jenisFilter !== '') {
    $sqlKom .= " AND k.jenis_komunikasi = ?";
    $paramsKom[] = $jenisFilter;
}
$sqlKom .= " ORDER BY k.tanggal_komunikasi DESC";
$stKom = $pdo->prepare($sqlKom);
$stKom->execute($paramsKom);
$komunikasiList = $stKom->fetchAll();

// Dropdown options
if ($isAdmin) {
    $pelangganOpts = $pdo->query('SELECT id, nama_pelanggan, nama_perusahaan FROM pelanggan ORDER BY nama_perusahaan ASC')->fetchAll();
    $leadOpts      = $pdo->query('SELECT id, pelanggan_id, judul_lead FROM `lead` ORDER BY id DESC')->fetchAll();
} else {
    $stPlg = $pdo->prepare('SELECT id, nama_pelanggan, nama_perusahaan FROM pelanggan WHERE sales_id = ? ORDER BY nama_perusahaan ASC');
    $stPlg->execute([$user['id']]);
    $pelangganOpts = $stPlg->fetchAll();

    $stLd = $pdo->prepare('SELECT id, pelanggan_id, judul_lead FROM `lead` WHERE sales_id = ? ORDER BY id DESC');
    $stLd->execute([$user['id']]);
    $leadOpts = $stLd->fetchAll();
}
$salesOpts = $pdo->query("SELECT id, nama FROM users WHERE status = 'aktif' ORDER BY nama ASC")->fetchAll();

$pageTitle = 'Follow Up';
$activeMenu = 'komunikasi';
include __DIR__ . '/../includes/header.php';
?>

<!-- Jadwal Follow-Up Mendatang -->
<div class="crm-card mb-4">
  <div class="crm-card-header">
    <div>
      <h2 class="crm-card-title"><i class="bi bi-calendar2-event text-warning me-2"></i>Jadwal Follow Up Akan Datang</h2>
      <small class="text-muted">Agenda tindak lanjut pelanggan (komunikasi, pembuatan/pengiriman produk sample, maupun kunjungan)</small>
    </div>
    <button type="button" class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#modalTambahFollowup">
      <i class="bi bi-plus-lg me-1"></i> Catat Follow Up
    </button>
  </div>
  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>Jadwal Follow Up</th>
          <th>Pelanggan</th>
          <th>Lead Terkait</th>
          <th>Jenis Follow Up</th>
          <th>Detail Aktivitas</th>
          <th>Sales</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($followupList)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada jadwal follow up yang tertunda.</td></tr>
        <?php else: ?>
          <?php foreach ($followupList as $fu): ?>
            <tr>
              <td class="text-nowrap">
                <span class="badge-soft badge-soft-warning">
                  <i class="bi bi-alarm"></i> <?= e(format_datetime($fu['jadwal_followup'])) ?>
                </span>
              </td>
              <td>
                <div class="fw-semibold"><?= e($fu['nama_perusahaan']) ?></div>
                <small class="text-muted"><?= e($fu['nama_pelanggan']) ?> &middot; <?= e($fu['no_whatsapp']) ?></small>
              </td>
              <td class="small"><?= e($fu['judul_lead'] ?: '-') ?></td>
              <td><span class="badge-soft <?= e(followup_badge_class($fu['jenis_komunikasi'])) ?>"><?= e($fu['jenis_komunikasi']) ?></span></td>
              <td class="small"><?= e($fu['catatan']) ?></td>
              <td class="small"><?= e($fu['nama_sales']) ?></td>
              <td class="text-end text-nowrap">
                <form method="POST" action="index.php" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="mark_done">
                  <input type="hidden" name="id" value="<?= (int) $fu['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-success rounded-3" title="Tandai Selesai">
                    <i class="bi bi-check2-circle me-1"></i> Selesai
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

<!-- Riwayat Follow Up -->
<div class="crm-card">
  <div class="crm-card-header">
    <div>
      <h2 class="crm-card-title"><i class="bi bi-clipboard2-check text-primary me-2"></i>Riwayat Follow Up Pelanggan</h2>
      <small class="text-muted">Catatan tindak lanjut komunikasi maupun non-komunikasi (pembuatan &amp; pengiriman sample ke calon pelanggan)</small>
    </div>
    <form method="GET" action="index.php" class="d-flex gap-2">
      <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Jenis Follow Up</option>
        <optgroup label="Komunikasi">
          <?php foreach ($jenisKomunikasiGroup as $jn): ?>
            <option value="<?= e($jn) ?>" <?= $jenisFilter === $jn ? 'selected' : '' ?>><?= e($jn) ?></option>
          <?php endforeach; ?>
        </optgroup>
        <optgroup label="Non-Komunikasi (Sample &amp; Lapangan)">
          <?php foreach ($jenisTindakLanjutGroup as $jn): ?>
            <option value="<?= e($jn) ?>" <?= $jenisFilter === $jn ? 'selected' : '' ?>><?= e($jn) ?></option>
          <?php endforeach; ?>
        </optgroup>
      </select>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Pelanggan &amp; Lead</th>
          <th>Jenis Follow Up</th>
          <th>Detail Aktivitas &amp; Hasil</th>
          <th>Follow Up Berikutnya</th>
          <th>Sales</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($komunikasiList)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan follow up.</td></tr>
        <?php else: ?>
          <?php foreach ($komunikasiList as $k): ?>
            <tr>
              <td class="text-nowrap small text-muted"><?= e(format_datetime($k['tanggal_komunikasi'])) ?></td>
              <td>
                <div class="fw-semibold"><?= e($k['nama_perusahaan']) ?></div>
                <small class="text-muted"><?= e($k['judul_lead'] ?: 'Umum') ?></small>
              </td>
              <td><span class="badge-soft <?= e(followup_badge_class($k['jenis_komunikasi'])) ?>"><?= e($k['jenis_komunikasi']) ?></span></td>
              <td>
                <div class="small"><?= e($k['catatan']) ?></div>
                <div class="small text-primary fw-medium mt-1">Hasil: <?= e($k['hasil']) ?></div>
              </td>
              <td class="text-nowrap small">
                <?php if ($k['jadwal_followup']): ?>
                  <div><?= e(format_datetime($k['jadwal_followup'])) ?></div>
                  <span class="badge-soft <?= e(badge_class($k['status_followup'])) ?>"><?= e($k['status_followup']) ?></span>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <td class="small"><?= e($k['nama_sales']) ?></td>
              <td class="text-end">
                <form method="POST" action="index.php" class="d-inline"
                      onsubmit="return confirm('Hapus catatan follow up ini?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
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

<!-- Modal Catat Follow Up -->
<div class="modal fade" id="modalTambahFollowup" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Catat Aktivitas &amp; Jadwal Follow Up</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Pelanggan <span class="text-danger">*</span></label>
            <select name="pelanggan_id" id="komPelanggan" class="form-select" required>
              <option value="">-- Pilih Pelanggan --</option>
              <?php foreach ($pelangganOpts as $po): ?>
                <option value="<?= (int) $po['id'] ?>"><?= e($po['nama_perusahaan']) ?> (<?= e($po['nama_pelanggan']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Lead Terkait (Opsional)</label>
            <select name="lead_id" id="komLead" class="form-select">
              <option value="0">-- Tidak terkait lead --</option>
              <?php foreach ($leadOpts as $lo): ?>
                <option value="<?= (int) $lo['id'] ?>" data-pelanggan="<?= (int) $lo['pelanggan_id'] ?>">
                  <?= e($lo['judul_lead']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Tanggal Aktivitas <span class="text-danger">*</span></label>
            <input type="datetime-local" name="tanggal_komunikasi" class="form-control"
                   value="<?= e(date('Y-m-d\TH:i')) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Jenis Follow Up <span class="text-danger">*</span></label>
            <select name="jenis_komunikasi" class="form-select" required>
              <optgroup label="Komunikasi">
                <?php foreach ($jenisKomunikasiGroup as $jn): ?>
                  <option value="<?= e($jn) ?>"><?= e($jn) ?></option>
                <?php endforeach; ?>
              </optgroup>
              <optgroup label="Non-Komunikasi (Sample &amp; Lapangan)">
                <?php foreach ($jenisTindakLanjutGroup as $jn): ?>
                  <option value="<?= e($jn) ?>"><?= e($jn) ?></option>
                <?php endforeach; ?>
              </optgroup>
            </select>
          </div>
          <?php if ($isAdmin): ?>
          <div class="col-md-6">
            <label class="form-label fw-medium">Sales</label>
            <select name="sales_id" class="form-select">
              <?php foreach ($salesOpts as $so): ?>
                <option value="<?= (int) $so['id'] ?>"><?= e($so['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="col-md-6">
            <label class="form-label fw-medium">Jadwal Follow Up Berikutnya</label>
            <input type="datetime-local" name="jadwal_followup" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Hasil Follow Up <span class="text-danger">*</span></label>
            <input type="text" name="hasil" class="form-control" placeholder="Misal: Sample diterima pelanggan / Pelanggan setuju lanjut penawaran" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Detail Aktivitas Follow Up <span class="text-danger">*</span></label>
            <textarea name="catatan" rows="3" class="form-control" placeholder="Misal: Membuat produk contoh (sample) Standing Pouch 500g dan mengirimkannya ke alamat calon pelanggan..." required></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-3">Simpan Follow Up</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
