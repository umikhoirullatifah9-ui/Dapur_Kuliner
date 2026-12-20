<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

$tenantFilter = (int)($_GET['tenant'] ?? 0);
$statusFilter = trim($_GET['status'] ?? '');
$detailId     = (int)($_GET['detail'] ?? 0);

$tenants = $pdo->query('SELECT id, store_name FROM tenants ORDER BY store_name ASC')->fetchAll();

$detailOrder = null;
$detailItems = [];
if ($detailId > 0) {
    $stDet = $pdo->prepare(
        "SELECT o.*, t.store_name, u.nama AS nama_customer, c.no_hp AS hp_customer,
                p.metode_pembayaran, p.status_pembayaran, p.bukti_pembayaran
         FROM orders o
         INNER JOIN tenants t ON o.tenant_id = t.id
         INNER JOIN customers c ON o.customer_id = c.id
         INNER JOIN users u ON c.users_id = u.id
         LEFT JOIN payment p ON p.order_id = o.id
         WHERE o.id = ? LIMIT 1"
    );
    $stDet->execute([$detailId]);
    $detailOrder = $stDet->fetch();
    if ($detailOrder) {
        $stIt = $pdo->prepare('SELECT * FROM order_item WHERE order_id = ?');
        $stIt->execute([$detailId]);
        $detailItems = $stIt->fetchAll();
    }
}

$sql = "SELECT o.*, t.store_name, u.nama AS nama_customer, p.metode_pembayaran, p.status_pembayaran
        FROM orders o
        INNER JOIN tenants t ON o.tenant_id = t.id
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN users u ON c.users_id = u.id
        LEFT JOIN payment p ON p.order_id = o.id
        WHERE 1=1";
$params = [];

if ($tenantFilter > 0) {
    $sql .= ' AND o.tenant_id = ?';
    $params[] = $tenantFilter;
}
if ($statusFilter !== '') {
    $sql .= ' AND o.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY o.tanggal_pemesanan DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Diproses', 'Siap Diambil', 'Selesai', 'Dibatalkan'];

$pageTitle  = 'Data Pesanan';
$layoutType = 'admin';
$activeMenu = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<?php if ($detailOrder): ?>
  <div class="card-modern p-4 mb-4 border-primary">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <span class="small text-muted">Detail Pesanan</span>
        <h5 class="fw-bold mb-0"><?= e($detailOrder['order_kode']) ?> â€” <?= e($detailOrder['store_name']) ?></h5>
      </div>
      <a href="<?= e(url('admin/pesanan.php')) ?>" class="btn btn-sm btn-light border">Tutup Detail</a>
    </div>
    <div class="row g-3 mb-3 small">
      <div class="col-md-4"><strong>Pelanggan:</strong> <?= e($detailOrder['nama_customer']) ?> (<?= e($detailOrder['hp_customer']) ?>)</div>
      <div class="col-md-4"><strong>Jadwal Ambil:</strong> <?= e(format_tanggal($detailOrder['tanggal_mengambil'])) ?> <?= e(format_waktu($detailOrder['jam_mengambil'])) ?></div>
      <div class="col-md-4"><strong>Pembayaran:</strong> <?= e($detailOrder['metode_pembayaran'] ?? '-') ?> (<?= e($detailOrder['status_pembayaran'] ?? '-') ?>)</div>
    </div>
    <div class="table-responsive">
      <table class="table table-modern mb-0">
        <thead><tr><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody>
          <?php foreach ($detailItems as $it): ?>
            <tr>
              <td><?= e($it['nama_produk']) ?></td>
              <td class="text-end"><?= e(format_rupiah($it['harga'])) ?></td>
              <td class="text-center"><?= (int)$it['jumlah'] ?></td>
              <td class="text-end fw-semibold"><?= e(format_rupiah($it['subtotal'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="card-modern p-4 mb-4">
  <form method="GET" action="<?= e(url('admin/pesanan.php')) ?>" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small fw-medium">Filter Tenant</label>
      <select name="tenant" class="form-select">
        <option value="0">Semua Tenant</option>
        <?php foreach ($tenants as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $tenantFilter === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['store_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Status Pesanan</label>
      <select name="status" class="form-select">
        <option value="">Semua Status</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button type="submit" class="btn btn-primary w-100">Terapkan Filter</button>
      <?php if ($tenantFilter > 0 || $statusFilter !== ''): ?>
        <a href="<?= e(url('admin/pesanan.php')) ?>" class="btn btn-light border"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card-modern p-4">
  <h5 class="fw-bold mb-3">Seluruh Pesanan Multi-Tenant (<?= count($orders) ?>)</h5>
  <div class="table-responsive">
    <table class="table table-modern mb-0">
      <thead>
        <tr>
          <th>Kode Order</th>
          <th>Toko Tenant</th>
          <th>Pelanggan</th>
          <th>Jadwal Pickup</th>
          <th>Total</th>
          <th>Status</th>
          <th class="text-end">Detail</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $ord): ?>
          <tr>
            <td>
              <div class="fw-bold small"><?= e($ord['order_kode']) ?></div>
              <div class="small text-muted"><?= e(format_tanggal($ord['tanggal_pemesanan'], true)) ?></div>
            </td>
            <td class="small fw-medium"><?= e($ord['store_name']) ?></td>
            <td class="small"><?= e($ord['nama_customer']) ?></td>
            <td class="small"><?= e(format_tanggal($ord['tanggal_mengambil'])) ?> <span class="text-muted"><?= e(format_waktu($ord['jam_mengambil'])) ?></span></td>
            <td class="fw-bold"><?= e(format_rupiah($ord['total_harga'])) ?></td>
            <td><?= order_status_badge($ord['status']) ?></td>
            <td class="text-end">
              <a href="<?= e(url('admin/pesanan.php?detail=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-light border">Lihat</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
