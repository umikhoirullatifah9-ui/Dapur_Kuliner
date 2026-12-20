<?php
require_once __DIR__ . '/../backend/includes/auth.php';

// Statistik platform langsung dari database
$stats = [
    'tenants'  => (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE status = 'aktif'")->fetchColumn(),
    'produk'   => (int)$pdo->query("SELECT COUNT(*) FROM produk p INNER JOIN tenants t ON p.tenant_id = t.id WHERE p.is_active = 1 AND t.status = 'aktif'")->fetchColumn(),
    'orders'   => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status != 'Dibatalkan'")->fetchColumn(),
];

// Daftar tenant aktif unggulan
$stmtTenants = $pdo->query(
    "SELECT t.*,
            (SELECT COUNT(*) FROM produk p WHERE p.tenant_id = t.id AND p.is_active = 1) AS total_produk
     FROM tenants t
     WHERE t.status = 'aktif'
     ORDER BY t.tanggal_daftar ASC
     LIMIT 6"
);
$featuredTenants = $stmtTenants->fetchAll();

// Filter kategori jika ada
$selectedKat = trim($_GET['kategori'] ?? '');
$whereKat = '';
$params = [];
if ($selectedKat !== '') {
    $whereKat = ' AND k.nama = ?';
    $params[] = $selectedKat;
}

// Daftar nama kategori unik dari produk aktif
$kategoriPills = $pdo->query(
    "SELECT DISTINCT k.nama
     FROM kategori k
     INNER JOIN produk p ON p.category_id = k.id
     INNER JOIN tenants t ON p.tenant_id = t.id
     WHERE p.is_active = 1 AND t.status = 'aktif'
     ORDER BY k.nama ASC
     LIMIT 8"
)->fetchAll(PDO::FETCH_COLUMN);

// Produk unggulan dari tenant aktif
$stmtProduk = $pdo->prepare(
    "SELECT p.*, k.nama AS nama_kategori, t.store_name, t.logo AS tenant_logo
     FROM produk p
     INNER JOIN kategori k ON p.category_id = k.id
     INNER JOIN tenants t ON p.tenant_id = t.id
     WHERE p.is_active = 1 AND t.status = 'aktif' {$whereKat}
     ORDER BY p.tanggal_rilis DESC
     LIMIT 8"
);
$stmtProduk->execute($params);
$featuredProducts = $stmtProduk->fetchAll();

$pageTitle  = 'Beranda - ' . APP_NAME;
$layoutType = 'public';
$activeMenu = 'home';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-banner py-5">
  <div class="container py-lg-4">
    <?= render_flash() ?>
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-6">
        <span class="badge bg-primary-soft rounded-pill px-3 py-2 mb-3 fw-semibold">
          <i class="bi bi-stars me-1"></i> Sistem Pre-Order Makanan Multi-Tenant
        </span>
        <h1 class="display-5 fw-bold mb-3 lh-sm">
          Pre-Order Kuliner Favorit, <span class="text-primary-brand">Ambil Tepat Waktu.</span>
        </h1>
        <p class="lead text-secondary mb-4 fs-6">
          Temukan beragam toko kue, jajanan kekinian, hingga rice bowl pilihan dalam satu aplikasi. Pesan lebih awal, pilih jam pengambilan, dan nikmati hidangan segar tanpa antre.
        </p>

        <form action="<?= e(url('produk.php')) ?>" method="GET" class="d-flex gap-2 mb-4 bg-white p-2 rounded-4 shadow-sm border">
          <input type="text" name="q" class="form-control border-0 shadow-none" placeholder="Cari kue, seblak, rice bowl, atau nama toko...">
          <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="bi bi-search me-1"></i> Cari
          </button>
        </form>

        <div class="d-flex flex-wrap gap-4 pt-2">
          <div>
            <div class="h4 fw-bold mb-0 text-primary-brand"><?= $stats['tenants'] ?>+</div>
            <div class="small text-muted">Toko Aktif</div>
          </div>
          <div class="vr"></div>
          <div>
            <div class="h4 fw-bold mb-0 text-primary-brand"><?= $stats['produk'] ?>+</div>
            <div class="small text-muted">Menu Pre-Order</div>
          </div>
          <div class="vr"></div>
          <div>
            <div class="h4 fw-bold mb-0 text-primary-brand"><?= $stats['orders'] ?>+</div>
            <div class="small text-muted">Pesanan Diproses</div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="hero-card-visual p-4 p-md-5">
          <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
              <span class="badge bg-white bg-opacity-25 rounded-pill px-3 py-1">Cara Kerja Pre-Order</span>
              <h3 class="h4 fw-bold mt-2 mb-0">4 Langkah Mudah</h3>
            </div>
            <i class="bi bi-calendar2-check fs-1 opacity-75"></i>
          </div>
          <div class="row g-3">
            <div class="col-sm-6">
              <div class="bg-white bg-opacity-10 rounded-4 p-3 h-100">
                <div class="fw-bold mb-1">1. Pilih Toko &amp; Menu</div>
                <div class="small opacity-75">Jelajahi menu segar dari tiap tenant terpercaya.</div>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="bg-white bg-opacity-10 rounded-4 p-3 h-100">
                <div class="fw-bold mb-1">2. Tentukan Jadwal</div>
                <div class="small opacity-75">Atur tanggal dan jam pengambilan sesuai agenda Anda.</div>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="bg-white bg-opacity-10 rounded-4 p-3 h-100">
                <div class="fw-bold mb-1">3. Bayar &amp; Verifikasi</div>
                <div class="small opacity-75">Pilih Transfer Bank, E-Wallet, atau Tunai saat pickup.</div>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="bg-white bg-opacity-10 rounded-4 p-3 h-100">
                <div class="fw-bold mb-1">4. Ambil Pesanan</div>
                <div class="small opacity-75">Pantau status hingga Siap Diambil tanpa perlu menunggu.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Toko Terdaftar -->
<section class="py-5">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <span class="text-primary-brand fw-semibold small text-uppercase">Tenant Pilihan</span>
        <h2 class="h3 fw-bold mb-0">Jelajahi Toko Kuliner</h2>
      </div>
      <a href="<?= e(url('toko.php')) ?>" class="btn btn-outline-primary btn-sm px-3">
        Lihat Semua Toko <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="row g-4">
      <?php foreach ($featuredTenants as $t): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card-modern card-hover p-4 h-100 d-flex flex-column">
            <div class="d-flex align-items-center gap-3 mb-3">
              <img src="<?= e(asset_image($t['logo'], 'assets/images/placeholder_food.svg')) ?>"
                   alt="<?= e($t['store_name']) ?>" class="store-logo-sm" style="width:60px;height:60px;">
              <div>
                <h5 class="fw-bold mb-1"><?= e($t['store_name']) ?></h5>
                <span class="badge bg-primary-soft rounded-pill small">
                  <i class="bi bi-cup-hot me-1"></i><?= (int)$t['total_produk'] ?> Menu Aktif
                </span>
              </div>
            </div>
            <p class="text-muted small flex-grow-1 mb-3">
              <?= e(mb_strimwidth($t['deskripsi'] ?? 'Toko kuliner siap menerima pre-order.', 0, 110, '...')) ?>
            </p>
            <div class="small text-secondary mb-3">
              <i class="bi bi-geo-alt text-primary-brand me-1"></i><?= e($t['alamat']) ?>
            </div>
            <a href="<?= e(url('detail_toko.php?id=' . (int)$t['id'])) ?>" class="btn btn-outline-primary w-100">
              Kunjungi Toko <i class="bi bi-chevron-right ms-1"></i>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Produk Menu Pre-Order -->
<section class="py-5 bg-white border-top border-bottom">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="text-primary-brand fw-semibold small text-uppercase">Menu Terbaru</span>
        <h2 class="h3 fw-bold mb-0">Menu Siap Pre-Order</h2>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('index.php')) ?>" class="btn btn-sm <?= $selectedKat === '' ? 'btn-primary' : 'btn-light border' ?>">Semua</a>
        <?php foreach ($kategoriPills as $katName): ?>
          <a href="<?= e(url('index.php?kategori=' . urlencode($katName))) ?>"
             class="btn btn-sm <?= $selectedKat === $katName ? 'btn-primary' : 'btn-light border' ?>">
            <?= e($katName) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="row g-4">
      <?php if (empty($featuredProducts)): ?>
        <div class="col-12">
          <div class="text-center py-5 text-muted">Belum ada menu tersedia untuk kategori ini.</div>
        </div>
      <?php else: ?>
        <?php foreach ($featuredProducts as $p): ?>
          <div class="col-sm-6 col-lg-3">
            <div class="card-modern card-hover h-100 d-flex flex-column">
              <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="product-img-wrap d-block">
                <img src="<?= e(asset_image($p['foto'])) ?>" alt="<?= e($p['nama']) ?>">
                <span class="position-absolute top-0 start-0 m-2 badge bg-dark bg-opacity-75 rounded-pill">
                  <?= e($p['nama_kategori']) ?>
                </span>
              </a>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <div class="small text-muted mb-1">
                  <i class="bi bi-shop me-1 text-primary-brand"></i><?= e($p['store_name']) ?>
                </div>
                <h6 class="fw-bold mb-1">
                  <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="text-decoration-none text-dark">
                    <?= e($p['nama']) ?>
                  </a>
                </h6>
                <p class="small text-muted flex-grow-1 mb-3">
                  <?= e(mb_strimwidth($p['deskripsi'] ?? '', 0, 68, '...')) ?>
                </p>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                  <span class="fw-bold text-primary-brand"><?= e(format_rupiah($p['harga'])) ?></span>
                  <a href="<?= e(url('detail_produk.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-primary">
                    Pesan
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="text-center mt-5">
      <a href="<?= e(url('produk.php')) ?>" class="btn btn-primary px-4 py-2">
        Jelajahi Semua Menu <i class="bi bi-grid ms-1"></i>
      </a>
    </div>
  </div>
</section>

<!-- CTA Daftar Tenant -->
<section class="py-5">
  <div class="container">
    <div class="card-modern p-4 p-md-5 bg-white">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <h3 class="fw-bold mb-2">Punya Usaha Kuliner? Gabung Sebagai Tenant!</h3>
          <p class="text-muted mb-0">
            Kelola katalog menu, jadwal pre-order pelanggan, verifikasi pembayaran, hingga laporan penjualan toko Anda sendiri secara gratis.
          </p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="<?= e(url('register.php?type=tenant')) ?>" class="btn btn-primary btn-lg px-4">
            <i class="bi bi-shop me-1"></i> Buka Toko Sekarang
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
