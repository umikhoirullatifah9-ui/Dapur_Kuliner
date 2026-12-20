<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$customerProfile = require_customer_access($pdo);

$q = trim($_GET['q'] ?? '');
$sql = "SELECT t.*,
               (SELECT COUNT(*) FROM produk p WHERE p.tenant_id = t.id AND p.is_active = 1) AS total_produk
        FROM tenants t
        WHERE t.status = 'aktif'";
$params = [];

if ($q !== '') {
    $sql .= " AND (t.store_name LIKE ? OR t.deskripsi LIKE ? OR t.alamat LIKE ?)";
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY t.store_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tenants = $stmt->fetchAll();

$pageTitle  = 'Daftar Toko - ' . APP_NAME;
$layoutType = 'customer';
$activeMenu = 'toko';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>
    <div class="row align-items-center justify-content-between g-3 mb-4">
      <div class="col-md-6">
        <h2 class="fw-bold mb-1">Pilih Toko Pre-Order</h2>
        <p class="text-muted mb-0">Telusuri toko aktif dan tambahkan menu ke keranjang Anda.</p>
      </div>
      <div class="col-md-5">
        <form method="GET" action="<?= e(url('customer/toko.php')) ?>" class="d-flex gap-2">
          <input type="text" name="q" class="form-control bg-white" value="<?= e($q) ?>" placeholder="Cari nama toko atau alamat...">
          <button class="btn btn-primary px-3" type="submit"><i class="bi bi-search"></i></button>
          <?php if ($q !== ''): ?>
            <a href="<?= e(url('customer/toko.php')) ?>" class="btn btn-light border">Reset</a>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <div class="row g-4">
      <?php if (empty($tenants)): ?>
        <div class="col-12">
          <div class="card-modern p-5 text-center text-muted">Tidak ada toko yang sesuai dengan pencarian Anda.</div>
        </div>
      <?php else: ?>
        <?php foreach ($tenants as $t): ?>
          <div class="col-md-6 col-lg-4">
            <div class="card-modern card-hover p-4 h-100 d-flex flex-column">
              <div class="d-flex align-items-center gap-3 mb-3">
                <img src="<?= e(asset_image($t['logo'], 'assets/images/placeholder_food.svg')) ?>"
                     alt="<?= e($t['store_name']) ?>" class="store-logo-sm" style="width:64px;height:64px;">
                <div>
                  <h5 class="fw-bold mb-1"><?= e($t['store_name']) ?></h5>
                  <span class="badge bg-primary-soft rounded-pill"><?= (int)$t['total_produk'] ?> Menu Aktif</span>
                </div>
              </div>
              <p class="text-muted small flex-grow-1 mb-3"><?= e($t['deskripsi'] ?: 'Menerima pre-order makanan segar.') ?></p>
              <div class="small text-secondary mb-3"><i class="bi bi-geo-alt text-primary-brand me-1"></i><?= e($t['alamat']) ?></div>
              <a href="<?= e(url('customer/detail_toko.php?id=' . (int)$t['id'])) ?>" class="btn btn-primary w-100">
                Buka Menu Toko <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
