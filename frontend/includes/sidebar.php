<?php
/**
 * Sidebar Dashboard Admin & Tenant
 */
$activeMenu = $activeMenu ?? '';
$isAdmin = ($layoutType ?? '') === 'admin';
?>
<aside id="dashboardSidebar" class="dashboard-sidebar <?= $isAdmin ? 'sidebar-admin' : 'sidebar-tenant' ?> no-print">
  <div class="sidebar-brand">
    <a href="<?= e(url($isAdmin ? 'admin/index.php' : 'tenant/index.php')) ?>" class="text-decoration-none text-white d-flex align-items-center gap-2">
      <?php if (!$isAdmin && !empty($tenantProfile)): ?>
        <img src="<?= e(asset_image($tenantProfile['logo'] ?? null, 'assets/images/placeholder_food.svg')) ?>"
             alt="Logo" class="store-logo-sm">
        <div class="overflow-hidden">
          <div class="fw-bold font-heading text-truncate"><?= e($tenantProfile['store_name']) ?></div>
          <div class="small text-white-50">
            <?= $tenantProfile['status'] === 'aktif' ? '<span class="text-success">&#9679;</span> Toko Aktif' : '<span class="text-danger">&#9679;</span> Toko Nonaktif' ?>
          </div>
        </div>
      <?php else: ?>
        <img src="<?= e(url('assets/images/logo-dapur-kuliner.png')) ?>" alt="Logo Dapur Kuliner" class="brand-mark">
        <div>
          <div class="fw-bold font-heading">Dapur Kuliner</div>
          <div class="small text-white-50">Admin Control</div>
        </div>
      <?php endif; ?>
    </a>
  </div>

  <nav class="nav flex-column py-3 flex-grow-1 overflow-auto">
    <?php if ($isAdmin): ?>
      <div class="px-4 py-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Utama</div>
      <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
      </a>
      <a class="nav-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>" href="<?= e(url('admin/laporan.php')) ?>">
        <i class="bi bi-bar-chart-line"></i> Laporan Transaksi
      </a>

      <div class="px-4 pt-3 pb-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Manajemen Pengguna</div>
      <a class="nav-link <?= $activeMenu === 'tenants' ? 'active' : '' ?>" href="<?= e(url('admin/tenants.php')) ?>">
        <i class="bi bi-shop"></i> Data Tenant
      </a>
      <a class="nav-link <?= $activeMenu === 'customers' ? 'active' : '' ?>" href="<?= e(url('admin/customers.php')) ?>">
        <i class="bi bi-people"></i> Data Pelanggan
      </a>
      <a class="nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>" href="<?= e(url('admin/users.php')) ?>">
        <i class="bi bi-person-badge"></i> Data Pengguna
      </a>

      <div class="px-4 pt-3 pb-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Katalog & Transaksi</div>
      <a class="nav-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>" href="<?= e(url('admin/kategori.php')) ?>">
        <i class="bi bi-tags"></i> Data Kategori
      </a>
      <a class="nav-link <?= $activeMenu === 'produk' ? 'active' : '' ?>" href="<?= e(url('admin/produk.php')) ?>">
        <i class="bi bi-box-seam"></i> Data Produk
      </a>
      <a class="nav-link <?= $activeMenu === 'pesanan' ? 'active' : '' ?>" href="<?= e(url('admin/pesanan.php')) ?>">
        <i class="bi bi-receipt-cutoff"></i> Data Pesanan
      </a>
      <a class="nav-link <?= $activeMenu === 'pembayaran' ? 'active' : '' ?>" href="<?= e(url('admin/pembayaran.php')) ?>">
        <i class="bi bi-credit-card"></i> Data Pembayaran
      </a>

      <div class="px-4 pt-3 pb-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Sistem</div>
      <a class="nav-link <?= $activeMenu === 'pengaturan' ? 'active' : '' ?>" href="<?= e(url('admin/pengaturan.php')) ?>">
        <i class="bi bi-gear"></i> Pengaturan Akun
      </a>
    <?php else: ?>
      <div class="px-4 py-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Utama</div>
      <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('tenant/index.php')) ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
      </a>
      <a class="nav-link <?= $activeMenu === 'profil' ? 'active' : '' ?>" href="<?= e(url('tenant/profil.php')) ?>">
        <i class="bi bi-shop-window"></i> Profil Toko
      </a>

      <div class="px-4 pt-3 pb-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Katalog Toko</div>
      <a class="nav-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>" href="<?= e(url('tenant/kategori.php')) ?>">
        <i class="bi bi-tags"></i> Kategori Produk
      </a>
      <a class="nav-link <?= $activeMenu === 'produk' ? 'active' : '' ?>" href="<?= e(url('tenant/produk.php')) ?>">
        <i class="bi bi-cup-hot"></i> Kelola Produk
      </a>

      <div class="px-4 pt-3 pb-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Pre-Order & Keuangan</div>
      <a class="nav-link <?= $activeMenu === 'pesanan' ? 'active' : '' ?>" href="<?= e(url('tenant/pesanan.php')) ?>">
        <i class="bi bi-bag-check"></i> Daftar Pesanan
      </a>
      <a class="nav-link <?= $activeMenu === 'pembayaran' ? 'active' : '' ?>" href="<?= e(url('tenant/pembayaran.php')) ?>">
        <i class="bi bi-wallet2"></i> Verifikasi Pembayaran
      </a>
      <a class="nav-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>" href="<?= e(url('tenant/laporan.php')) ?>">
        <i class="bi bi-graph-up-arrow"></i> Laporan Penjualan
      </a>

      <div class="px-4 pt-3 pb-1 text-uppercase small text-white-50 fw-semibold" style="font-size: 0.7rem;">Akun</div>
      <a class="nav-link <?= $activeMenu === 'pengaturan' ? 'active' : '' ?>" href="<?= e(url('tenant/pengaturan.php')) ?>">
        <i class="bi bi-gear"></i> Pengaturan Akun
      </a>
    <?php endif; ?>
  </nav>

  <div class="p-3 border-top border-white border-opacity-10">
    <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline-light btn-sm w-100">
      <i class="bi bi-box-arrow-right me-1"></i> Keluar
    </a>
  </div>
</aside>
