<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

// Statistik real dari database khusus tenant ini
$stmtTotalProduk = $pdo->prepare('SELECT COUNT(*) FROM produk WHERE tenant_id = ?');
$stmtTotalProduk->execute([$tenantId]);
$totalProduk = (int)$stmtTotalProduk->fetchColumn();

$stmtMasuk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE tenant_id = ? AND status IN ('Menunggu Pembayaran', 'Menunggu Konfirmasi')");
$stmtMasuk->execute([$tenantId]);
$pesananMasuk = (int)$stmtMasuk->fetchColumn();

$stmtProses = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE tenant_id = ? AND status IN ('Diproses', 'Siap Diambil')");
$stmtProses->execute([$tenantId]);
$pesananDiproses = (int)$stmtProses->fetchColumn();

$stmtSelesai = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE tenant_id = ? AND status = 'Selesai'");
$stmtSelesai->execute([$tenantId]);
$pesananSelesai = (int)$stmtSelesai->fetchColumn();

$stmtPendapatan = $pdo->prepare(
    "SELECT COALESCE(SUM(o.total_harga), 0)
     FROM orders o
     INNER JOIN payment p ON p.order_id = o.id
     WHERE o.tenant_id = ? AND o.status != 'Dibatalkan' AND p.status_pembayaran = 'Berhasil'"
);
$stmtPendapatan->execute([$tenantId]);
$totalPendapatan = (float)$stmtPendapatan->fetchColumn();

// Pesanan terbaru milik tenant ini
$stmtRecent = $pdo->prepare(
    "SELECT o.*, u.nama AS nama_customer, p.metode_pembayaran, p.status_pembayaran
     FROM orders o
     INNER JOIN customers c ON o.customer_id = c.id
     INNER JOIN users u ON c.users_id = u.id
     LEFT JOIN payment p ON p.order_id = o.id
     WHERE o.tenant_id = ?
     ORDER BY o.tanggal_pemesanan DESC
     LIMIT 6"
);
$stmtRecent->execute([$tenantId]);
$recentOrders = $stmtRecent->fetchAll();

// Data grafik penjualan per tanggal (7 hari terakhir yang ada transaksi / harian)
$stmtChart = $pdo->prepare(
    "SELECT DATE(tanggal_pemesanan) AS tgl, COALESCE(SUM(total_harga), 0) AS total
     FROM orders
     WHERE tenant_id = ? AND status != 'Dibatalkan'
     GROUP BY DATE(tanggal_pemesanan)
     ORDER BY tgl ASC
     LIMIT 10"
);
$stmtChart->execute([$tenantId]);
$chartRows = $stmtChart->fetchAll();
$chartLabels = array_map(fn($r) => format_tanggal($r['tgl']), $chartRows);
$chartValues = array_map(fn($r) => (float)$r['total'], $chartRows);

$pageTitle  = 'Dashboard Toko - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'dashboard';
$useChart   = true;
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<?php if ($tenantProfile['status'] !== 'aktif'): ?>
  <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>Toko Anda saat ini berstatus Nonaktif.</strong> Produk Anda tidak tampil di katalog publik. Hubungi Administrator untuk mengaktifkan kembali toko.
  </div>
<?php endif; ?>

<div class="row g-3 g-md-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="text-muted small mb-1">Total Produk</div>
          <div class="h3 fw-bold mb-0"><?= $totalProduk ?></div>
        </div>
        <span class="stat-icon bg-primary-soft"><i class="bi bi-cup-hot-fill"></i></span>
      </div>
      <div class="small text-muted mt-2"><a href="<?= e(url('tenant/produk.php')) ?>" class="text-decoration-none text-primary-brand">Kelola menu &rarr;</a></div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="text-muted small mb-1">Pesanan Masuk</div>
          <div class="h3 fw-bold mb-0"><?= $pesananMasuk ?></div>
        </div>
        <span class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-bell-fill"></i></span>
      </div>
      <div class="small text-muted mt-2">Menunggu pembayaran / konfirmasi</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="text-muted small mb-1">Diproses / Siap Ambil</div>
          <div class="h3 fw-bold mb-0"><?= $pesananDiproses ?></div>
        </div>
        <span class="stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-fire"></i></span>
      </div>
      <div class="small text-muted mt-2">Selesai: <strong><?= $pesananSelesai ?></strong> pesanan</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="text-muted small mb-1">Total Pendapatan</div>
          <div class="h4 fw-bold mb-0 text-success"><?= e(format_rupiah($totalPendapatan)) ?></div>
        </div>
        <span class="stat-icon bg-success-subtle text-success-emphasis"><i class="bi bi-cash-stack"></i></span>
      </div>
      <div class="small text-muted mt-2">Pembayaran terverifikasi</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-5">
    <div class="card-modern p-4 h-100">
      <h5 class="fw-bold mb-3">Grafik Penjualan Toko</h5>
      <?php if (empty($chartLabels)): ?>
        <div class="text-center text-muted py-5">Belum ada data transaksi untuk grafik.</div>
      <?php else: ?>
        <canvas id="tenantSalesChart" height="220"></canvas>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-xl-7">
    <div class="card-modern p-3 p-md-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Pesanan Terbaru</h5>
        <a href="<?= e(url('tenant/pesanan.php')) ?>" class="btn btn-sm btn-outline-primary">Semua Pesanan</a>
      </div>
      <div class="table-responsive table-responsive-lg-clean">
        <table class="table table-modern table-compact table-fixed-desktop mb-0">
          <colgroup>
            <col style="width: 26%;">
            <col style="width: 19%;">
            <col style="width: 17%;">
            <col style="width: 15%;">
            <col style="width: 14%;">
            <col style="width: 9%;">
          </colgroup>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Pelanggan</th>
              <th>Jadwal Ambil</th>
              <th class="text-end">Total</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentOrders)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pesanan masuk.</td></tr>
            <?php else: ?>
              <?php foreach ($recentOrders as $ord): ?>
                <tr>
                  <td>
                    <div class="fw-bold text-dark cell-nowrap" style="font-size: 0.78rem;"><?= e($ord['order_kode']) ?></div>
                    <div class="text-muted cell-nowrap" style="font-size: 0.72rem;"><?= e(format_tanggal($ord['tanggal_pemesanan'])) ?></div>
                  </td>
                  <td><span class="cell-truncate" title="<?= e($ord['nama_customer']) ?>"><?= e($ord['nama_customer']) ?></span></td>
                  <td class="cell-nowrap">
                    <div><?= e(format_tanggal($ord['tanggal_mengambil'])) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;"><?= e(format_waktu($ord['jam_mengambil'])) ?></div>
                  </td>
                  <td class="text-end"><span class="cell-nowrap fw-semibold"><?= e(format_rupiah($ord['total_harga'])) ?></span></td>
                  <td><?= order_status_badge($ord['status']) ?></td>
                  <td class="text-end">
                    <a href="<?= e(url('tenant/detail_pesanan.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-light border">Detail</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($chartLabels)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const ctx = document.getElementById('tenantSalesChart');
  if (ctx && typeof Chart !== 'undefined') {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
          label: 'Penjualan (Rp)',
          data: <?= json_encode($chartValues) ?>,
          backgroundColor: 'rgba(217, 78, 31, 0.85)',
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
