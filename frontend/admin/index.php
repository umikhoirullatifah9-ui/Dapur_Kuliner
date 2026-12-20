<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

// KPI Sistem dari database
$totalTenant   = (int)$pdo->query('SELECT COUNT(*) FROM tenants')->fetchColumn();
$tenantAktif   = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE status = 'aktif'")->fetchColumn();
$totalCustomer = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalProduk   = (int)$pdo->query('SELECT COUNT(*) FROM produk')->fetchColumn();
$totalPesanan  = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalTransaksi = (float)$pdo->query(
    "SELECT COALESCE(SUM(o.total_harga), 0)
     FROM orders o
     INNER JOIN payment p ON p.order_id = o.id
     WHERE o.status != 'Dibatalkan' AND p.status_pembayaran = 'Berhasil'"
)->fetchColumn();

// Grafik transaksi harian
$chartRows = $pdo->query(
    "SELECT DATE(tanggal_pemesanan) AS tgl,
            COUNT(*) AS jml_order,
            COALESCE(SUM(CASE WHEN status != 'Dibatalkan' THEN total_harga ELSE 0 END), 0) AS total_omzet
     FROM orders
     GROUP BY DATE(tanggal_pemesanan)
     ORDER BY tgl ASC
     LIMIT 10"
)->fetchAll();
$chartLabels = array_map(fn($r) => format_tanggal($r['tgl']), $chartRows);
$chartTotals = array_map(fn($r) => (float)$r['total_omzet'], $chartRows);

// Grafik pendapatan per tenant
$tenantChartRows = $pdo->query(
    "SELECT t.store_name,
            COALESCE(SUM(CASE WHEN o.status != 'Dibatalkan' AND p.status_pembayaran = 'Berhasil' THEN o.total_harga ELSE 0 END), 0) AS omzet
     FROM tenants t
     LEFT JOIN orders o ON o.tenant_id = t.id
     LEFT JOIN payment p ON p.order_id = o.id
     GROUP BY t.id, t.store_name
     ORDER BY omzet DESC"
)->fetchAll();
$tenantLabels = array_column($tenantChartRows, 'store_name');
$tenantOmzet  = array_map(fn($r) => (float)$r['omzet'], $tenantChartRows);

// Pesanan terbaru seluruh tenant
$recentOrders = $pdo->query(
    "SELECT o.*, t.store_name, u.nama AS nama_customer, p.status_pembayaran
     FROM orders o
     INNER JOIN tenants t ON o.tenant_id = t.id
     INNER JOIN customers c ON o.customer_id = c.id
     INNER JOIN users u ON c.users_id = u.id
     LEFT JOIN payment p ON p.order_id = o.id
     ORDER BY o.tanggal_pemesanan DESC
     LIMIT 6"
)->fetchAll();

// Aktivitas tenant
$tenantActivities = $pdo->query(
    "SELECT t.id, t.store_name, t.status,
            COUNT(DISTINCT p.id) AS total_produk,
            COUNT(DISTINCT o.id) AS total_order,
            COALESCE(SUM(CASE WHEN o.status != 'Dibatalkan' THEN o.total_harga ELSE 0 END), 0) AS nilai_order
     FROM tenants t
     LEFT JOIN produk p ON p.tenant_id = t.id
     LEFT JOIN orders o ON o.tenant_id = t.id
     GROUP BY t.id, t.store_name, t.status
     ORDER BY total_order DESC"
)->fetchAll();

