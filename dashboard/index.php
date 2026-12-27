<?php
/**
 * Dashboard PackCRM
 * Anggota 2: UI/UX, CSS, JavaScript, sidebar, dan dashboard
 * Menampilkan statistik aktual dari database (scoped per role Admin/Sales).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

$user = current_user();
$isAdmin = is_admin();
$salesFilterSql = $isAdmin ? '' : ' AND sales_id = :sales_id ';
$salesParams = $isAdmin ? [] : [':sales_id' => $user['id']];

// 1. Total Pelanggan
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pelanggan WHERE 1=1 {$salesFilterSql}");
$stmt->execute($salesParams);
$totalPelanggan = (int) $stmt->fetchColumn();

// 2. Total Lead Aktif (New, Contacted, Qualified)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM `lead` WHERE status_pipeline IN ('New', 'Contacted', 'Qualified') {$salesFilterSql}");
$stmt->execute($salesParams);
$totalLeadAktif = (int) $stmt->fetchColumn();

// 3. Total Penawaran
$stmt = $pdo->prepare("SELECT COUNT(*) FROM penawaran WHERE 1=1 {$salesFilterSql}");
$stmt->execute($salesParams);
$totalPenawaran = (int) $stmt->fetchColumn();

// 4. Total Pesanan
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE 1=1 {$salesFilterSql}");
$stmt->execute($salesParams);
$totalPesanan = (int) $stmt->fetchColumn();

// 5. Pesanan dalam Produksi
$sqlProd = "SELECT COUNT(*) FROM produksi pr
            INNER JOIN pesanan p ON p.id = pr.pesanan_id
            WHERE pr.status_produksi <> 'Selesai' AND p.status <> 'Dibatalkan'";
if (!$isAdmin) {
    $sqlProd .= " AND p.sales_id = :sales_id";
}
$stmt = $pdo->prepare($sqlProd);
$stmt->execute($salesParams);
$pesananProduksi = (int) $stmt->fetchColumn();

// 6. Lead Berhasil (Won) & Gagal (Lost)
$stmt = $pdo->prepare("SELECT
    SUM(CASE WHEN status_pipeline = 'Won' THEN 1 ELSE 0 END) AS won_count,
    SUM(CASE WHEN status_pipeline = 'Lost' THEN 1 ELSE 0 END) AS lost_count
    FROM `lead` WHERE 1=1 {$salesFilterSql}");
$stmt->execute($salesParams);
$leadOutcome = $stmt->fetch();
$leadWon = (int) ($leadOutcome['won_count'] ?? 0);
$leadLost = (int) ($leadOutcome['lost_count'] ?? 0);

// 7. Total Nilai Penjualan (pesanan tidak dibatalkan)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) FROM pesanan WHERE status <> 'Dibatalkan' {$salesFilterSql}");
$stmt->execute($salesParams);
$totalPenjualan = (float) $stmt->fetchColumn();

// 8. Data Grafik Penjualan Bulanan (6-12 bulan terakhir dari tabel pesanan)
$sqlMonthly = "SELECT DATE_FORMAT(tanggal_pemesanan, '%Y-%m') AS bulan,
                      COALESCE(SUM(total_harga), 0) AS total
               FROM pesanan
               WHERE status <> 'Dibatalkan' {$salesFilterSql}
               GROUP BY DATE_FORMAT(tanggal_pemesanan, '%Y-%m')
               ORDER BY bulan ASC
               LIMIT 12";
$stmt = $pdo->prepare($sqlMonthly);
$stmt->execute($salesParams);
$monthlyRows = $stmt->fetchAll();

$bulanIndo = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
];
$chartMonthlyLabels = [];
$chartMonthlyValues = [];
foreach ($monthlyRows as $r) {
    [$yr, $mo] = explode('-', $r['bulan']);
    $chartMonthlyLabels[] = ($bulanIndo[$mo] ?? $mo) . ' ' . $yr;
    $chartMonthlyValues[] = (float) $r['total'];
}

// 9. Data Grafik Sales Pipeline
$pipelineStages = ['New', 'Contacted', 'Qualified', 'Won', 'Lost'];
$pipelineCounts = array_fill_keys($pipelineStages, 0);
$stmt = $pdo->prepare("SELECT status_pipeline, COUNT(*) AS jml FROM `lead` WHERE 1=1 {$salesFilterSql} GROUP BY status_pipeline");
$stmt->execute($salesParams);
foreach ($stmt->fetchAll() as $row) {
    if (isset($pipelineCounts[$row['status_pipeline']])) {
        $pipelineCounts[$row['status_pipeline']] = (int) $row['jml'];
    }
}

// 10. Aktivitas Terbaru (riwayat komunikasi + pesanan terbaru)
$sqlAktivitas = "SELECT k.tanggal_komunikasi AS waktu,
                        k.jenis_komunikasi AS jenis,
                        k.hasil AS ringkasan,
                        pl.nama_perusahaan,
                        u.nama AS nama_sales
                 FROM komunikasi k
                 INNER JOIN pelanggan pl ON pl.id = k.pelanggan_id
                 INNER JOIN users u ON u.id = k.sales_id
                 WHERE 1=1 " . ($isAdmin ? '' : ' AND k.sales_id = :sales_id ') . "
                 ORDER BY k.tanggal_komunikasi DESC
                 LIMIT 6";
$stmt = $pdo->prepare($sqlAktivitas);
$stmt->execute($salesParams);
$aktivitasTerbaru = $stmt->fetchAll();

// 11. Jadwal Follow-Up Pelanggan (Terjadwal)
$sqlFollowup = "SELECT k.id, k.jadwal_followup, k.jenis_komunikasi, k.catatan,
                       pl.nama_pelanggan, pl.nama_perusahaan, pl.no_whatsapp,
                       l.judul_lead, u.nama AS nama_sales
                FROM komunikasi k
                INNER JOIN pelanggan pl ON pl.id = k.pelanggan_id
                LEFT JOIN `lead` l ON l.id = k.lead_id
                INNER JOIN users u ON u.id = k.sales_id
                WHERE k.jadwal_followup IS NOT NULL
                  AND k.status_followup = 'Terjadwal' " . ($isAdmin ? '' : ' AND k.sales_id = :sales_id ') . "
                ORDER BY k.jadwal_followup ASC
                LIMIT 6";
$stmt = $pdo->prepare($sqlFollowup);
$stmt->execute($salesParams);
$jadwalFollowup = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$useChartJs = true;
include __DIR__ . '/../includes/header.php';
?>

<!-- Ringkasan Statistik Utama -->
<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex justify-content-between align-items-start">
      <div>
        <div class="stat-label">Total Nilai Penjualan</div>
        <div class="stat-value text-primary" style="font-size: 1.3rem;"><?= e(format_rupiah($totalPenjualan)) ?></div>
        <div class="stat-sub">Dari <?= e($totalPesanan) ?> pesanan aktif</div>
      </div>
      <div class="stat-icon bg-primary bg-opacity-10 text-primary">
        <i class="bi bi-cash-stack"></i>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex justify-content-between align-items-start">
      <div>
        <div class="stat-label">Total Pelanggan</div>
        <div class="stat-value"><?= e($totalPelanggan) ?></div>
        <div class="stat-sub"><?= $isAdmin ? 'Seluruh akun terdaftar' : 'Pelanggan ditugaskan' ?></div>
      </div>
      <div class="stat-icon bg-success bg-opacity-10 text-success">
        <i class="bi bi-people-fill"></i>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex justify-content-between align-items-start">
      <div>
        <div class="stat-label">Lead Aktif</div>
        <div class="stat-value"><?= e($totalLeadAktif) ?></div>
        <div class="stat-sub">
          <span class="text-success fw-semibold"><?= e($leadWon) ?> Berhasil</span> &middot;
          <span class="text-danger fw-semibold"><?= e($leadLost) ?> Gagal</span>
        </div>
      </div>
      <div class="stat-icon bg-warning bg-opacity-10 text-warning">
        <i class="bi bi-funnel-fill"></i>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex justify-content-between align-items-start">
      <div>
        <div class="stat-label">Penawaran &amp; Produksi</div>
        <div class="stat-value"><?= e($totalPenawaran) ?> <span class="fs-6 fw-normal text-muted">Quo</span></div>
        <div class="stat-sub"><?= e($pesananProduksi) ?> pesanan dalam produksi</div>
      </div>
      <div class="stat-icon bg-info bg-opacity-10 text-info">
        <i class="bi bi-gear-wide-connected"></i>
      </div>
    </div>
  </div>
</div>

<!-- Baris Grafik Chart.js -->
<div class="row g-4 mb-4">
  <div class="col-12 col-lg-8">
    <div class="crm-card h-100">
      <div class="crm-card-header">
        <div>
          <h2 class="crm-card-title">Grafik Penjualan Bulanan</h2>
          <small class="text-muted">Akumulasi nilai pesanan berdasarkan tanggal pemesanan</small>
        </div>
        <a href="../pesanan/index.php" class="btn btn-sm btn-outline-primary rounded-3">Lihat Pesanan</a>
      </div>
      <div class="p-3" style="height: 310px;">
        <canvas id="monthlySalesChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-4">
    <div class="crm-card h-100">
      <div class="crm-card-header">
        <div>
          <h2 class="crm-card-title">Sales Pipeline</h2>
          <small class="text-muted">Distribusi status peluang lead</small>
        </div>
        <a href="../lead/index.php" class="btn btn-sm btn-outline-primary rounded-3">Pipeline</a>
      </div>
      <div class="p-3 d-flex align-items-center justify-content-center" style="height: 310px;">
        <canvas id="pipelineChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Aktivitas Terbaru & Jadwal Follow-up -->
<div class="row g-4">
  <div class="col-12 col-lg-6">
    <div class="crm-card h-100">
      <div class="crm-card-header">
        <h2 class="crm-card-title"><i class="bi bi-clock-history text-primary me-2"></i>Aktivitas Terbaru</h2>
        <a href="../komunikasi/index.php" class="btn btn-sm btn-light border rounded-3">Semua Follow Up</a>
      </div>
      <div class="table-responsive">
        <table class="table table-crm">
          <thead>
            <tr>
              <th>Perusahaan</th>
              <th>Jenis Follow Up</th>
              <th>Ringkasan Hasil</th>
              <th>Waktu</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($aktivitasTerbaru)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada aktivitas follow up.</td></tr>
            <?php else: ?>
              <?php foreach ($aktivitasTerbaru as $akt): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= e($akt['nama_perusahaan']) ?></div>
                    <small class="text-muted"><?= e($akt['nama_sales']) ?></small>
                  </td>
                  <td><span class="badge-soft badge-soft-info"><?= e($akt['jenis']) ?></span></td>
                  <td><?= e($akt['ringkasan']) ?></td>
                  <td class="text-nowrap text-muted small"><?= e(format_datetime($akt['waktu'])) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-6">
    <div class="crm-card h-100">
      <div class="crm-card-header">
        <h2 class="crm-card-title"><i class="bi bi-calendar-check text-warning me-2"></i>Jadwal Follow-Up Pelanggan</h2>
        <a href="../komunikasi/index.php" class="btn btn-sm btn-light border rounded-3">Kelola Follow-Up</a>
      </div>
      <div class="table-responsive">
        <table class="table table-crm">
          <thead>
            <tr>
              <th>Pelanggan</th>
              <th>Jadwal</th>
              <th>Jenis Follow Up</th>
              <th>Sales</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($jadwalFollowup)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada jadwal follow-up yang tertunda.</td></tr>
            <?php else: ?>
              <?php foreach ($jadwalFollowup as $fu): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= e($fu['nama_perusahaan']) ?></div>
                    <small class="text-muted"><?= e($fu['nama_pelanggan']) ?> &middot; <?= e($fu['judul_lead'] ?? 'Umum') ?></small>
                  </td>
                  <td class="text-nowrap">
                    <span class="badge-soft badge-soft-warning">
                      <i class="bi bi-alarm"></i> <?= e(format_datetime($fu['jadwal_followup'])) ?>
                    </span>
                  </td>
                  <td><?= e($fu['jenis_komunikasi']) ?></td>
                  <td class="small"><?= e($fu['nama_sales']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const monthlyLabels = <?= json_encode($chartMonthlyLabels, JSON_UNESCAPED_UNICODE) ?>;
  const monthlyValues = <?= json_encode($chartMonthlyValues) ?>;

  const salesCtx = document.getElementById('monthlySalesChart');
  if (salesCtx) {
    new Chart(salesCtx, {
      type: 'bar',
      data: {
        labels: monthlyLabels.length ? monthlyLabels : ['Belum ada data'],
        datasets: [{
          label: 'Nilai Penjualan (Rp)',
          data: monthlyValues.length ? monthlyValues : [0],
          backgroundColor: 'rgba(37, 99, 235, 0.85)',
          borderColor: '#1d4ed8',
          borderWidth: 1,
          borderRadius: 8,
          maxBarThickness: 46
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (ctx) {
                return 'Rp ' + Number(ctx.raw).toLocaleString('id-ID');
              }
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: function (value) {
                return 'Rp ' + (value / 1000000).toFixed(1) + ' Jt';
              }
            },
            grid: { color: '#f1f5f9' }
          },
          x: {
            grid: { display: false }
          }
        }
      }
    });
  }

  const pipelineCtx = document.getElementById('pipelineChart');
  if (pipelineCtx) {
    new Chart(pipelineCtx, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_keys($pipelineCounts)) ?>,
        datasets: [{
          data: <?= json_encode(array_values($pipelineCounts)) ?>,
          backgroundColor: ['#94a3b8', '#0ea5e9', '#2563eb', '#16a34a', '#ef4444'],
          borderWidth: 2,
          borderColor: '#ffffff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              usePointStyle: true,
              padding: 14,
              font: { size: 12 }
            }
          }
        }
      }
    });
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
