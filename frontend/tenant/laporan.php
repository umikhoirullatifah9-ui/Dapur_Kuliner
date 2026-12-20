<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

$dari   = trim($_GET['dari'] ?? date('Y-m-01'));
$sampai = trim($_GET['sampai'] ?? date('Y-m-d'));

$sql = "SELECT o.*, u.nama AS nama_customer, p.metode_pembayaran, p.status_pembayaran
        FROM orders o
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN users u ON c.users_id = u.id
        LEFT JOIN payment p ON p.order_id = o.id
        WHERE o.tenant_id = ?
          AND DATE(o.tanggal_pemesanan) BETWEEN ? AND ?
        ORDER BY o.tanggal_pemesanan DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$tenantId, $dari, $sampai]);
$rows = $stmt->fetchAll();

$totalTransaksi = 0;
$totalOmzet     = 0.0;
$totalSelesai   = 0;
foreach ($rows as $r) {
    if ($r['status'] !== 'Dibatalkan') {
        $totalTransaksi++;
        if (($r['status_pembayaran'] ?? '') === 'Berhasil') {
            $totalOmzet += (float)$r['total_harga'];
        }
        if ($r['status'] === 'Selesai') {
            $totalSelesai++;
        }
    }
}

// Produk terlaris milik tenant pada periode
$stmtTop = $pdo->prepare(
    "SELECT oi.nama_produk, SUM(oi.jumlah) AS qty_terjual, SUM(oi.subtotal) AS total_penjualan
     FROM order_item oi
     INNER JOIN orders o ON oi.order_id = o.id
     WHERE o.tenant_id = ? AND o.status != 'Dibatalkan'
       AND DATE(o.tanggal_pemesanan) BETWEEN ? AND ?
     GROUP BY oi.produk_id, oi.nama_produk
     ORDER BY qty_terjual DESC
     LIMIT 5"
);
$stmtTop->execute([$tenantId, $dari, $sampai]);
$topProducts = $stmtTop->fetchAll();

$pageTitle  = 'Laporan Penjualan - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'laporan';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="card-modern p-4 mb-4 no-print">
  <form method="GET" action="<?= e(url('tenant/laporan.php')) ?>" class="row g-3 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-medium">Dari Tanggal</label>
      <input type="date" name="dari" value="<?= e($dari) ?>" class="form-control">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Sampai Tanggal</label>
      <input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control">
    </div>
    <div class="col-md-6 d-flex flex-wrap gap-2">
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Tampilkan</button>
      <a href="<?= e(url('tenant/laporan.php?dari=2026-01-01&sampai=' . date('Y-m-d'))) ?>" class="btn btn-light border">Semua Periode</a>
      <button type="button" onclick="window.print()" class="btn btn-outline-secondary ms-auto">
        <i class="bi bi-printer me-1"></i> Cetak Laporan
      </button>
    </div>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="small text-muted">Transaksi Aktif (Periode)</div>
      <div class="h3 fw-bold mb-0"><?= $totalTransaksi ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="small text-muted">Pesanan Selesai</div>
      <div class="h3 fw-bold mb-0 text-primary-brand"><?= $totalSelesai ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="small text-muted">Pendapatan Terverifikasi</div>
      <div class="h3 fw-bold mb-0 text-success"><?= e(format_rupiah($totalOmzet)) ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-8">
    <div class="card-modern p-3 p-md-4 h-100">
      <h5 class="fw-bold mb-3">Riwayat Transaksi Toko</h5>
      <div class="table-responsive table-responsive-lg-clean">
        <table class="table table-modern table-compact table-fixed-desktop mb-0">
          <colgroup>
            <col style="width: 26%;">
            <col style="width: 19%;">
            <col style="width: 22%;">
            <col style="width: 18%;">
            <col style="width: 15%;">
          </colgroup>
          <thead>
            <tr>
              <th>Kode Transaksi</th>
              <th>Pelanggan</th>
              <th>Pembayaran</th>
              <th>Status</th>
              <th class="text-end">Total</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td>
                    <div class="fw-bold text-dark cell-nowrap" style="font-size: 0.78rem;"><?= e($r['order_kode']) ?></div>
                    <div class="text-muted cell-nowrap" style="font-size: 0.72rem;"><?= e(format_tanggal($r['tanggal_pemesanan'], true)) ?></div>
                  </td>
                  <td><span class="cell-truncate" title="<?= e($r['nama_customer']) ?>"><?= e($r['nama_customer']) ?></span></td>
                  <td>
                    <div class="cell-truncate text-muted" style="font-size: 0.74rem;" title="<?= e($r['metode_pembayaran'] ?? '-') ?>"><?= e($r['metode_pembayaran'] ?? '-') ?></div>
                    <div class="mt-1"><?= payment_status_badge($r['status_pembayaran'] ?? 'Menunggu Pembayaran') ?></div>
                  </td>
                  <td><?= order_status_badge($r['status']) ?></td>
                  <td class="text-end"><span class="cell-nowrap fw-bold"><?= e(format_rupiah($r['total_harga'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-4">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3">Produk Terlaris</h5>
      <?php if (empty($topProducts)): ?>
        <p class="text-muted small mb-0">Belum ada penjualan produk pada periode ini.</p>
      <?php else: ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($topProducts as $tp): ?>
            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold small"><?= e($tp['nama_produk']) ?></div>
                <div class="text-muted small"><?= (int)$tp['qty_terjual'] ?> porsi terjual</div>
              </div>
              <span class="fw-bold text-primary-brand small"><?= e(format_rupiah($tp['total_penjualan'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
