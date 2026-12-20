<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$customerProfile = require_customer_access($pdo);
$customerId      = (int)$customerProfile['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verify_csrf();
    $orderId = (int)($_POST['order_id'] ?? 0);

    $stmtOwn = $pdo->prepare(
        "SELECT id, status FROM orders WHERE id = ? AND customer_id = ? LIMIT 1"
    );
    $stmtOwn->execute([$orderId, $customerId]);
    $ord = $stmtOwn->fetch();

    if (!$ord) {
        set_flash('danger', 'Pesanan tidak ditemukan atau bukan milik Anda.');
    } elseif (!in_array($ord['status'], ['Menunggu Pembayaran', 'Menunggu Konfirmasi'], true)) {
        set_flash('warning', 'Pesanan yang sudah diproses tidak dapat dibatalkan.');
    } else {
        $pdo->prepare("UPDATE orders SET status = 'Dibatalkan' WHERE id = ? AND customer_id = ?")
            ->execute([$orderId, $customerId]);
        set_flash('success', 'Pesanan berhasil dibatalkan.');
    }
    redirect('customer/pesanan.php');
}

$statusFilter = trim($_GET['status'] ?? '');
$sql = "SELECT o.*, t.store_name, t.logo AS tenant_logo, p.metode_pembayaran, p.status_pembayaran
        FROM orders o
        INNER JOIN tenants t ON o.tenant_id = t.id
        LEFT JOIN payment p ON p.order_id = o.id
        WHERE o.customer_id = ?";
$params = [$customerId];

if ($statusFilter !== '') {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY o.tanggal_pemesanan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Diproses', 'Siap Diambil', 'Selesai', 'Dibatalkan'];

$pageTitle  = 'Pesanan Saya - ' . APP_NAME;
$layoutType = 'customer';
$activeMenu = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h2 class="fw-bold mb-1">Pesanan Pre-Order Saya</h2>
        <p class="text-muted mb-0">Pantau jadwal pengambilan, pembayaran, dan status pesanan Anda.</p>
      </div>
      <a href="<?= e(url('customer/toko.php')) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Pesan Lagi
      </a>
    </div>

    <div class="card-modern p-3 mb-4">
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('customer/pesanan.php')) ?>" class="btn btn-sm <?= $statusFilter === '' ? 'btn-primary' : 'btn-light border' ?>">Semua</a>
        <?php foreach ($statuses as $st): ?>
          <a href="<?= e(url('customer/pesanan.php?status=' . urlencode($st))) ?>"
             class="btn btn-sm <?= $statusFilter === $st ? 'btn-primary' : 'btn-light border' ?>">
            <?= e($st) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card-modern p-4">
      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead>
            <tr>
              <th>Kode Order</th>
              <th>Toko</th>
              <th>Jadwal Pengambilan</th>
              <th>Total</th>
              <th>Pembayaran</th>
              <th>Status Pesanan</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($orders)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pesanan untuk filter ini.</td></tr>
            <?php else: ?>
              <?php foreach ($orders as $ord): ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= e($ord['order_kode']) ?></div>
                    <div class="small text-muted"><?= e(format_tanggal($ord['tanggal_pemesanan'], true)) ?></div>
                  </td>
                  <td class="fw-medium"><?= e($ord['store_name']) ?></td>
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
                    <?php if (($ord['status_pembayaran'] ?? '') !== 'Berhasil' && ($ord['metode_pembayaran'] ?? '') !== 'Bayar Tunai Saat Pengambilan' && $ord['status'] !== 'Dibatalkan'): ?>
                      <a href="<?= e(url('customer/pembayaran.php?order_id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-warning me-1">Bayar</a>
                    <?php endif; ?>
                    <a href="<?= e(url('customer/detail_pesanan.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-outline-primary me-1">Detail</a>
                    <?php if (in_array($ord['status'], ['Menunggu Pembayaran', 'Menunggu Konfirmasi'], true)): ?>
                      <form id="cancelOrd<?= (int)$ord['id'] ?>" method="POST" action="<?= e(url('customer/pesanan.php')) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                        <button type="button"
                                class="btn btn-sm btn-outline-danger"
                                data-confirm-submit
                                data-confirm-form="cancelOrd<?= (int)$ord['id'] ?>"
                                data-confirm-message="Yakin ingin membatalkan pesanan <?= e($ord['order_kode']) ?>?">
                          Batal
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
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
