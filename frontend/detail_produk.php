<?php
require_once __DIR__ . '/../backend/includes/auth.php';

$produkId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT p.*, k.nama AS nama_kategori,
            t.id AS toko_id, t.store_name, t.logo AS tenant_logo, t.alamat AS tenant_alamat, t.no_hp AS tenant_hp
     FROM produk p
     INNER JOIN kategori k ON p.category_id = k.id
     INNER JOIN tenants t ON p.tenant_id = t.id
     WHERE p.id = ? AND p.is_active = 1 AND t.status = 'aktif'
     LIMIT 1"
);
$stmt->execute([$produkId]);
$produk = $stmt->fetch();

if (!$produk) {
    set_flash('warning', 'Produk tidak ditemukan atau sudah tidak aktif.');
    redirect('produk.php');
}

$stmtToppings = $pdo->prepare(
    'SELECT id, nama, harga FROM produk_topping
     WHERE produk_id = ? AND is_active = 1
     ORDER BY urutan ASC, id ASC'
);
$stmtToppings->execute([$produkId]);
$toppings = $stmtToppings->fetchAll();

// Produk lain dari tenant yang sama
$stmtOther = $pdo->prepare(
    "SELECT id, nama, harga, foto
     FROM produk
     WHERE tenant_id = ? AND id != ? AND is_active = 1
     ORDER BY tanggal_rilis DESC
     LIMIT 4"
);
$stmtOther->execute([(int)$produk['toko_id'], $produkId]);
$otherProducts = $stmtOther->fetchAll();

$pageTitle  = $produk['nama'] . ' - ' . APP_NAME;
$layoutType = 'public';
$activeMenu = 'produk';
include __DIR__ . '/includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Beranda</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('detail_toko.php?id=' . (int)$produk['toko_id'])) ?>" class="text-decoration-none"><?= e($produk['store_name']) ?></a></li>
        <li class="breadcrumb-item active"><?= e($produk['nama']) ?></li>
      </ol>
    </nav>

    <div class="card-modern p-4 p-md-5 mb-5">
      <div class="row g-4 g-lg-5 align-items-center">
        <div class="col-lg-5">
          <div class="rounded-4 overflow-hidden bg-light border">
            <img src="<?= e(asset_image($produk['foto'])) ?>" alt="<?= e($produk['nama']) ?>" class="w-100" style="aspect-ratio:4/3;object-fit:cover;">
          </div>
        </div>
        <div class="col-lg-7">
          <span class="badge bg-primary-soft rounded-pill px-3 py-2 mb-2"><?= e($produk['nama_kategori']) ?></span>
          <h1 class="h2 fw-bold mb-2"><?= e($produk['nama']) ?></h1>
          <div class="h3 fw-bold text-primary-brand mb-3"><?= e(format_rupiah($produk['harga'])) ?></div>
          <p class="text-secondary mb-4"><?= nl2br(e($produk['deskripsi'] ?: 'Dibuat segar sesuai jadwal pre-order yang Anda pilih.')) ?></p>

          <?php if (!empty($toppings)): ?>
            <div class="card-modern p-3 mb-4">
              <div class="fw-bold mb-2">Tambahan Opsional</div>
              <div class="d-flex flex-column gap-2" id="detailToppingOptions">
                <?php foreach ($toppings as $topping): ?>
                  <label class="d-flex justify-content-between align-items-center gap-3 border rounded-3 px-3 py-2 topping-option">
                    <span class="d-flex align-items-center gap-2">
                      <input class="form-check-input mt-0 detail-topping" type="checkbox"
                             name="topping_id[]" value="<?= (int)$topping['id'] ?>"
                             form="detailAddForm"
                             data-price="<?= e((string)$topping['harga']) ?>">
                      <span><?= e($topping['nama']) ?></span>
                    </span>
                    <span class="fw-semibold text-primary-brand">+<?= e(format_rupiah($topping['harga'])) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Kartu Info Tenant -->
          <div class="bg-light rounded-4 p-3 mb-4 border">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
              <div class="d-flex align-items-center gap-3">
                <img src="<?= e(asset_image($produk['tenant_logo'], 'assets/images/placeholder_food.svg')) ?>"
                     alt="<?= e($produk['store_name']) ?>" class="store-logo-sm">
                <div>
                  <div class="fw-bold"><?= e($produk['store_name']) ?></div>
                  <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($produk['tenant_alamat']) ?></div>
                </div>
              </div>
              <a href="<?= e(url('detail_toko.php?id=' . (int)$produk['toko_id'])) ?>" class="btn btn-sm btn-outline-primary">
                Kunjungi Toko
              </a>
            </div>
          </div>

          <?php if (!is_logged_in() || ($_SESSION['role'] ?? '') === 'customer'): ?>
            <form id="detailAddForm" method="POST" action="<?= e(url('customer/keranjang.php')) ?>" class="d-flex flex-wrap align-items-end gap-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="produk_id" value="<?= (int)$produk['id'] ?>">
              <div style="width: 130px;">
                <label class="form-label small text-muted mb-1">Jumlah Porsi</label>
                  <input type="number" id="detailQty" name="qty" value="1" min="1" max="50" class="form-control">
              </div>
                <div>
                  <label class="form-label small text-muted mb-1">Total</label>
                  <div class="fw-bold text-primary-brand h5 mb-0" id="detailProductTotal"><?= e(format_rupiah($produk['harga'])) ?></div>
                </div>
                <div>
                <button type="submit" class="btn btn-primary btn-lg px-4">
                  <i class="bi bi-cart-plus me-2"></i>Tambah ke Keranjang
                </button>
              </div>
            </form>
            <?php if (!is_logged_in()): ?>
              <div class="form-text mt-2">
                <i class="bi bi-info-circle me-1"></i>Anda akan diminta masuk sebagai Pelanggan untuk menyimpan keranjang dan checkout.
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="alert alert-info border-0 rounded-3 mb-0">
              <i class="bi bi-info-circle me-2"></i>Anda sedang login sebagai <strong><?= e($_SESSION['role']) ?></strong>. Masuk menggunakan akun Pelanggan untuk melakukan pemesanan pre-order.
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if (!empty($otherProducts)): ?>
      <h4 class="fw-bold mb-3">Menu Lain dari <?= e($produk['store_name']) ?></h4>
      <div class="row g-4">
        <?php foreach ($otherProducts as $op): ?>
          <div class="col-sm-6 col-lg-3">
            <div class="card-modern card-hover h-100 d-flex flex-column">
              <a href="<?= e(url('detail_produk.php?id=' . (int)$op['id'])) ?>" class="product-img-wrap d-block">
                <img src="<?= e(asset_image($op['foto'])) ?>" alt="<?= e($op['nama']) ?>">
              </a>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <h6 class="fw-bold mb-2"><?= e($op['nama']) ?></h6>
                <div class="mt-auto d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-primary-brand"><?= e(format_rupiah($op['harga'])) ?></span>
                  <a href="<?= e(url('detail_produk.php?id=' . (int)$op['id'])) ?>" class="btn btn-sm btn-outline-primary">Lihat</a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
