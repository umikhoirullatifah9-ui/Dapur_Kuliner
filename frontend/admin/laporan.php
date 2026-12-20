<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

$dari         = trim($_GET['dari'] ?? date('Y-m-01'));
$sampai       = trim($_GET['sampai'] ?? date('Y-m-d'));
$tenantFilter = (int)($_GET['tenant'] ?? 0);

$tenants = $pdo->query('SELECT id, store_name FROM tenants ORDER BY store_name ASC')->fetchAll();

$sql = "SELECT o.*, t.store_name, u.nama AS nama_customer, p.metode_pembayaran, p.status_pembayaran
        FROM orders o
        INNER JOIN tenants t ON o.tenant_id = t.id
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN users u ON c.users_id = u.id
        LEFT JOIN payment p ON p.order_id = o.id
        WHERE DATE(o.tanggal_pemesanan) BETWEEN ? AND ?";
$params = [$dari, $sampai];

if ($tenantFilter > 0) {
    $sql .= ' AND o.tenant_id = ?';
    $params[] = $tenantFilter;
}
$sql .= ' ORDER BY o.tanggal_pemesanan DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$totalOrderValid = 0;
$totalOmzetLunas = 0.0;
$rekapTenant     = [];

foreach ($transactions as $tx) {
    $tName = $tx['store_name'];
    if (!isset($rekapTenant[$tName])) {
        $rekapTenant[$tName] = ['orders' => 0, 'omzet' => 0.0];
    }
    if ($tx['status'] !== 'Dibatalkan') {
        $totalOrderValid++;
        $rekapTenant[$tName]['orders']++;
        if (($tx['status_pembayaran'] ?? '') === 'Berhasil') {
            $totalOmzetLunas += (float)$tx['total_harga'];
            $rekapTenant[$tName]['omzet'] += (float)$tx['total_harga'];
        }
    }
}

$pageTitle  = 'Laporan Transaksi Multi-Tenant';
$layoutType = 'admin';
$activeMenu = 'laporan';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="card-modern p-4 mb-4 no-print">
  <form method="GET" action="<?= e(url('admin/laporan.php')) ?>" class="row g-3 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-medium">Dari Tanggal</label>
      <input type="date" name="dari" value="<?= e($dari) ?>" class="form-control">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Sampai Tanggal</label>
      <input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Tenant</label>
      <select name="tenant" class="form-select">
        <option value="0">Semua Tenant</option>
        <?php foreach ($tenants as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $tenantFilter === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['store_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1">Tampilkan</button>
      <button type="button" onclick="window.print()" class="btn btn-outline-secondary" title="Cetak"><i class="bi bi-printer"></i></button>
    </div>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="small text-muted">Total Pesanan Aktif</div>
      <div class="h3 fw-bold mb-0"><?= $totalOrderValid ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="small text-muted">Tenant Terlibat</div>
      <div class="h3 fw-bold mb-0 text-primary-brand"><?= count($rekapTenant) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="small text-muted">Total Pendapatan Terverifikasi</div>
      <div class="h3 fw-bold mb-0 text-success"><?= e(format_rupiah($totalOmzetLunas)) ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-4">
    <div class="card-modern p-3 p-md-4 h-100">
      <h5 class="fw-bold mb-3">Rekap Per Tenant</h5>
      <?php if (empty($rekapTenant)): ?>
        <p class="text-muted small mb-0">Tidak ada data transaksi pada periode ini.</p>
      <?php else: ?>
        <div class="table-responsive table-responsive-lg-clean">
          <table class="table table-modern table-compact table-rekap-desktop mb-0">
            <colgroup>
              <col style="width: 43%;">
              <col style="width: 19%;">
              <col style="width: 38%;">
            </colgroup>
            <thead>
              <tr>
                <th class="text-start">Tenant</th>
                <th class="text-center">Order</th>
                <th class="text-end">Omzet Lunas</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rekapTenant as $name => $rk): ?>
                <tr>
                  <td>
                    <span class="cell-truncate fw-semibold text-dark" title="<?= e($name) ?>"><?= e($name) ?></span>
                  </td>
                  <td class="text-center fw-medium"><?= (int)$rk['orders'] ?></td>
                  <td class="text-end">
                    <span class="cell-nowrap fw-bold text-success"><?= e(format_rupiah($rk['omzet'])) ?></span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-xl-8">
    <div class="card-modern p-3 p-md-4 h-100">
      <h5 class="fw-bold mb-3">Detail Transaksi</h5>
      <div class="table-responsive table-responsive-lg-clean">
        <table class="table table-modern table-compact table-fixed-desktop mb-0">
          <colgroup>
            <col style="width: 25%;">
            <col style="width: 17%;">
            <col style="width: 16%;">
            <col style="width: 22%;">
            <col style="width: 20%;">
          </colgroup>
          <thead>
            <tr>
              <th>Kode Transaksi</th>
              <th>Tenant</th>
              <th>Pelanggan</th>
              <th>Pembayaran</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($transactions)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini.</td></tr>
            <?php else: ?>
              <?php foreach ($transactions as $tx): ?>
                <tr>
                  <td>
                    <div class="fw-bold text-dark cell-nowrap" style="font-size: 0.78rem;"><?= e($tx['order_kode']) ?></div>
                    <div class="text-muted cell-nowrap" style="font-size: 0.72rem;"><?= e(format_tanggal($tx['tanggal_pemesanan'])) ?></div>
                  </td>
                  <td>
                    <span class="cell-truncate fw-medium text-dark" title="<?= e($tx['store_name']) ?>"><?= e($tx['store_name']) ?></span>
                  </td>
                  <td>
                    <span class="cell-truncate text-secondary" title="<?= e($tx['nama_customer']) ?>"><?= e($tx['nama_customer']) ?></span>
                  </td>
                  <td>
                    <div><?= payment_status_badge($tx['status_pembayaran'] ?? 'Menunggu Pembayaran') ?></div>
                    <div class="fw-bold text-dark cell-nowrap mt-1" style="font-size: 0.75rem;"><?= e(format_rupiah($tx['total_harga'])) ?></div>
                  </td>
                  <td><?= order_status_badge($tx['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
