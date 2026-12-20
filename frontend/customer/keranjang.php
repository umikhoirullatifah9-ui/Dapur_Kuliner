<?php
require_once __DIR__ . '/../../backend/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !is_logged_in()) {
    verify_csrf();
    set_flash('warning', 'Silakan masuk menggunakan akun Pelanggan untuk menambahkan menu ke keranjang.');
    redirect('login.php');
}

$customerProfile = require_customer_access($pdo);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $produkId = (int)($_POST['produk_id'] ?? 0);
        $qty      = max(1, min(50, (int)($_POST['qty'] ?? 1)));
        $toppingIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($_POST['topping_id'] ?? null) ? $_POST['topping_id'] : []),
            fn($id) => $id > 0
        )));
        sort($toppingIds);

        $stmtCheck = $pdo->prepare(
            "SELECT p.id, p.nama FROM produk p
             INNER JOIN tenants t ON p.tenant_id = t.id
             WHERE p.id = ? AND p.is_active = 1 AND t.status = 'aktif' LIMIT 1"
        );
        $stmtCheck->execute([$produkId]);
        $prodRow = $stmtCheck->fetch();

        if ($prodRow) {
            $lineKey = $produkId . ($toppingIds ? '|' . implode(',', $toppingIds) : '');
            $existing = $_SESSION['cart'][$lineKey] ?? null;
            $currentQty = is_array($existing) ? (int)($existing['qty'] ?? 0) : (int)$existing;
            $_SESSION['cart'][$lineKey] = [
                'qty' => min(99, $currentQty + $qty),
                'topping_ids' => $toppingIds,
            ];
            set_flash('success', '"' . $prodRow['nama'] . '" ditambahkan ke keranjang.');
        } else {
            set_flash('danger', 'Produk tidak tersedia atau toko sedang nonaktif.');
        }

        $redirectBack = trim($_POST['redirect_back'] ?? '');
        if ($redirectBack !== '' && strpos($redirectBack, 'customer/') === 0) {
            redirect($redirectBack);
        }
        redirect('customer/keranjang.php');
    }

    if ($action === 'update_qty') {
        $lineKey = trim((string)($_POST['cart_key'] ?? ''));
        $qty      = (int)($_POST['qty'] ?? 1);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$lineKey]);
            set_flash('info', 'Item dihapus dari keranjang.');
        } else {
            $existing = $_SESSION['cart'][$lineKey] ?? null;
            if (is_array($existing)) {
                $existing['qty'] = min(99, $qty);
                $_SESSION['cart'][$lineKey] = $existing;
            } else {
                $_SESSION['cart'][$lineKey] = min(99, $qty);
            }
            set_flash('success', 'Jumlah item diperbarui.');
        }
        redirect('customer/keranjang.php');
    }

    if ($action === 'remove') {
        $lineKey = trim((string)($_POST['cart_key'] ?? ''));
        unset($_SESSION['cart'][$lineKey]);
        set_flash('info', 'Item dihapus dari keranjang.');
        redirect('customer/keranjang.php');
    }

    if ($action === 'clear_tenant') {
        $tidToRemove = (int)($_POST['tenant_id'] ?? 0);
        $groupedNow  = get_cart_grouped_by_tenant($pdo);
        if (isset($groupedNow[$tidToRemove])) {
            foreach ($groupedNow[$tidToRemove]['items'] as $it) {
                unset($_SESSION['cart'][$it['cart_key']]);
            }
            set_flash('info', 'Keranjang untuk toko tersebut telah dikosongkan.');
        }
        redirect('customer/keranjang.php');
    }
}

$cartGrouped = get_cart_grouped_by_tenant($pdo);

$pageTitle  = 'Keranjang Belanja - ' . APP_NAME;
$layoutType = 'customer';
$activeMenu = 'keranjang';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h2 class="fw-bold mb-1">Keranjang Pre-Order</h2>
        <p class="text-muted mb-0">Pesanan dikelompokkan per toko agar setiap jadwal pengambilan dan pembayaran akurat.</p>
      </div>
      <a href="<?= e(url('customer/toko.php')) ?>" class="btn btn-outline-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah Menu Lain
      </a>
    </div>

    <?php if (empty($cartGrouped)): ?>
      <div class="card-modern p-5 text-center">
        <i class="bi bi-cart-x fs-1 text-muted d-block mb-3"></i>
        <h5 class="fw-bold">Keranjang Anda masih kosong</h5>
        <p class="text-muted mb-4">Yuk pilih toko kuliner favorit Anda dan jadwalkan pre-order!</p>
        <a href="<?= e(url('customer/toko.php')) ?>" class="btn btn-primary px-4">Jelajahi Toko</a>
      </div>
    <?php else: ?>
      <?php foreach ($cartGrouped as $tid => $group): ?>
        <div class="card-modern p-4 mb-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= e(asset_image($group['logo'], 'assets/images/placeholder_food.svg')) ?>" alt="" class="store-logo-sm">
              <div>
                <h5 class="fw-bold mb-0"><?= e($group['store_name']) ?></h5>
                <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($group['alamat']) ?></div>
              </div>
            </div>
            <form method="POST" action="<?= e(url('customer/keranjang.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="clear_tenant">
              <input type="hidden" name="tenant_id" value="<?= (int)$tid ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger">Kosongkan Toko Ini</button>
            </form>
          </div>

          <div class="table-responsive">
            <table class="table table-modern mb-0">
              <thead>
                <tr>
                  <th>Produk</th>
                  <th class="text-end">Harga Satuan</th>
                  <th style="width: 170px;">Jumlah</th>
                  <th class="text-end">Subtotal</th>
                  <th class="text-end">Hapus</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($group['items'] as $item): ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-3">
                        <img src="<?= e(asset_image($item['foto'])) ?>" alt="" class="rounded-3 border" style="width:52px;height:52px;object-fit:cover;">
                        <div>
                          <div class="fw-semibold"><?= e($item['nama']) ?></div>
                          <?php if (!empty($item['toppings'])): ?>
                            <div class="small text-muted mt-1">
                              <?php foreach ($item['toppings'] as $topping): ?>
                                <span class="d-block">+ <?= e($topping['nama']) ?> (<?= e(format_rupiah($topping['harga'])) ?>)</span>
                              <?php endforeach; ?>
                            </div>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <?php
                      $unitPrice = (float)$item['harga'];
                      foreach ($item['toppings'] as $topping) $unitPrice += (float)$topping['harga'];
                    ?>
                    <td class="text-end"><?= e(format_rupiah($unitPrice)) ?></td>
                    <td>
                      <form method="POST" action="<?= e(url('customer/keranjang.php')) ?>" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_qty">
                        <input type="hidden" name="cart_key" value="<?= e($item['cart_key']) ?>">
                        <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="1" max="99" class="form-control form-control-sm">
                        <button type="submit" class="btn btn-sm btn-light border" title="Update"><i class="bi bi-check2"></i></button>
                      </form>
                    </td>
                    <td class="text-end fw-bold"><?= e(format_rupiah($item['subtotal'])) ?></td>
                    <td class="text-end">
                      <form method="POST" action="<?= e(url('customer/keranjang.php')) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="cart_key" value="<?= e($item['cart_key']) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 mt-3 border-top">
            <div>
              <span class="text-muted small">Total Pesanan Toko Ini:</span>
              <div class="h4 fw-bold text-primary-brand mb-0"><?= e(format_rupiah($group['subtotal'])) ?></div>
            </div>
            <a href="<?= e(url('customer/checkout.php?tenant_id=' . (int)$tid)) ?>" class="btn btn-primary btn-lg px-4">
              Checkout Pre-Order <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
