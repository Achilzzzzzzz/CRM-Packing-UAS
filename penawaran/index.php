<?php
/**
 * Modul Penawaran (Quotation) PackCRM
 * Anggota 5: Penawaran, pesanan, dan produksi
 * Mendukung multi-produk per penawaran, validasi hitung ulang di backend,
 * dan konversi penawaran Disetujui menjadi Pesanan tanpa duplikasi.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();
$statusList = ['Draft', 'Dikirim', 'Disetujui', 'Ditolak'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $pelangganId      = (int) ($_POST['pelanggan_id'] ?? 0);
        $leadId           = (int) ($_POST['lead_id'] ?? 0);
        $tanggalPenawaran = trim($_POST['tanggal_penawaran'] ?? date('Y-m-d'));
        $status           = $_POST['status'] ?? 'Draft';
        $catatan          = trim($_POST['catatan'] ?? '');
        $salesId          = $isAdmin ? (int) ($_POST['sales_id'] ?? $user['id']) : (int) $user['id'];

        $produkIds = $_POST['produk_id'] ?? [];
        $jumlahArr = $_POST['jumlah'] ?? [];
        $hargaArr  = $_POST['harga_satuan'] ?? [];

        if ($pelangganId <= 0 || !in_array($status, $statusList, true)) {
            set_flash('danger', 'Pelanggan dan status penawaran wajib valid.');
            header('Location: index.php');
            exit;
        }

        if (!$isAdmin) {
            $chkPlg = $pdo->prepare('SELECT id FROM pelanggan WHERE id = ? AND sales_id = ?');
            $chkPlg->execute([$pelangganId, $user['id']]);
            if (!$chkPlg->fetch()) {
                set_flash('danger', 'Anda tidak memiliki akses untuk membuat penawaran bagi pelanggan ini.');
                header('Location: index.php');
                exit;
            }
        }

        // Validasi dan hitung ulang total pada backend
        $items = [];
        $totalHarga = 0.0;
        $stmtProd = $pdo->prepare('SELECT id, harga_satuan FROM produk WHERE id = ? LIMIT 1');

        for ($i = 0; $i < count($produkIds); $i++) {
            $pid = (int) ($produkIds[$i] ?? 0);
            $qty = (int) ($jumlahArr[$i] ?? 0);
            $hrg = (float) ($hargaArr[$i] ?? 0);

            if ($pid <= 0 || $qty <= 0) {
                continue;
            }
            $stmtProd->execute([$pid]);
            $prodRow = $stmtProd->fetch();
            if (!$prodRow) {
                continue;
            }

            // Gunakan harga input jika > 0, atau harga katalog dari database
            $unitPrice = $hrg > 0 ? $hrg : (float) $prodRow['harga_satuan'];
            $subtotal  = round($qty * $unitPrice, 2);
            $totalHarga += $subtotal;

            $items[] = [
                'produk_id'    => $pid,
                'jumlah'       => $qty,
                'harga_satuan' => $unitPrice,
                'subtotal'     => $subtotal,
            ];
        }

        if (empty($items)) {
            set_flash('danger', 'Minimal harus ada 1 item produk dengan jumlah lebih dari 0.');
            header('Location: index.php');
            exit;
        }

        try {
            $pdo->beginTransaction();
            $nomorPenawaran = generate_nomor_dokumen($pdo, 'penawaran', 'nomor_penawaran', 'QUO');

            $stmtIns = $pdo->prepare(
                "INSERT INTO penawaran (nomor_penawaran, pelanggan_id, lead_id, sales_id, tanggal_penawaran, total_harga, catatan, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtIns->execute([
                $nomorPenawaran,
                $pelangganId,
                $leadId > 0 ? $leadId : null,
                $salesId,
                $tanggalPenawaran,
                $totalHarga,
                $catatan,
                $status,
            ]);
            $penawaranId = (int) $pdo->lastInsertId();

            $stmtDet = $pdo->prepare(
                "INSERT INTO detail_penawaran (penawaran_id, produk_id, jumlah, harga_satuan, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($items as $it) {
                $stmtDet->execute([$penawaranId, $it['produk_id'], $it['jumlah'], $it['harga_satuan'], $it['subtotal']]);
            }

            $pdo->commit();
            set_flash('success', 'Penawaran ' . $nomorPenawaran . ' berhasil dibuat dengan total ' . format_rupiah($totalHarga) . '.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash('danger', 'Gagal menyimpan penawaran.');
        }

        header('Location: index.php');
        exit;
    }

    if ($action === 'update_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';

        if (!in_array($newStatus, $statusList, true)) {
            set_flash('danger', 'Status penawaran tidak valid.');
            header('Location: index.php');
            exit;
        }

        $chk = $pdo->prepare('SELECT sales_id FROM penawaran WHERE id = ?');
        $chk->execute([$id]);
        $row = $chk->fetch();
        if (!$row || (!$isAdmin && (int) $row['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare('UPDATE penawaran SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $id]);
        set_flash('success', 'Status penawaran diperbarui menjadi ' . $newStatus . '.');
        header('Location: index.php');
        exit;
    }

    if ($action === 'convert_order') {
        $id = (int) ($_POST['id'] ?? 0);
        $deadline = trim($_POST['deadline'] ?? date('Y-m-d', strtotime('+14 days')));
        $catatanPesanan = trim($_POST['catatan_pesanan'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM penawaran WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $quo = $stmt->fetch();

        if (!$quo || (!$isAdmin && (int) $quo['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Penawaran tidak ditemukan atau akses ditolak.');
            header('Location: index.php');
            exit;
        }

        if ($quo['status'] !== 'Disetujui') {
            set_flash('warning', 'Hanya penawaran berstatus Disetujui yang dapat diubah menjadi pesanan.');
            header('Location: index.php');
            exit;
        }

        // Cegah duplikasi pesanan untuk penawaran yang sama
        $chkOrd = $pdo->prepare('SELECT nomor_pesanan FROM pesanan WHERE penawaran_id = ? LIMIT 1');
        $chkOrd->execute([$id]);
        $existingOrder = $chkOrd->fetch();
        if ($existingOrder) {
            set_flash('warning', 'Penawaran ini sudah pernah dikonversi menjadi pesanan (' . $existingOrder['nomor_pesanan'] . ').');
            header('Location: index.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Hitung ulang total dari detail_penawaran sebagai validasi backend
            $stSum = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) FROM detail_penawaran WHERE penawaran_id = ?');
            $stSum->execute([$id]);
            $verifiedTotal = (float) $stSum->fetchColumn();

            $nomorPesanan = generate_nomor_dokumen($pdo, 'pesanan', 'nomor_pesanan', 'ORD');

            $insOrd = $pdo->prepare(
                "INSERT INTO pesanan (nomor_pesanan, penawaran_id, pelanggan_id, sales_id, tanggal_pemesanan, total_harga, deadline, catatan, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu')"
            );
            $insOrd->execute([
                $nomorPesanan,
                $id,
                (int) $quo['pelanggan_id'],
                (int) $quo['sales_id'],
                date('Y-m-d'),
                $verifiedTotal,
                $deadline,
                $catatanPesanan !== '' ? $catatanPesanan : ($quo['catatan'] ?? ''),
            ]);
            $pesananId = (int) $pdo->lastInsertId();

            // Buat catatan produksi awal otomatis
            $insProd = $pdo->prepare(
                "INSERT INTO produksi (pesanan_id, deadline, status_produksi, catatan)
                 VALUES (?, ?, 'Menunggu', 'Menunggu jadwal produksi dari tim operasional.')"
            );
            $insProd->execute([$pesananId, $deadline]);

            // Promosikan Prospect menjadi Customer jika masih Prospect
            $updPlg = $pdo->prepare("UPDATE pelanggan SET status = 'Customer' WHERE id = ? AND status = 'Prospect'");
            $updPlg->execute([(int) $quo['pelanggan_id']]);

            $pdo->commit();
            set_flash('success', 'Pesanan ' . $nomorPesanan . ' berhasil dibuat dan masuk antrean produksi.');
            header('Location: ../pesanan/index.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash('danger', 'Gagal mengonversi penawaran menjadi pesanan (kemungkinan pesanan sudah ada).');
        }

        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $chk = $pdo->prepare('SELECT sales_id FROM penawaran WHERE id = ?');
        $chk->execute([$id]);
        $row = $chk->fetch();
        if (!$row || (!$isAdmin && (int) $row['sales_id'] !== (int) $user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            header('Location: index.php');
            exit;
        }

        try {
            $del = $pdo->prepare('DELETE FROM penawaran WHERE id = ?');
            $del->execute([$id]);
            set_flash('success', 'Penawaran berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash('danger', 'Penawaran tidak dapat dihapus karena sudah terhubung dengan data pesanan.');
        }
        header('Location: index.php');
        exit;
    }
}

// Ambil daftar penawaran beserta info apakah sudah jadi pesanan
$sql = "SELECT pn.*, pl.nama_pelanggan, pl.nama_perusahaan, l.judul_lead, u.nama AS nama_sales,
               ps.id AS pesanan_id, ps.nomor_pesanan
        FROM penawaran pn
        INNER JOIN pelanggan pl ON pl.id = pn.pelanggan_id
        LEFT JOIN `lead` l ON l.id = pn.lead_id
        INNER JOIN users u ON u.id = pn.sales_id
        LEFT JOIN pesanan ps ON ps.penawaran_id = pn.id
        WHERE 1=1";
$params = [];
if (!$isAdmin) {
    $sql .= " AND pn.sales_id = ?";
    $params[] = $user['id'];
}
$sql .= " ORDER BY pn.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$penawaranList = $stmt->fetchAll();

// Ambil detail item untuk semua penawaran yang tampil
$detailMap = [];
if (!empty($penawaranList)) {
    $ids = array_column($penawaranList, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stDet = $pdo->prepare(
        "SELECT dp.*, pr.kode_produk, pr.nama_produk
         FROM detail_penawaran dp
         INNER JOIN produk pr ON pr.id = dp.produk_id
         WHERE dp.penawaran_id IN ({$placeholders})"
    );
    $stDet->execute($ids);
    foreach ($stDet->fetchAll() as $d) {
        $detailMap[(int) $d['penawaran_id']][] = $d;
    }
}

// Dropdowns
if ($isAdmin) {
    $pelangganOpts = $pdo->query('SELECT id, nama_pelanggan, nama_perusahaan FROM pelanggan ORDER BY nama_perusahaan ASC')->fetchAll();
    $leadOpts      = $pdo->query('SELECT id, judul_lead FROM `lead` ORDER BY id DESC')->fetchAll();
} else {
    $stPlg = $pdo->prepare('SELECT id, nama_pelanggan, nama_perusahaan FROM pelanggan WHERE sales_id = ? ORDER BY nama_perusahaan ASC');
    $stPlg->execute([$user['id']]);
    $pelangganOpts = $stPlg->fetchAll();

    $stLd = $pdo->prepare('SELECT id, judul_lead FROM `lead` WHERE sales_id = ? ORDER BY id DESC');
    $stLd->execute([$user['id']]);
    $leadOpts = $stLd->fetchAll();
}
$produkOpts = $pdo->query('SELECT id, kode_produk, nama_produk, harga_satuan, min_pemesanan FROM produk ORDER BY nama_produk ASC')->fetchAll();
$salesOpts  = $pdo->query("SELECT id, nama FROM users WHERE status = 'aktif' ORDER BY nama ASC")->fetchAll();

$pageTitle = 'Penawaran (Quotation)';
$activeMenu = 'penawaran';
include __DIR__ . '/../includes/header.php';
?>

<div class="crm-card">
  <div class="crm-card-header">
    <div>
      <h2 class="crm-card-title">Daftar Penawaran Harga</h2>
      <small class="text-muted">Buat penawaran multi-produk dan konversi penawaran disetujui menjadi pesanan</small>
    </div>
    <button type="button" class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#modalTambahPenawaran">
      <i class="bi bi-plus-lg me-1"></i> Buat Penawaran
    </button>
  </div>

  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>Nomor &amp; Tanggal</th>
          <th>Pelanggan &amp; Lead</th>
          <th>Item Produk</th>
          <th>Total Harga</th>
          <th>Status</th>
          <th>Sales</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($penawaranList)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data penawaran.</td></tr>
        <?php else: ?>
          <?php foreach ($penawaranList as $q): ?>
            <?php $items = $detailMap[(int) $q['id']] ?? []; ?>
            <tr>
              <td>
                <div class="fw-semibold text-primary"><?= e($q['nomor_penawaran']) ?></div>
                <small class="text-muted"><?= e(format_tanggal($q['tanggal_penawaran'])) ?></small>
              </td>
              <td>
                <div class="fw-semibold"><?= e($q['nama_perusahaan']) ?></div>
                <small class="text-muted"><?= e($q['judul_lead'] ?: 'Penawaran Langsung') ?></small>
              </td>
              <td class="small">
                <?php foreach ($items as $idx => $it): ?>
                  <div>
                    <?= e($it['nama_produk']) ?> &times; <?= e(number_format((int) $it['jumlah'], 0, ',', '.')) ?>
                  </div>
                <?php endforeach; ?>
              </td>
              <td class="fw-bold text-nowrap"><?= e(format_rupiah($q['total_harga'])) ?></td>
              <td>
                <form method="POST" action="index.php" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                  <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()"
                          <?= $q['pesanan_id'] ? 'disabled' : '' ?>>
                    <?php foreach ($statusList as $st): ?>
                      <option value="<?= e($st) ?>" <?= $q['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td class="small"><?= e($q['nama_sales']) ?></td>
              <td class="text-end text-nowrap">
                <button type="button"
                        class="btn btn-sm btn-light border rounded-3 btn-detail-quo"
                        data-bs-toggle="modal" data-bs-target="#modalDetailPenawaran"
                        data-nomor="<?= e($q['nomor_penawaran']) ?>"
                        data-perusahaan="<?= e($q['nama_perusahaan']) ?>"
                        data-tanggal="<?= e(format_tanggal($q['tanggal_penawaran'])) ?>"
                        data-status="<?= e($q['status']) ?>"
                        data-total="<?= e(format_rupiah($q['total_harga'])) ?>"
                        data-catatan="<?= e($q['catatan'] ?: '-') ?>"
                        data-items='<?= e(json_encode($items, JSON_UNESCAPED_UNICODE)) ?>'
                        title="Lihat Rincian">
                  <i class="bi bi-eye"></i>
                </button>

                <?php if ($q['pesanan_id']): ?>
                  <a href="../pesanan/index.php" class="btn btn-sm btn-soft-success border rounded-3 text-success fw-semibold" title="Sudah menjadi Pesanan">
                    <i class="bi bi-check2-all me-1"></i><?= e($q['nomor_pesanan']) ?>
                  </a>
                <?php elseif ($q['status'] === 'Disetujui'): ?>
                  <button type="button"
                          class="btn btn-sm btn-success rounded-3 btn-convert-quo"
                          data-bs-toggle="modal" data-bs-target="#modalKonversiPesanan"
                          data-id="<?= (int) $q['id'] ?>"
                          data-nomor="<?= e($q['nomor_penawaran']) ?>"
                          data-perusahaan="<?= e($q['nama_perusahaan']) ?>"
                          data-total="<?= e(format_rupiah($q['total_harga'])) ?>">
                    <i class="bi bi-cart-plus me-1"></i> Buat Pesanan
                  </button>
                <?php endif; ?>

                <?php if (!$q['pesanan_id']): ?>
                  <form method="POST" action="index.php" class="d-inline"
                        onsubmit="return confirm('Hapus penawaran <?= e($q['nomor_penawaran']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah Penawaran Multi-Produk -->
<div class="modal fade" id="modalTambahPenawaran" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Buat Penawaran Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label fw-medium">Pelanggan <span class="text-danger">*</span></label>
            <select name="pelanggan_id" class="form-select" required>
              <option value="">-- Pilih Pelanggan --</option>
              <?php foreach ($pelangganOpts as $po): ?>
                <option value="<?= (int) $po['id'] ?>"><?= e($po['nama_perusahaan']) ?> (<?= e($po['nama_pelanggan']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Lead Terkait (Opsional)</label>
            <select name="lead_id" class="form-select">
              <option value="0">-- Tidak terkait lead --</option>
              <?php foreach ($leadOpts as $lo): ?>
                <option value="<?= (int) $lo['id'] ?>"><?= e($lo['judul_lead']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-medium">Tanggal</label>
            <input type="date" name="tanggal_penawaran" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-medium">Status</label>
            <select name="status" class="form-select">
              <?php foreach ($statusList as $st): ?>
                <option value="<?= e($st) ?>"><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
          <label class="fw-semibold mb-0">Rincian Produk Penawaran</label>
          <button type="button" class="btn btn-sm btn-outline-primary rounded-3" id="btnTambahBarisProduk">
            <i class="bi bi-plus-circle me-1"></i> Tambah Baris Produk
          </button>
        </div>

        <div class="table-responsive border rounded-3 mb-3">
          <table class="table table-sm align-middle mb-0" id="tabelItemPenawaran">
            <thead class="table-light">
              <tr>
                <th style="width: 40%;">Produk</th>
                <th style="width: 18%;">Jumlah (pcs)</th>
                <th style="width: 20%;">Harga Satuan (Rp)</th>
                <th style="width: 17%;">Subtotal</th>
                <th style="width: 5%;"></th>
              </tr>
            </thead>
            <tbody id="bodyItemPenawaran">
              <tr class="item-row">
                <td>
                  <select name="produk_id[]" class="form-select form-select-sm sel-produk" required>
                    <option value="">-- Pilih Produk --</option>
                    <?php foreach ($produkOpts as $pr): ?>
                      <option value="<?= (int) $pr['id'] ?>" data-harga="<?= (float) $pr['harga_satuan'] ?>">
                        <?= e($pr['kode_produk']) ?> — <?= e($pr['nama_produk']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input type="number" name="jumlah[]" class="form-control form-control-sm inp-jumlah" min="1" value="1000" required></td>
                <td><input type="number" name="harga_satuan[]" class="form-control form-control-sm inp-harga" min="1" step="50" value="0" required></td>
                <td class="fw-semibold subtotal-text text-nowrap">Rp 0</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger btn-hapus-baris"><i class="bi bi-x"></i></button></td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="table-light">
                <td colspan="3" class="text-end fw-bold">Total Penawaran:</td>
                <td colspan="2" class="fw-bold text-primary fs-6" id="grandTotalText">Rp 0</td>
              </tr>
            </tfoot>
          </table>
        </div>

        <div class="row g-3">
          <?php if ($isAdmin): ?>
          <div class="col-md-4">
            <label class="form-label fw-medium">Sales Penanggung Jawab</label>
            <select name="sales_id" class="form-select">
              <?php foreach ($salesOpts as $so): ?>
                <option value="<?= (int) $so['id'] ?>"><?= e($so['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="<?= $isAdmin ? 'col-md-8' : 'col-12' ?>">
            <label class="form-label fw-medium">Catatan Penawaran</label>
            <textarea name="catatan" rows="2" class="form-control" placeholder="Syarat pembayaran, masa berlaku penawaran, dll."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-3">Simpan Penawaran</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Detail Penawaran -->
<div class="modal fade" id="modalDetailPenawaran" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Rincian Penawaran <span id="detQuoNomor" class="text-primary"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row mb-3 small">
          <div class="col-md-6"><strong>Pelanggan:</strong> <span id="detQuoPerusahaan"></span></div>
          <div class="col-md-3"><strong>Tanggal:</strong> <span id="detQuoTanggal"></span></div>
          <div class="col-md-3"><strong>Status:</strong> <span id="detQuoStatus"></span></div>
        </div>
        <div class="table-responsive border rounded-3 mb-3">
          <table class="table table-sm mb-0">
            <thead class="table-light">
              <tr>
                <th>Produk</th>
                <th class="text-end">Jumlah</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-end">Subtotal</th>
              </tr>
            </thead>
            <tbody id="detQuoItems"></tbody>
            <tfoot>
              <tr class="table-light">
                <th colspan="3" class="text-end">Total Penawaran</th>
                <th class="text-end text-primary" id="detQuoTotal"></th>
              </tr>
            </tfoot>
          </table>
        </div>
        <div class="small text-muted"><strong>Catatan:</strong> <span id="detQuoCatatan"></span></div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Konversi ke Pesanan -->
<div class="modal fade" id="modalKonversiPesanan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="convert_order">
      <input type="hidden" name="id" id="convQuoId">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Konversi ke Pesanan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info small rounded-3">
          Membuat pesanan dari penawaran <strong id="convQuoNomor"></strong> untuk <strong id="convQuoPerusahaan"></strong>
          senilai <strong id="convQuoTotal"></strong>.
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Target Deadline Produksi &amp; Pengiriman <span class="text-danger">*</span></label>
          <input type="date" name="deadline" class="form-control" value="<?= e(date('Y-m-d', strtotime('+14 days'))) ?>" required>
        </div>
        <div class="mb-0">
          <label class="form-label fw-medium">Catatan Pesanan</label>
          <textarea name="catatan_pesanan" rows="2" class="form-control" placeholder="Instruksi pengiriman atau pengemasan..."></textarea>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-success rounded-3">Buat Pesanan Sekarang</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  const tbody = document.getElementById('bodyItemPenawaran');
  const addBtn = document.getElementById('btnTambahBarisProduk');
  const grandTotalEl = document.getElementById('grandTotalText');

  function hitungTotal() {
    let total = 0;
    tbody.querySelectorAll('.item-row').forEach(function (row) {
      const qty = parseFloat(row.querySelector('.inp-jumlah').value || '0');
      const hrg = parseFloat(row.querySelector('.inp-harga').value || '0');
      const sub = qty * hrg;
      total += sub;
      row.querySelector('.subtotal-text').textContent = formatRupiahJS(sub);
    });
    grandTotalEl.textContent = formatRupiahJS(total);
  }

  function bindRowEvents(row) {
    const sel = row.querySelector('.sel-produk');
    const qty = row.querySelector('.inp-jumlah');
    const hrg = row.querySelector('.inp-harga');
    const del = row.querySelector('.btn-hapus-baris');

    sel.addEventListener('change', function () {
      const opt = sel.options[sel.selectedIndex];
      const defaultHarga = parseFloat(opt.dataset.harga || '0');
      if (defaultHarga > 0) {
        hrg.value = defaultHarga;
      }
      hitungTotal();
    });
    qty.addEventListener('input', hitungTotal);
    hrg.addEventListener('input', hitungTotal);
    del.addEventListener('click', function () {
      if (tbody.querySelectorAll('.item-row').length > 1) {
        row.remove();
        hitungTotal();
      }
    });
  }

  if (tbody) {
    tbody.querySelectorAll('.item-row').forEach(bindRowEvents);
  }

  if (addBtn && tbody) {
    addBtn.addEventListener('click', function () {
      const firstRow = tbody.querySelector('.item-row');
      const clone = firstRow.cloneNode(true);
      clone.querySelector('.sel-produk').selectedIndex = 0;
      clone.querySelector('.inp-jumlah').value = 1000;
      clone.querySelector('.inp-harga').value = 0;
      clone.querySelector('.subtotal-text').textContent = 'Rp 0';
      tbody.appendChild(clone);
      bindRowEvents(clone);
    });
  }

  // Modal Detail Penawaran
  document.querySelectorAll('.btn-detail-quo').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('detQuoNomor').textContent = btn.dataset.nomor;
      document.getElementById('detQuoPerusahaan').textContent = btn.dataset.perusahaan;
      document.getElementById('detQuoTanggal').textContent = btn.dataset.tanggal;
      document.getElementById('detQuoStatus').textContent = btn.dataset.status;
      document.getElementById('detQuoTotal').textContent = btn.dataset.total;
      document.getElementById('detQuoCatatan').textContent = btn.dataset.catatan;

      const items = JSON.parse(btn.dataset.items || '[]');
      const detBody = document.getElementById('detQuoItems');
      detBody.innerHTML = '';
      items.forEach(function (it) {
        const tr = document.createElement('tr');
        tr.innerHTML =
          '<td></td>' +
          '<td class="text-end"></td>' +
          '<td class="text-end"></td>' +
          '<td class="text-end fw-semibold"></td>';
        tr.children[0].textContent = it.kode_produk + ' — ' + it.nama_produk;
        tr.children[1].textContent = Number(it.jumlah).toLocaleString('id-ID') + ' pcs';
        tr.children[2].textContent = formatRupiahJS(it.harga_satuan);
        tr.children[3].textContent = formatRupiahJS(it.subtotal);
        detBody.appendChild(tr);
      });
    });
  });

  // Modal Konversi Pesanan
  document.querySelectorAll('.btn-convert-quo').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('convQuoId').value = btn.dataset.id;
      document.getElementById('convQuoNomor').textContent = btn.dataset.nomor;
      document.getElementById('convQuoPerusahaan').textContent = btn.dataset.perusahaan;
      document.getElementById('convQuoTotal').textContent = btn.dataset.total;
    });
  });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
