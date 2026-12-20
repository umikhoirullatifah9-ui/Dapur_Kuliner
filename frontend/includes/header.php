<?php
/**
 * Header & Navigasi Layout Global
 * Variabel yang didukung:
 * - $pageTitle (string)
 * - $layoutType ('public'|'customer'|'admin'|'tenant'|'auth')
 * - $activeMenu (string)
 * - $tenantProfile (array, khusus layout tenant)
 */
$pageTitle  = $pageTitle ?? APP_NAME . ' - Pre-Order Makanan Multi-Tenant';
$layoutType = $layoutType ?? 'public';
$activeMenu = $activeMenu ?? '';
$cartCount  = get_cart_count();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <?php $cssVer = @filemtime(ROOT_PATH . '/frontend/assets/css/style.css') ?: '1'; ?>
  <link href="<?= e(url('assets/css/style.css?v=' . $cssVer)) ?>" rel="stylesheet">
</head>
<body>
<?php if ($layoutType === 'public' || $layoutType === 'customer'): ?>
  <nav class="navbar navbar-expand-lg navbar-public sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2 fw-bold font-heading" href="<?= e(url($layoutType === 'customer' ? 'customer/index.php' : 'index.php')) ?>">
        <img src="<?= e(url('assets/images/logo-dapur-kuliner.png')) ?>" alt="Logo Dapur Kuliner" class="brand-mark">
        <span>Dapur <span class="text-primary-brand">Kuliner</span></span>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-1">
          <?php if ($layoutType === 'customer'): ?>
            <li class="nav-item">
              <a class="nav-link nav-link-pill <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('customer/index.php')) ?>">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-link-pill <?= $activeMenu === 'toko' ? 'active' : '' ?>" href="<?= e(url('customer/toko.php')) ?>">
                <i class="bi bi-shop me-1"></i>Daftar Toko
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-link-pill <?= $activeMenu === 'pesanan' ? 'active' : '' ?>" href="<?= e(url('customer/pesanan.php')) ?>">
                <i class="bi bi-receipt me-1"></i>Pesanan Saya
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-link-pill <?= $activeMenu === 'profil' ? 'active' : '' ?>" href="<?= e(url('customer/profil.php')) ?>">
                <i class="bi bi-person-circle me-1"></i>Profil Saya
              </a>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link nav-link-pill <?= $activeMenu === 'home' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Beranda</a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-link-pill <?= $activeMenu === 'toko' ? 'active' : '' ?>" href="<?= e(url('toko.php')) ?>">Daftar Toko</a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-link-pill <?= $activeMenu === 'produk' ? 'active' : '' ?>" href="<?= e(url('produk.php')) ?>">Menu Makanan</a>
            </li>
          <?php endif; ?>
        </ul>

        <div class="d-flex align-items-center gap-2">
          <?php if (!is_logged_in() || ($_SESSION['role'] ?? '') === 'customer'): ?>
            <a href="<?= e(url('customer/keranjang.php')) ?>" class="btn btn-light border position-relative px-3">
              <i class="bi bi-cart3 me-1"></i>Keranjang
              <?php if ($cartCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $cartCount ?></span>
              <?php endif; ?>
            </a>
          <?php endif; ?>

          <?php if (is_logged_in()): ?>
            <div class="dropdown">
              <button class="btn btn-primary dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-person-fill"></i>
                <span class="d-none d-sm-inline"><?= e($_SESSION['nama']) ?></span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2">
                <li class="px-3 py-2 border-bottom">
                  <div class="small fw-semibold"><?= e($_SESSION['nama']) ?></div>
                  <div class="text-muted small text-capitalize"><?= e($_SESSION['role']) ?></div>
                </li>
                <li><a class="dropdown-item py-2" href="<?= e(dashboard_url_for_role($_SESSION['role'])) ?>"><i class="bi bi-grid me-2"></i>Dashboard Saya</a></li>
                <?php if ($_SESSION['role'] === 'customer'): ?>
                  <li><a class="dropdown-item py-2" href="<?= e(url('customer/pesanan.php')) ?>"><i class="bi bi-bag-check me-2"></i>Pesanan Saya</a></li>
                  <li><a class="dropdown-item py-2" href="<?= e(url('customer/profil.php')) ?>"><i class="bi bi-gear me-2"></i>Profil Saya</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item py-2 text-danger" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
              </ul>
            </div>
          <?php else: ?>
            <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-primary">Masuk</a>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-primary">Daftar</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>
  <?php if ($layoutType === 'public' || $layoutType === 'customer'): ?>
    <nav class="mobile-bottom-nav d-lg-none" aria-label="Navigasi utama mobile">
      <?php if ($layoutType === 'customer'): ?>
        <a href="<?= e(url('customer/index.php')) ?>" class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
          <i class="bi bi-grid"></i><span>Beranda</span>
        </a>
        <a href="<?= e(url('customer/toko.php')) ?>" class="<?= $activeMenu === 'toko' ? 'active' : '' ?>">
          <i class="bi bi-shop"></i><span>Toko</span>
        </a>
        <a href="<?= e(url('customer/pesanan.php')) ?>" class="<?= $activeMenu === 'pesanan' ? 'active' : '' ?>">
          <i class="bi bi-receipt"></i><span>Pesanan</span>
        </a>
        <a href="<?= e(url('customer/profil.php')) ?>" class="<?= $activeMenu === 'profil' ? 'active' : '' ?>">
          <i class="bi bi-person"></i><span>Profil</span>
        </a>
      <?php else: ?>
        <a href="<?= e(url('index.php')) ?>" class="<?= $activeMenu === 'home' ? 'active' : '' ?>">
          <i class="bi bi-house-door"></i><span>Beranda</span>
        </a>
        <a href="<?= e(url('toko.php')) ?>" class="<?= $activeMenu === 'toko' ? 'active' : '' ?>">
          <i class="bi bi-shop"></i><span>Toko</span>
        </a>
        <a href="<?= e(url('produk.php')) ?>" class="<?= $activeMenu === 'produk' ? 'active' : '' ?>">
          <i class="bi bi-grid"></i><span>Menu</span>
        </a>
        <a href="<?= e(url(is_logged_in() ? 'customer/keranjang.php' : 'login.php')) ?>" class="position-relative">
          <i class="bi bi-cart3"></i><span>Keranjang</span>
          <?php if ($cartCount > 0): ?>
            <small class="mobile-cart-badge"><?= $cartCount ?></small>
          <?php endif; ?>
        </a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
  <main class="flex-grow-1">
<?php elseif ($layoutType === 'admin' || $layoutType === 'tenant'): ?>
  <div class="dashboard-wrapper">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="dashboard-main">
      <header class="dashboard-topbar d-flex align-items-center justify-content-between sticky-top no-print">
        <div class="d-flex align-items-center gap-3">
          <button id="sidebarToggleBtn" class="btn btn-light border d-lg-none" type="button">
            <i class="bi bi-list fs-5"></i>
          </button>
          <div>
            <h1 class="h5 mb-0 fw-bold"><?= e($pageTitle) ?></h1>
            <span class="small text-muted">
              <?= $layoutType === 'admin' ? 'Panel Administrator Multi-Tenant' : 'Panel Pemilik Toko: ' . e($_SESSION['store_name'] ?? '') ?>
            </span>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <a href="<?= e(url('index.php')) ?>" class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex align-items-center gap-1" target="_blank">
            <i class="bi bi-globe"></i> Lihat Katalog
          </a>
          <div class="dropdown">
            <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
              <span class="badge bg-primary-soft rounded-pill text-uppercase"><?= e($_SESSION['role']) ?></span>
              <span class="fw-medium d-none d-sm-inline"><?= e($_SESSION['nama']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2">
              <li><a class="dropdown-item py-2" href="<?= e(url($layoutType === 'admin' ? 'admin/pengaturan.php' : 'tenant/pengaturan.php')) ?>"><i class="bi bi-gear me-2"></i>Pengaturan Akun</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item py-2 text-danger" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
            </ul>
          </div>
        </div>
      </header>
      <div class="p-3 p-md-4 flex-grow-1">
<?php endif; ?>