$pageTitle  = 'Dashboard Admin';
$layoutType = 'admin';
$activeMenu = 'dashboard';
$useChart   = true;
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="row g-3 g-md-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted mb-1">Total Tenant</div>
          <div class="h3 fw-bold mb-0"><?= $totalTenant ?></div>
        </div>
        <span class="stat-icon bg-primary-soft"><i class="bi bi-shop"></i></span>
      </div>
      <div class="small text-muted mt-2"><?= $tenantAktif ?> aktif beroperasi</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted mb-1">Total Pelanggan</div>
          <div class="h3 fw-bold mb-0"><?= $totalCustomer ?></div>
        </div>
        <span class="stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-people-fill"></i></span>
      </div>
      <div class="small text-muted mt-2">Terdaftar di sistem</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted mb-1">Total Produk</div>
          <div class="h3 fw-bold mb-0"><?= $totalProduk ?></div>
        </div>
        <span class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-box-seam-fill"></i></span>
      </div>
      <div class="small text-muted mt-2"><?= $totalPesanan ?> total pesanan</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted mb-1">Total Transaksi Berhasil</div>
          <div class="h4 fw-bold mb-0 text-success"><?= e(format_rupiah($totalTransaksi)) ?></div>
        </div>
        <span class="stat-icon bg-success-subtle text-success-emphasis"><i class="bi bi-currency-dollar"></i></span>
      </div>
      <div class="small text-muted mt-2"><a href="<?= e(url('admin/laporan.php')) ?>" class="text-decoration-none text-primary-brand">Buka laporan &rarr;</a></div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="card-modern p-4 h-100">
      <h5 class="fw-bold mb-3">Grafik Transaksi Harian</h5>
      <canvas id="adminTxChart" height="140"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-modern p-4 h-100">
      <h5 class="fw-bold mb-3">Kontribusi Pendapatan Per Tenant</h5>
      <canvas id="adminTenantChart" height="190"></canvas>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-7">
    <div class="card-modern p-3 p-md-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Pesanan Terbaru Lintas Tenant</h5>
        <a href="<?= e(url('admin/pesanan.php')) ?>" class="btn btn-sm btn-outline-primary">Semua Pesanan</a>
      </div>
      <div class="table-responsive table-responsive-lg-clean">
        <table class="table table-modern table-compact table-fixed-desktop mb-0">
          <colgroup>
            <col style="width: 28%;">
            <col style="width: 20%;">
            <col style="width: 17%;">
            <col style="width: 15%;">
            <col style="width: 20%;">
          </colgroup>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Toko</th>
              <th>Pelanggan</th>
              <th class="text-end">Total</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ord): ?>
              <tr>
                <td>
                  <div class="fw-bold text-dark cell-nowrap" style="font-size: 0.78rem;"><?= e($ord['order_kode']) ?></div>
                  <div class="text-muted cell-nowrap" style="font-size: 0.72rem;"><?= e(format_tanggal($ord['tanggal_pemesanan'])) ?></div>
                </td>
                <td><span class="cell-truncate fw-medium" title="<?= e($ord['store_name']) ?>"><?= e($ord['store_name']) ?></span></td>
                <td><span class="cell-truncate text-secondary" title="<?= e($ord['nama_customer']) ?>"><?= e($ord['nama_customer']) ?></span></td>
                <td class="text-end"><span class="cell-nowrap fw-semibold"><?= e(format_rupiah($ord['total_harga'])) ?></span></td>
                <td><?= order_status_badge($ord['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="card-modern p-3 p-md-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Aktivitas Tenant</h5>
        <a href="<?= e(url('admin/tenants.php')) ?>" class="btn btn-sm btn-outline-primary">Kelola Tenant</a>
      </div>
      <div class="table-responsive table-responsive-lg-clean">
        <table class="table table-modern table-compact table-rekap-desktop mb-0">
          <colgroup>
            <col style="width: 44%;">
            <col style="width: 16%;">
            <col style="width: 16%;">
            <col style="width: 24%;">
          </colgroup>
          <thead>
            <tr>
              <th>Toko</th>
              <th class="text-center">Menu</th>
              <th class="text-center">Order</th>
              <th class="text-end">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tenantActivities as $ta): ?>
              <tr>
                <td>
                  <a href="<?= e(url('admin/tenants.php?detail=' . (int)$ta['id'])) ?>" class="cell-truncate fw-semibold text-decoration-none text-dark" title="<?= e($ta['store_name']) ?>">
                    <?= e($ta['store_name']) ?>
                  </a>
                </td>
                <td class="text-center fw-medium"><?= (int)$ta['total_produk'] ?></td>
                <td class="text-center fw-medium"><?= (int)$ta['total_order'] ?></td>
                <td class="text-end"><?= tenant_status_badge($ta['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;

  const ctx1 = document.getElementById('adminTxChart');
  if (ctx1) {
    new Chart(ctx1, {
      type: 'line',
      data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
          label: 'Total Transaksi (Rp)',
          data: <?= json_encode($chartTotals) ?>,
          borderColor: '#D94E1F',
          backgroundColor: 'rgba(217, 78, 31, 0.12)',
          tension: 0.35,
          fill: true
        }]
      },
      options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
  }

  const ctx2 = document.getElementById('adminTenantChart');
  if (ctx2) {
    new Chart(ctx2, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($tenantLabels) ?>,
        datasets: [{
          data: <?= json_encode($tenantOmzet) ?>,
          backgroundColor: ['#D94E1F', '#F59E0B', '#0EA5E9', '#10B981', '#6366F1']
        }]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
