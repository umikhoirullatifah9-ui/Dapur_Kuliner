<?php
require_once __DIR__ . '/../backend/includes/auth.php';

$tenantId = (int)($_GET['id'] ?? 0);
$stmtTenant = $pdo->prepare("SELECT * FROM tenants WHERE id = ? AND status = 'aktif' LIMIT 1");
$stmtTenant->execute([$tenantId]);
$tenant = $stmtTenant->fetch();

if (!$tenant) {
    set_flash('warning', 'Toko tidak ditemukan atau sedang nonaktif.');
    redirect('toko.php');
}

$catFilter = (int)($_GET['kategori'] ?? 0);
$q         = trim($_GET['q'] ?? '');

// Ambil kategori milik produk aktif di tenant ini
$stmtCats = $pdo->prepare(
    "SELECT DISTINCT k.id, k.nama
     FROM kategori k
     INNER JOIN produk p ON p.category_id = k.id
     WHERE p.tenant_id = ? AND p.is_active = 1
     ORDER BY k.nama ASC"
);
$stmtCats->execute([$tenantId]);
$categories = $stmtCats->fetchAll();

// Ambil produk hanya milik tenant ini
$sqlProd = "SELECT p.*, k.nama AS nama_kategori
            FROM produk p
            INNER JOIN kategori k ON p.category_id = k.id
            WHERE p.tenant_id = ? AND p.is_active = 1";
$params = [$tenantId];

if ($catFilter > 0) {
    $sqlProd .= " AND p.category_id = ?";
    $params[] = $catFilter;
}
if ($q !== '') {
    $sqlProd .= " AND (p.nama LIKE ? OR p.deskripsi LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sqlProd .= " ORDER BY p.tanggal_rilis DESC";

$stmtProd = $pdo->prepare($sqlProd);
$stmtProd->execute($params);
$products = $stmtProd->fetchAll();

$pageTitle  = $tenant['store_name'] . ' - ' . APP_NAME;
$layoutType = 'public';
$activeMenu = 'toko';
include __DIR__ . '/includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <!-- Header Profil Toko -->
    <div class="card-modern p-4 p-md-5 mb-4">
      <div class="row align-items-center g-4">
        <div class="col-auto">
          <img src="<?= e(asset_image($tenant['logo'], 'assets/images/placeholder_food.svg')) ?>"
               alt="<?= e($tenant['store_name']) ?>" class="store-logo-lg">
        </div>
        <div class="col">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <h2 class="fw-bold mb-0"><?= e($tenant['store_name']) ?></h2>
            <?= tenant_status_badge($tenant['status']) ?>
          </div>
          <p class="text-muted mb-3"><?= e($tenant['deskripsi'] ?: 'Menerima pre-order makanan segar sesuai jadwal pengambilan.') ?></p>
          <div class="d-flex flex-wrap gap-4 small text-secondary">
            <span><i class="bi bi-geo-alt-fill text-primary-brand me-1"></i><?= e($tenant['alamat']) ?></span>
            <span><i class="bi bi-telephone-fill text-primary-brand me-1"></i><?= e($tenant['no_hp']) ?></span>
            <span><i class="bi bi-calendar-check text-primary-brand me-1"></i>Bergabung <?= e(format_tanggal($tenant['tanggal_daftar'])) ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter Menu Toko -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('detail_toko.php?id=' . $tenantId)) ?>"
           class="btn btn-sm <?= $catFilter === 0 ? 'btn-primary' : 'btn-white bg-white border' ?>">
          Semua Menu
        </a>
        <?php foreach ($categories as $cat): ?>
          <a href="<?= e(url('detail_toko.php?id=' . $tenantId . '&kategori=' . (int)$cat['id'])) ?>"
             class="btn btn-sm <?= $catFilter === (int)$cat['id'] ? 'btn-primary' : 'btn-white bg-white border' ?>">
            <?= e($cat['nama']) ?>
          </a>
        <?php endforeach; ?>
      </div>
      <form method="GET" action="<?= e(url('detail_toko.php')) ?>" class="d-flex gap-2">
        <input type="hidden" name="id" value="<?= $tenantId ?>">
        <?php if ($catFilter > 0): ?><input type="hidden" name="kategori" value="<?= $catFilter ?>"><?php endif; ?>
        <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm bg-white" placeholder="Cari menu di toko ini...">
        <button class="btn btn-sm btn-primary px-3" type="submit"><i class="bi bi-search"></i></button>
      </form>
    </div>

    <!-- Daftar Produk Toko -->
    <div class="row g-4">
      <?php if (empty($products)): ?>
        <div class="col-12">
          <div class="card-modern p-5 text-center text-muted">
            Belum ada produk aktif yang cocok dengan filter di toko ini.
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
                <h6 class="fw-bold mb-1">
                  <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="text-decoration-none text-dark">
                    <?= e($p['nama']) ?>
                  </a>
                </h6>
                <p class="small text-muted flex-grow-1 mb-3">
                  <?= e(mb_strimwidth($p['deskripsi'] ?? '', 0, 75, '...')) ?>
                </p>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                  <span class="fw-bold text-primary-brand"><?= e(format_rupiah($p['harga'])) ?></span>
                  <?php if (!is_logged_in() || ($_SESSION['role'] ?? '') === 'customer'): ?>
                    <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-primary">
                      <i class="bi bi-sliders me-1"></i>Pilih
                    </a>
                  <?php else: ?>
                    <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                  <?php endif; ?>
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
