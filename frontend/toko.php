<?php
require_once __DIR__ . '/../backend/includes/auth.php';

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
$layoutType = 'public';
$activeMenu = 'toko';
include __DIR__ . '/includes/header.php';
?>
<section class="py-5">
  <div class="container">
    <?= render_flash() ?>
    <div class="row align-items-center justify-content-between g-3 mb-4">
      <div class="col-md-6">
        <h2 class="fw-bold mb-1">Daftar Toko Kuliner</h2>
        <p class="text-muted mb-0">Pilih toko favorit Anda untuk melihat menu dan memesan pre-order.</p>
      </div>
      <div class="col-md-5">
        <form method="GET" action="<?= e(url('toko.php')) ?>" class="d-flex gap-2">
          <input type="text" name="q" class="form-control bg-white" value="<?= e($q) ?>" placeholder="Cari nama toko atau lokasi...">
          <button class="btn btn-primary px-3" type="submit"><i class="bi bi-search"></i></button>
          <?php if ($q !== ''): ?>
            <a href="<?= e(url('toko.php')) ?>" class="btn btn-light border">Reset</a>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <?php if (empty($tenants)): ?>
      <div class="card-modern p-5 text-center">
        <i class="bi bi-shop-window fs-1 text-muted mb-2 d-block"></i>
        <h5 class="fw-bold">Toko tidak ditemukan</h5>
        <p class="text-muted mb-0">Coba kata kunci pencarian lain.</p>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($tenants as $t): ?>
          <div class="col-md-6 col-lg-4">
            <div class="card-modern card-hover p-4 h-100 d-flex flex-column">
              <div class="d-flex align-items-center gap-3 mb-3">
                <img src="<?= e(asset_image($t['logo'], 'assets/images/placeholder_food.svg')) ?>"
                     alt="<?= e($t['store_name']) ?>" class="store-logo-sm" style="width:64px;height:64px;">
                <div>
                  <h5 class="fw-bold mb-1"><?= e($t['store_name']) ?></h5>
                  <span class="badge bg-primary-soft rounded-pill">
                    <?= (int)$t['total_produk'] ?> Menu Tersedia
                  </span>
                </div>
              </div>
              <p class="text-muted small flex-grow-1 mb-3">
                <?= e($t['deskripsi'] ?: 'Toko makanan siap menerima pesanan pre-order.') ?>
              </p>
              <div class="small text-secondary mb-1">
                <i class="bi bi-geo-alt text-primary-brand me-1"></i><?= e($t['alamat']) ?>
              </div>
              <div class="small text-secondary mb-3">
                <i class="bi bi-telephone text-primary-brand me-1"></i><?= e($t['no_hp']) ?>
              </div>
              <a href="<?= e(url('detail_toko.php?id=' . (int)$t['id'])) ?>" class="btn btn-primary w-100">
                Lihat Menu Toko <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
