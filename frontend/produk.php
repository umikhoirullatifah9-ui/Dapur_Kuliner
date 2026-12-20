<?php
require_once __DIR__ . '/../backend/includes/auth.php';

$q         = trim($_GET['q'] ?? '');
$tenantId  = (int)($_GET['tenant'] ?? 0);
$sort      = $_GET['sort'] ?? 'terbaru';

$tenants = $pdo->query("SELECT id, store_name FROM tenants WHERE status = 'aktif' ORDER BY store_name ASC")->fetchAll();

$sql = "SELECT p.*, k.nama AS nama_kategori, t.store_name
        FROM produk p
        INNER JOIN kategori k ON p.category_id = k.id
        INNER JOIN tenants t ON p.tenant_id = t.id
        WHERE p.is_active = 1 AND t.status = 'aktif'";
$params = [];

if ($tenantId > 0) {
    $sql .= " AND p.tenant_id = ?";
    $params[] = $tenantId;
}
if ($q !== '') {
    $sql .= " AND (p.nama LIKE ? OR p.deskripsi LIKE ? OR t.store_name LIKE ? OR k.nama LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$orderSql = match ($sort) {
    'termurah' => 'p.harga ASC',
    'termahal' => 'p.harga DESC',
    default    => 'p.tanggal_rilis DESC',
};
$sql .= " ORDER BY {$orderSql}";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle  = 'Menu Makanan - ' . APP_NAME;
$layoutType = 'public';
$activeMenu = 'produk';
include __DIR__ . '/includes/header.php';
?>
<section class="py-5">
  <div class="container">
    <?= render_flash() ?>

    <div class="mb-4">
      <h2 class="fw-bold mb-1">Semua Menu Pre-Order</h2>
      <p class="text-muted mb-0">Temukan makanan dan kue terbaik dari berbagai toko tenant aktif.</p>
    </div>

    <form method="GET" action="<?= e(url('produk.php')) ?>" class="card-modern p-3 mb-4">
      <div class="row g-2 align-items-center">
        <div class="col-md-5">
          <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama makanan, kategori, atau toko...">
        </div>
        <div class="col-md-3">
          <select name="tenant" class="form-select">
            <option value="0">Semua Toko Tenant</option>
            <?php foreach ($tenants as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= $tenantId === (int)$t['id'] ? 'selected' : '' ?>>
                <?= e($t['store_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <select name="sort" class="form-select">
            <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
            <option value="termurah" <?= $sort === 'termurah' ? 'selected' : '' ?>>Harga Termurah</option>
            <option value="termahal" <?= $sort === 'termahal' ? 'selected' : '' ?>>Harga Termahal</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
          <?php if ($q !== '' || $tenantId > 0 || $sort !== 'terbaru'): ?>
            <a href="<?= e(url('produk.php')) ?>" class="btn btn-light border" title="Reset"><i class="bi bi-x-lg"></i></a>
          <?php endif; ?>
        </div>
      </div>
    </form>

    <div class="row g-4">
      <?php if (empty($products)): ?>
        <div class="col-12">
          <div class="card-modern p-5 text-center text-muted">
            <i class="bi bi-search fs-1 d-block mb-2"></i>
            Tidak ada menu yang sesuai dengan pencarian Anda.
          </div>
        </div>
      <?php else: ?>
        <?php foreach ($products as $p): ?>
          <div class="col-sm-6 col-lg-3">
            <div class="card-modern card-hover h-100 d-flex flex-column">
              <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="product-img-wrap d-block">
                <img src="<?= e(asset_image($p['foto'])) ?>" alt="<?= e($p['nama']) ?>">
                <span class="position-absolute top-0 start-0 m-2 badge bg-dark bg-opacity-75 rounded-pill">
                  <?= e($p['nama_kategori']) ?>
                </span>
              </a>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <a href="<?= e(url('detail_toko.php?id=' . (int)$p['tenant_id'])) ?>" class="small text-decoration-none text-muted mb-1">
                  <i class="bi bi-shop me-1 text-primary-brand"></i><?= e($p['store_name']) ?>
                </a>
                <h6 class="fw-bold mb-1">
                  <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="text-decoration-none text-dark">
                    <?= e($p['nama']) ?>
                  </a>
                </h6>
                <p class="small text-muted flex-grow-1 mb-3">
                  <?= e(mb_strimwidth($p['deskripsi'] ?? '', 0, 70, '...')) ?>
                </p>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                  <span class="fw-bold text-primary-brand"><?= e(format_rupiah($p['harga'])) ?></span>
                  <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-primary">Detail &amp; Pesan</a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
