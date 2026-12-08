<?php
/**
 * Modul Produk Pengemasan PackCRM
 * Anggota 3: CRUD pelanggan dan produk
 * Admin: CRUD penuh. Sales: Lihat katalog produk.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$isAdmin = is_admin();
$kategoriPilihan = [
    'Standing Pouch',
    'Paper Bag',
    'Paper Cup',
    'Food Box',
    'Kardus',
    'Vacuum Bag',
    'Custom Box',
];

// Proses POST (Tambah, Edit, Hapus) — Khusus Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$isAdmin) {
        set_flash('danger', 'Hanya Admin yang dapat menambah, mengubah, atau menghapus data produk.');
        header('Location: index.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id            = (int) ($_POST['id'] ?? 0);
        $kodeProduk    = strtoupper(trim($_POST['kode_produk'] ?? ''));
        $namaProduk    = trim($_POST['nama_produk'] ?? '');
        $kategori      = trim($_POST['kategori'] ?? '');
        $bahan         = trim($_POST['bahan'] ?? '');
        $ukuran        = trim($_POST['ukuran'] ?? '');
        $hargaSatuan   = (float) ($_POST['harga_satuan'] ?? 0);
        $minPemesanan  = (int) ($_POST['min_pemesanan'] ?? 0);
        $deskripsi     = trim($_POST['deskripsi'] ?? '');

        if ($kodeProduk === '' || $namaProduk === '' || $kategori === '' || $bahan === '' || $ukuran === '') {
            set_flash('danger', 'Kode, nama, kategori, bahan, dan ukuran produk wajib diisi.');
            header('Location: index.php');
            exit;
        }
        if ($hargaSatuan <= 0 || $minPemesanan <= 0) {
            set_flash('danger', 'Harga satuan dan minimum pemesanan harus lebih dari 0.');
            header('Location: index.php');
            exit;
        }

        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    "INSERT INTO produk (kode_produk, nama_produk, kategori, bahan, ukuran, harga_satuan, min_pemesanan, deskripsi)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$kodeProduk, $namaProduk, $kategori, $bahan, $ukuran, $hargaSatuan, $minPemesanan, $deskripsi]);
                set_flash('success', 'Produk baru berhasil ditambahkan.');
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE produk
                     SET kode_produk = ?, nama_produk = ?, kategori = ?, bahan = ?, ukuran = ?,
                         harga_satuan = ?, min_pemesanan = ?, deskripsi = ?
                     WHERE id = ?"
                );
                $stmt->execute([$kodeProduk, $namaProduk, $kategori, $bahan, $ukuran, $hargaSatuan, $minPemesanan, $deskripsi, $id]);
                set_flash('success', 'Data produk berhasil diperbarui.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal menyimpan produk. Pastikan kode produk belum digunakan.');
        }

        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM produk WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Produk berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash('danger', 'Produk tidak dapat dihapus karena masih dipakai pada data penawaran.');
        }
        header('Location: index.php');
        exit;
    }
}

// Filter & Pencarian
$keyword = trim($_GET['q'] ?? '');
$kategoriFilter = trim($_GET['kategori'] ?? '');

$sql = "SELECT * FROM produk WHERE 1=1";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (kode_produk LIKE ? OR nama_produk LIKE ? OR bahan LIKE ? OR ukuran LIKE ?)";
    $like = '%' . $keyword . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($kategoriFilter !== '') {
    $sql .= " AND kategori = ?";
    $params[] = $kategoriFilter;
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produkList = $stmt->fetchAll();

// Generate kode produk otomatis untuk modal tambah
$nextKode = 'PKM-' . str_pad((string) (((int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM produk')->fetchColumn()) + 1), 3, '0', STR_PAD_LEFT);

$pageTitle = 'Produk Pengemasan';
$activeMenu = 'produk';
include __DIR__ . '/../includes/header.php';
?>

<div class="crm-card">
  <div class="crm-card-header">
    <div>
      <h2 class="crm-card-title">Katalog Produk Pengemasan</h2>
      <small class="text-muted">Daftar kemasan, spesifikasi bahan, harga satuan, dan MOQ</small>
    </div>
    <?php if ($isAdmin): ?>
      <button type="button" class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#modalTambahProduk">
        <i class="bi bi-plus-lg me-1"></i> Tambah Produk
      </button>
    <?php endif; ?>
  </div>

  <div class="p-3 border-bottom bg-light bg-opacity-50">
    <form method="GET" action="index.php" class="row g-2 align-items-center">
      <div class="col-12 col-md-5">
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="text" class="form-control" name="q" value="<?= e($keyword) ?>"
                 placeholder="Cari kode, nama produk, bahan, ukuran...">
        </div>
      </div>
      <div class="col-6 col-md-3">
        <select name="kategori" class="form-select">
          <option value="">Semua Kategori</option>
          <?php foreach ($kategoriPilihan as $kat): ?>
            <option value="<?= e($kat) ?>" <?= $kategoriFilter === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-outline-primary rounded-3">
          <i class="bi bi-funnel me-1"></i> Filter
        </button>
        <?php if ($keyword !== '' || $kategoriFilter !== ''): ?>
          <a href="index.php" class="btn btn-outline-secondary rounded-3">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-crm">
      <thead>
        <tr>
          <th>ID / Kode</th>
          <th>Nama Produk</th>
          <th>Kategori</th>
          <th>Bahan &amp; Ukuran</th>
          <th>Harga Satuan</th>
          <th>Min. Order</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($produkList)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada produk yang ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($produkList as $p): ?>
            <tr>
              <td>
                <div class="fw-semibold text-primary"><?= e($p['kode_produk']) ?></div>
                <small class="text-muted">ID #<?= (int) $p['id'] ?></small>
              </td>
              <td>
                <div class="fw-semibold"><?= e($p['nama_produk']) ?></div>
                <small class="text-muted d-inline-block text-truncate" style="max-width: 260px;">
                  <?= e($p['deskripsi'] ?: '-') ?>
                </small>
              </td>
              <td><span class="badge-soft badge-soft-primary"><?= e($p['kategori']) ?></span></td>
              <td>
                <div class="small"><?= e($p['bahan']) ?></div>
                <small class="text-muted">Ukuran: <?= e($p['ukuran']) ?></small>
              </td>
              <td class="fw-semibold text-nowrap"><?= e(format_rupiah($p['harga_satuan'])) ?></td>
              <td><?= e(number_format((int) $p['min_pemesanan'], 0, ',', '.')) ?> pcs</td>
              <td class="text-end text-nowrap">
                <button type="button"
                        class="btn btn-sm btn-light border rounded-3 btn-detail-produk"
                        data-bs-toggle="modal" data-bs-target="#modalDetailProduk"
                        data-kode="<?= e($p['kode_produk']) ?>"
                        data-nama="<?= e($p['nama_produk']) ?>"
                        data-kategori="<?= e($p['kategori']) ?>"
                        data-bahan="<?= e($p['bahan']) ?>"
                        data-ukuran="<?= e($p['ukuran']) ?>"
                        data-harga="<?= e(format_rupiah($p['harga_satuan'])) ?>"
                        data-moq="<?= e(number_format((int) $p['min_pemesanan'], 0, ',', '.')) ?> pcs"
                        data-deskripsi="<?= e($p['deskripsi'] ?: '-') ?>"
                        title="Detail Produk">
                  <i class="bi bi-eye"></i>
                </button>
                <?php if ($isAdmin): ?>
                  <button type="button"
                          class="btn btn-sm btn-outline-primary rounded-3 btn-edit-produk"
                          data-bs-toggle="modal" data-bs-target="#modalEditProduk"
                          data-id="<?= (int) $p['id'] ?>"
                          data-kode="<?= e($p['kode_produk']) ?>"
                          data-nama="<?= e($p['nama_produk']) ?>"
                          data-kategori="<?= e($p['kategori']) ?>"
                          data-bahan="<?= e($p['bahan']) ?>"
                          data-ukuran="<?= e($p['ukuran']) ?>"
                          data-harga="<?= e((float) $p['harga_satuan']) ?>"
                          data-moq="<?= (int) $p['min_pemesanan'] ?>"
                          data-deskripsi="<?= e($p['deskripsi']) ?>"
                          title="Edit Produk">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <form method="POST" action="index.php" class="d-inline"
                        onsubmit="return confirm('Hapus produk <?= e($p['nama_produk']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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

<!-- Modal Detail Produk -->
<div class="modal fade" id="modalDetailProduk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Detail Produk <span id="detProdKode" class="text-primary"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <dl class="row mb-0 small">
          <dt class="col-sm-4 text-muted">Nama Produk</dt>
          <dd class="col-sm-8 fw-semibold" id="detProdNama"></dd>
          <dt class="col-sm-4 text-muted">Kategori</dt>
          <dd class="col-sm-8" id="detProdKategori"></dd>
          <dt class="col-sm-4 text-muted">Bahan</dt>
          <dd class="col-sm-8" id="detProdBahan"></dd>
          <dt class="col-sm-4 text-muted">Ukuran</dt>
          <dd class="col-sm-8" id="detProdUkuran"></dd>
          <dt class="col-sm-4 text-muted">Harga Satuan</dt>
          <dd class="col-sm-8 fw-semibold text-primary" id="detProdHarga"></dd>
          <dt class="col-sm-4 text-muted">Min. Pemesanan</dt>
          <dd class="col-sm-8" id="detProdMoq"></dd>
          <dt class="col-sm-4 text-muted">Deskripsi</dt>
          <dd class="col-sm-8 mb-0" id="detProdDeskripsi"></dd>
        </dl>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php if ($isAdmin): ?>
<!-- Modal Tambah Produk -->
<div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Tambah Produk Pengemasan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label fw-medium">Kode Produk <span class="text-danger">*</span></label>
            <input type="text" name="kode_produk" class="form-control" value="<?= e($nextKode) ?>" required>
          </div>
          <div class="col-md-8">
            <label class="form-label fw-medium">Nama Produk <span class="text-danger">*</span></label>
            <input type="text" name="nama_produk" class="form-control" placeholder="Misal: Standing Pouch Kraft 500g" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Kategori <span class="text-danger">*</span></label>
            <select name="kategori" class="form-select" required>
              <?php foreach ($kategoriPilihan as $kat): ?>
                <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Bahan <span class="text-danger">*</span></label>
            <input type="text" name="bahan" class="form-control" placeholder="Kraft + Foil / Ivory 310gsm" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Ukuran <span class="text-danger">*</span></label>
            <input type="text" name="ukuran" class="form-control" placeholder="14 x 22 cm" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Harga Satuan (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="harga_satuan" class="form-control" min="1" step="50" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Minimum Pemesanan (pcs) <span class="text-danger">*</span></label>
            <input type="number" name="min_pemesanan" class="form-control" min="1" value="500" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Deskripsi</label>
            <textarea name="deskripsi" rows="3" class="form-control"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-3">Simpan Produk</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Produk -->
<div class="modal fade" id="modalEditProduk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="index.php" class="modal-content border-0 shadow rounded-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="editProdId">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">Edit Produk</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label fw-medium">Kode Produk</label>
            <input type="text" name="kode_produk" id="editProdKode" class="form-control" required>
          </div>
          <div class="col-md-8">
            <label class="form-label fw-medium">Nama Produk</label>
            <input type="text" name="nama_produk" id="editProdNama" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Kategori</label>
            <select name="kategori" id="editProdKategori" class="form-select" required>
              <?php foreach ($kategoriPilihan as $kat): ?>
                <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Bahan</label>
            <input type="text" name="bahan" id="editProdBahan" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Ukuran</label>
            <input type="text" name="ukuran" id="editProdUkuran" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Harga Satuan (Rp)</label>
            <input type="number" name="harga_satuan" id="editProdHarga" class="form-control" min="1" step="50" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Minimum Pemesanan (pcs)</label>
            <input type="number" name="min_pemesanan" id="editProdMoq" class="form-control" min="1" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Deskripsi</label>
            <textarea name="deskripsi" id="editProdDeskripsi" rows="3" class="form-control"></textarea>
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
<?php endif; ?>

<script>
document.querySelectorAll('.btn-detail-produk').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.getElementById('detProdKode').textContent = btn.dataset.kode;
    document.getElementById('detProdNama').textContent = btn.dataset.nama;
    document.getElementById('detProdKategori').textContent = btn.dataset.kategori;
    document.getElementById('detProdBahan').textContent = btn.dataset.bahan;
    document.getElementById('detProdUkuran').textContent = btn.dataset.ukuran;
    document.getElementById('detProdHarga').textContent = btn.dataset.harga;
    document.getElementById('detProdMoq').textContent = btn.dataset.moq;
    document.getElementById('detProdDeskripsi').textContent = btn.dataset.deskripsi;
  });
});

document.querySelectorAll('.btn-edit-produk').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.getElementById('editProdId').value = btn.dataset.id;
    document.getElementById('editProdKode').value = btn.dataset.kode;
    document.getElementById('editProdNama').value = btn.dataset.nama;
    document.getElementById('editProdKategori').value = btn.dataset.kategori;
    document.getElementById('editProdBahan').value = btn.dataset.bahan;
    document.getElementById('editProdUkuran').value = btn.dataset.ukuran;
    document.getElementById('editProdHarga').value = btn.dataset.harga;
    document.getElementById('editProdMoq').value = btn.dataset.moq;
    document.getElementById('editProdDeskripsi').value = btn.dataset.deskripsi;
  });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
