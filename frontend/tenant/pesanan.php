<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

$statusFilter = trim($_GET['status'] ?? '');
$pickupFilter = trim($_GET['pickup'] ?? '');
$q            = trim($_GET['q'] ?? '');

$sql = "SELECT o.*, u.nama AS nama_customer, c.no_hp AS hp_customer,
               p.metode_pembayaran, p.status_pembayaran
        FROM orders o
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN users u ON c.users_id = u.id
        LEFT JOIN payment p ON p.order_id = o.id
        WHERE o.tenant_id = ?";
$params = [$tenantId];

if ($statusFilter !== '') {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}
if ($pickupFilter !== '') {
    $sql .= " AND o.tanggal_mengambil = ?";
    $params[] = $pickupFilter;
}
if ($q !== '') {
    $sql .= " AND (o.order_kode LIKE ? OR u.nama LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= " ORDER BY o.tanggal_pemesanan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Diproses', 'Siap Diambil', 'Selesai', 'Dibatalkan'];

$pageTitle  = 'Daftar Pesanan - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="card-modern p-4 mb-4">
  <form method="GET" action="<?= e(url('tenant/pesanan.php')) ?>" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small fw-medium">Cari Kode / Pelanggan</label>
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="PO-2026... atau nama pelanggan">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Status Pesanan</label>
      <select name="status" class="form-select">
        <option value="">Semua Status</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Tanggal Pengambilan</label>
      <input type="date" name="pickup" value="<?= e($pickupFilter) ?>" class="form-control">
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-primary w-100">Filter</button>
      <?php if ($statusFilter !== '' || $pickupFilter !== '' || $q !== ''): ?>
        <a href="<?= e(url('tenant/pesanan.php')) ?>" class="btn btn-light border"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card-modern p-4">
  <div class="table-responsive">
    <table class="table table-modern mb-0">
      <thead>
        <tr>
          <th>Kode Order</th>
          <th>Pelanggan</th>
          <th>Jadwal Ambil</th>
          <th>Total</th>
          <th>Pembayaran</th>
          <th>Status Pesanan</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pesanan yang ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($orders as $ord): ?>
            <tr>
              <td>
                <div class="fw-bold"><?= e($ord['order_kode']) ?></div>
                <div class="small text-muted"><?= e(format_tanggal($ord['tanggal_pemesanan'], true)) ?></div>
              </td>
              <td>
                <div class="fw-medium"><?= e($ord['nama_customer']) ?></div>
                <div class="small text-muted"><?= e($ord['hp_customer']) ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?= e(format_tanggal($ord['tanggal_mengambil'])) ?></div>
                <div class="small text-primary-brand"><?= e(format_waktu($ord['jam_mengambil'])) ?></div>
              </td>
              <td class="fw-bold"><?= e(format_rupiah($ord['total_harga'])) ?></td>
              <td>
                <div class="small mb-1"><?= e($ord['metode_pembayaran'] ?? '-') ?></div>
                <?= payment_status_badge($ord['status_pembayaran'] ?? 'Menunggu Pembayaran') ?>
              </td>
              <td><?= order_status_badge($ord['status']) ?></td>
              <td class="text-end">
                <a href="<?= e(url('tenant/detail_pesanan.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-primary">
                  Kelola
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
