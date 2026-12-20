<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$customerProfile = require_customer_access($pdo);
$customerId      = (int)$customerProfile['id'];

$stmtTotal = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ?');
$stmtTotal->execute([$customerId]);
$totalOrders = (int)$stmtTotal->fetchColumn();

$stmtAktif = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status NOT IN ('Selesai', 'Dibatalkan')");
$stmtAktif->execute([$customerId]);
$activeOrders = (int)$stmtAktif->fetchColumn();

$stmtBelanja = $pdo->prepare(
    "SELECT COALESCE(SUM(o.total_harga), 0)
     FROM orders o
     INNER JOIN payment p ON p.order_id = o.id
     WHERE o.customer_id = ? AND o.status != 'Dibatalkan' AND p.status_pembayaran = 'Berhasil'"
);
$stmtBelanja->execute([$customerId]);
$totalBelanja = (float)$stmtBelanja->fetchColumn();

// Pesanan terbaru milik customer ini
$stmtRecent = $pdo->prepare(
    "SELECT o.*, t.store_name, t.logo AS tenant_logo, p.metode_pembayaran, p.status_pembayaran
     FROM orders o
     INNER JOIN tenants t ON o.tenant_id = t.id
     LEFT JOIN payment p ON p.order_id = o.id
     WHERE o.customer_id = ?
     ORDER BY o.tanggal_pemesanan DESC
     LIMIT 6"
);
$stmtRecent->execute([$customerId]);
$recentOrders = $stmtRecent->fetchAll();

$pageTitle  = 'Dashboard Pelanggan - ' . APP_NAME;
$layoutType = 'customer';
$activeMenu = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <div class="card-modern p-4 mb-4 bg-white">
      <div class="row align-items-center g-3">
        <div class="col-md-8">
          <span class="badge bg-primary-soft rounded-pill px-3 py-1 mb-2">Area Pelanggan</span>
          <h2 class="fw-bold mb-1">Halo, <?= e($customerProfile['nama']) ?>!</h2>
          <p class="text-muted mb-0">Pantau status pre-order makanan Anda atau jelajahi toko kuliner favorit hari ini.</p>
        </div>
        <div class="col-md-4 text-md-end">
          <a href="<?= e(url('customer/toko.php')) ?>" class="btn btn-primary">
            <i class="bi bi-shop me-1"></i> Pesan Makanan Baru
          </a>
        </div>
      </div>
    </div>

    <div class="row g-3 g-md-4 mb-4">
      <div class="col-md-4">
        <div class="stat-card h-100">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="small text-muted mb-1">Total Pesanan Saya</div>
              <div class="h3 fw-bold mb-0"><?= $totalOrders ?></div>
            </div>
            <span class="stat-icon bg-primary-soft"><i class="bi bi-bag-check-fill"></i></span>
          </div>
          <div class="small text-muted mt-2"><a href="<?= e(url('customer/pesanan.php')) ?>" class="text-decoration-none text-primary-brand">Lihat riwayat &rarr;</a></div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card h-100">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="small text-muted mb-1">Pre-Order Berjalan</div>
              <div class="h3 fw-bold mb-0"><?= $activeOrders ?></div>
            </div>
            <span class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-clock-history"></i></span>
          </div>
          <div class="small text-muted mt-2">Menunggu konfirmasi, diproses, atau siap diambil</div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card h-100">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="small text-muted mb-1">Total Transaksi Berhasil</div>
              <div class="h4 fw-bold mb-0 text-success"><?= e(format_rupiah($totalBelanja)) ?></div>
            </div>
            <span class="stat-icon bg-success-subtle text-success-emphasis"><i class="bi bi-wallet2"></i></span>
          </div>
          <div class="small text-muted mt-2">Pembayaran terverifikasi</div>
        </div>
      </div>
    </div>

    <div class="card-modern p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Pesanan &amp; Transaksi Terbaru</h5>
        <a href="<?= e(url('customer/pesanan.php')) ?>" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
      </div>

      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead>
            <tr>
              <th>Kode Order</th>
              <th>Toko Tenant</th>
              <th>Jadwal Pengambilan</th>
              <th>Total</th>
              <th>Pembayaran</th>
              <th>Status Pesanan</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentOrders)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pesanan pre-order. Yuk mulai pesan makanan!</td></tr>
            <?php else: ?>
              <?php foreach ($recentOrders as $ord): ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= e($ord['order_kode']) ?></div>
                    <div class="small text-muted"><?= e(format_tanggal($ord['tanggal_pemesanan'], true)) ?></div>
                  </td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <img src="<?= e(asset_image($ord['tenant_logo'], 'assets/images/placeholder_food.svg')) ?>" alt="" class="store-logo-sm" style="width:32px;height:32px;">
                      <span class="fw-medium"><?= e($ord['store_name']) ?></span>
                    </div>
                  </td>
                  <td class="small">
                    <div class="fw-semibold"><?= e(format_tanggal($ord['tanggal_mengambil'])) ?></div>
                    <div class="text-primary-brand"><?= e(format_waktu($ord['jam_mengambil'])) ?></div>
                  </td>
                  <td class="fw-bold"><?= e(format_rupiah($ord['total_harga'])) ?></td>
                  <td class="small">
                    <div><?= e($ord['metode_pembayaran'] ?? '-') ?></div>
                    <?= payment_status_badge($ord['status_pembayaran'] ?? 'Menunggu Pembayaran') ?>
                  </td>
                  <td><?= order_status_badge($ord['status']) ?></td>
                  <td class="text-end text-nowrap">
                    <?php if (($ord['status_pembayaran'] ?? '') === 'Menunggu Pembayaran' && $ord['metode_pembayaran'] !== 'Bayar Tunai Saat Pengambilan' && $ord['status'] !== 'Dibatalkan'): ?>
                      <a href="<?= e(url('customer/pembayaran.php?order_id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-warning me-1">Bayar</a>
                    <?php endif; ?>
                    <a href="<?= e(url('customer/detail_pesanan.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-light border">Detail</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
