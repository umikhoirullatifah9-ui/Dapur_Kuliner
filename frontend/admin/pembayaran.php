<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

$statusFilter = trim($_GET['status'] ?? '');
$tenantFilter = (int)($_GET['tenant'] ?? 0);

$tenants = $pdo->query('SELECT id, store_name FROM tenants ORDER BY store_name ASC')->fetchAll();

$sql = "SELECT p.*, o.order_kode, o.status AS order_status, t.store_name, u.nama AS nama_customer
        FROM payment p
        INNER JOIN orders o ON p.order_id = o.id
        INNER JOIN tenants t ON o.tenant_id = t.id
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN users u ON c.users_id = u.id
        WHERE 1=1";
$params = [];

if ($tenantFilter > 0) {
    $sql .= ' AND o.tenant_id = ?';
    $params[] = $tenantFilter;
}
if ($statusFilter !== '') {
    $sql .= ' AND p.status_pembayaran = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$pageTitle  = 'Data Pembayaran';
$layoutType = 'admin';
$activeMenu = 'pembayaran';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="card-modern p-4 mb-4">
  <form method="GET" action="<?= e(url('admin/pembayaran.php')) ?>" class="row g-3 align-items-end">
    <div class="col-md-4">
      <label class="form-label small fw-medium">Tenant</label>
      <select name="tenant" class="form-select">
        <option value="0">Semua Tenant</option>
        <?php foreach ($tenants as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $tenantFilter === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['store_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Status Pembayaran</label>
      <select name="status" class="form-select">
        <option value="">Semua Status</option>
        <?php foreach (['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Berhasil', 'Ditolak'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
      <?php if ($tenantFilter > 0 || $statusFilter !== ''): ?>
        <a href="<?= e(url('admin/pembayaran.php')) ?>" class="btn btn-light border" title="Reset Filter"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card-modern p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="fw-bold mb-0">Seluruh Pembayaran (<?= count($payments) ?>)</h5>
  </div>
  <div class="table-responsive table-payment-wrap">
    <table class="table table-modern table-payment mb-0">
      <thead>
        <tr>
          <th>Kode Order</th>
          <th>Toko Tenant</th>
          <th>Pelanggan</th>
          <th>Metode</th>
          <th class="text-end">Jumlah</th>
          <th class="text-center">Bukti</th>
          <th class="text-center">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data pembayaran.</td></tr>
        <?php else: ?>
          <?php foreach ($payments as $pay): ?>
            <tr>
              <td>
                <span class="fw-bold text-dark cell-nowrap" style="font-size: 0.82rem;"><?= e($pay['order_kode']) ?></span>
              </td>
              <td>
                <span class="fw-medium text-dark cell-nowrap"><?= e($pay['store_name']) ?></span>
              </td>
              <td>
                <span class="text-secondary cell-nowrap"><?= e($pay['nama_customer']) ?></span>
              </td>
              <td>
                <div class="fw-medium text-dark cell-nowrap"><?= e($pay['metode_pembayaran']) ?></div>
                <?php if (!empty($pay['tanggal_pembayaran'])): ?>
                  <div class="text-muted cell-nowrap mt-1" style="font-size: 0.74rem;"><?= e(format_tanggal($pay['tanggal_pembayaran'], true)) ?></div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <span class="fw-bold text-dark cell-nowrap" style="font-variant-numeric: tabular-nums;"><?= e(format_rupiah($pay['jumlah_pembayaran'])) ?></span>
              </td>
              <td class="text-center">
                <?php if (!empty($pay['bukti_pembayaran'])): ?>
                  <a href="<?= e(url('bukti_pembayaran.php?id=' . (int)$pay['id'])) ?>" class="btn-bukti-view">Lihat</a>
                <?php else: ?>
                  <span class="text-muted fw-medium">-</span>
                <?php endif; ?>
              </td>
              <td class="text-center"><?= payment_status_badge($pay['status_pembayaran']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
