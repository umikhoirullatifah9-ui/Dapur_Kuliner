<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$customerProfile = require_customer_access($pdo);
$customerId      = (int)$customerProfile['id'];

$cartGrouped = get_cart_grouped_by_tenant($pdo);
if (empty($cartGrouped)) {
    set_flash('warning', 'Keranjang Anda kosong. Silakan pilih produk terlebih dahulu.');
    redirect('customer/keranjang.php');
}

$tenantId = (int)($_GET['tenant_id'] ?? ($_POST['tenant_id'] ?? 0));
if ($tenantId === 0 || !isset($cartGrouped[$tenantId])) {
    // Jika hanya ada 1 toko di keranjang, pilih otomatis
    if (count($cartGrouped) === 1) {
        $tenantId = (int)array_key_first($cartGrouped);
    } else {
        set_flash('warning', 'Pilih toko yang ingin di-checkout dari keranjang.');
        redirect('customer/keranjang.php');
    }
}

$checkoutGroup = $cartGrouped[$tenantId];
$errors = [];

$tanggalAmbil = $_POST['tanggal_mengambil'] ?? date('Y-m-d', strtotime('+1 day'));
$jamAmbil     = $_POST['jam_mengambil'] ?? '12:00';
$notes        = trim($_POST['notes'] ?? '');
$metodeBayar  = $_POST['metode_pembayaran'] ?? 'Transfer Bank';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $allowedMethods = ['Transfer Bank', 'E-Wallet', 'Bayar Tunai Saat Pengambilan'];
    if (!in_array($metodeBayar, $allowedMethods, true)) {
        $errors[] = 'Metode pembayaran tidak valid.';
    }

    $today = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAmbil) || $tanggalAmbil < $today) {
        $errors[] = 'Tanggal pengambilan minimal hari ini (' . format_tanggal($today) . ').';
    }

    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamAmbil)) {
        $errors[] = 'Format jam pengambilan tidak valid.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Ambil ulang harga & ketersediaan langsung dari database
            $prodIds = array_map(fn($it) => (int)$it['produk_id'], $checkoutGroup['items']);
            $ph      = implode(',', array_fill(0, count($prodIds), '?'));
            $stmtFresh = $pdo->prepare(
                "SELECT p.id, p.nama, p.harga
                 FROM produk p
                 INNER JOIN tenants t ON p.tenant_id = t.id
                 WHERE p.id IN ($ph) AND p.tenant_id = ? AND p.is_active = 1 AND t.status = 'aktif'"
            );
            $stmtFresh->execute(array_merge($prodIds, [$tenantId]));
            $freshMap = [];
            foreach ($stmtFresh->fetchAll() as $fp) {
                $freshMap[(int)$fp['id']] = $fp;
            }

            if (empty($freshMap)) {
                throw new RuntimeException('Produk di keranjang tidak lagi tersedia.');
            }

            $serverTotal = 0.0;
            $orderItemsData = [];
            foreach ($checkoutGroup['items'] as $cartIt) {
                $pid = (int)$cartIt['produk_id'];
                if (!isset($freshMap[$pid])) {
                    continue;
                }
                $qty      = max(1, (int)$cartIt['qty']);
                $dbPrice  = (float)$freshMap[$pid]['harga'];
                $selectedToppings = [];
                $toppingTotal = 0.0;
                if (!empty($cartIt['topping_ids'])) {
                    $topIds = array_map('intval', $cartIt['topping_ids']);
                    $topPlaceholders = implode(',', array_fill(0, count($topIds), '?'));
                    $stmtTopFresh = $pdo->prepare(
                        "SELECT id, nama, harga FROM produk_topping
                         WHERE produk_id = ? AND id IN ($topPlaceholders) AND is_active = 1"
                    );
                    $stmtTopFresh->execute(array_merge([$pid], $topIds));
                    $selectedToppings = $stmtTopFresh->fetchAll();
                    foreach ($selectedToppings as $top) {
                        $toppingTotal += (float)$top['harga'];
                    }
                }
                $unitPrice = $dbPrice + $toppingTotal;
                $subtotal = $unitPrice * $qty;
                $serverTotal += $subtotal;
                $orderItemsData[] = [
                    'produk_id'   => $pid,
                    'nama_produk' => $freshMap[$pid]['nama'],
                    'harga'       => $unitPrice,
                    'jumlah'      => $qty,
                    'subtotal'    => $subtotal,
                    'toppings'    => $selectedToppings,
                    'cart_key'    => $cartIt['cart_key'],
                ];
            }

            if (empty($orderItemsData) || $serverTotal <= 0) {
                throw new RuntimeException('Tidak ada item valid untuk di-checkout.');
            }

            $orderCode   = generate_order_code($pdo, $tenantId);
            $orderStatus = ($metodeBayar === 'Bayar Tunai Saat Pengambilan')
                ? 'Menunggu Konfirmasi'
                : 'Menunggu Pembayaran';

            $stmtOrd = $pdo->prepare(
                "INSERT INTO orders (tenant_id, customer_id, order_kode, tanggal_mengambil, jam_mengambil, total_harga, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtOrd->execute([
                $tenantId,
                $customerId,
                $orderCode,
                $tanggalAmbil,
                strlen($jamAmbil) === 5 ? $jamAmbil . ':00' : $jamAmbil,
                $serverTotal,
                $orderStatus,
                $notes !== '' ? $notes : null,
            ]);
            $newOrderId = (int)$pdo->lastInsertId();

            $stmtItem = $pdo->prepare(
                "INSERT INTO order_item (order_id, produk_id, nama_produk, harga, jumlah, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($orderItemsData as $oi) {
                $stmtItem->execute([
                    $newOrderId,
                    $oi['produk_id'],
                    $oi['nama_produk'],
                    $oi['harga'],
                    $oi['jumlah'],
                    $oi['subtotal'],
                ]);
                $newOrderItemId = (int)$pdo->lastInsertId();
                if (!empty($oi['toppings'])) {
                    $stmtOrderTop = $pdo->prepare(
                        'INSERT INTO order_item_topping (order_item_id, topping_id, nama_topping, harga)
                         VALUES (?, ?, ?, ?)'
                    );
                    foreach ($oi['toppings'] as $top) {
                        $stmtOrderTop->execute([
                            $newOrderItemId,
                            (int)$top['id'],
                            $top['nama'],
                            (float)$top['harga'],
                        ]);
                    }
                }
                // Hapus item yang sudah di-checkout dari session cart
                unset($_SESSION['cart'][$oi['cart_key']]);
            }

            $stmtPay = $pdo->prepare(
                "INSERT INTO payment (order_id, metode_pembayaran, jumlah_pembayaran, status_pembayaran)
                 VALUES (?, ?, ?, 'Menunggu Pembayaran')"
            );
            $stmtPay->execute([$newOrderId, $metodeBayar, $serverTotal]);

            $pdo->commit();

            if ($metodeBayar === 'Bayar Tunai Saat Pengambilan') {
                set_flash('success', 'Pesanan Pre-Order ' . $orderCode . ' berhasil dibuat! Silakan ambil dan bayar sesuai jadwal.');
                redirect('customer/detail_pesanan.php?id=' . $newOrderId);
            } else {
                set_flash('success', 'Pesanan Pre-Order ' . $orderCode . ' berhasil dibuat! Silakan lakukan pembayaran dan unggah bukti transfer.');
                redirect('customer/pembayaran.php?order_id=' . $newOrderId);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal membuat pesanan: ' . $e->getMessage();
        }
    }
}

$pageTitle  = 'Checkout Pre-Order - ' . APP_NAME;
$layoutType = 'customer';
$activeMenu = 'keranjang';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <div class="mb-3">
      <a href="<?= e(url('customer/keranjang.php')) ?>" class="btn btn-sm btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Keranjang
      </a>
    </div>

    <h2 class="fw-bold mb-4">Checkout Pre-Order â€” <?= e($checkoutGroup['store_name']) ?></h2>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger border-0 rounded-3">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('customer/checkout.php?tenant_id=' . $tenantId)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="tenant_id" value="<?= $tenantId ?>">

      <div class="row g-4">
        <div class="col-lg-7">
          <div class="card-modern p-4 mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-calendar-event text-primary-brand me-2"></i>Jadwal Pengambilan</h5>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label fw-medium">Tanggal Pengambilan <span class="text-danger">*</span></label>
                <input type="date" name="tanggal_mengambil" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($tanggalAmbil) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Jam Pengambilan <span class="text-danger">*</span></label>
                <input type="time" name="jam_mengambil" class="form-control" value="<?= e($jamAmbil) ?>" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-medium">Lokasi Pickup Toko</label>
              <div class="p-3 bg-light rounded-3 small">
                <div class="fw-bold"><?= e($checkoutGroup['store_name']) ?></div>
                <div><?= e($checkoutGroup['alamat']) ?> &middot; Telp: <?= e($checkoutGroup['no_hp']) ?></div>
              </div>
            </div>
            <div>
              <label class="form-label fw-medium">Catatan Pesanan (Opsional)</label>
              <textarea name="notes" class="form-control" rows="3" placeholder="Contoh: Level pedas sedang, tulis ucapan di box kue, saus dipisah..."><?= e($notes) ?></textarea>
            </div>
          </div>

          <div class="card-modern p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-credit-card text-primary-brand me-2"></i>Metode Pembayaran</h5>
            <div class="d-flex flex-column gap-3">
              <?php
              $methods = [
                  'Transfer Bank'               => ['icon' => 'bi-bank', 'desc' => 'Transfer ke rekening toko & unggah bukti pembayaran.'],
                  'E-Wallet'                    => ['icon' => 'bi-phone', 'desc' => 'GoPay / OVO / DANA / ShopeePay & unggah bukti pembayaran.'],
                  'Bayar Tunai Saat Pengambilan' => ['icon' => 'bi-cash-coin', 'desc' => 'Bayar langsung di kasir toko saat jadwal pengambilan.'],
              ];
              ?>
              <?php foreach ($methods as $mName => $mInfo): ?>
                <label class="border rounded-3 p-3 d-flex align-items-start gap-3 cursor-pointer bg-white">
                  <input class="form-check-input mt-1" type="radio" name="metode_pembayaran" value="<?= e($mName) ?>"
                         <?= $metodeBayar === $mName ? 'checked' : '' ?> required>
                  <div>
                    <div class="fw-semibold"><i class="bi <?= e($mInfo['icon']) ?> text-primary-brand me-1"></i> <?= e($mName) ?></div>
                    <div class="small text-muted"><?= e($mInfo['desc']) ?></div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>

            <?php if (!empty($checkoutGroup['info_pembayaran'])): ?>
              <div class="alert alert-light border mt-3 mb-0 small">
                <div class="fw-semibold mb-1">Info Rekening / E-Wallet <?= e($checkoutGroup['store_name']) ?>:</div>
                <div class="text-secondary"><?= nl2br(e($checkoutGroup['info_pembayaran'])) ?></div>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card-modern p-4 sticky-top" style="top: 90px;">
            <h5 class="fw-bold mb-3">Ringkasan Pesanan</h5>
            <ul class="list-group list-group-flush mb-3">
              <?php foreach ($checkoutGroup['items'] as $it): ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                  <div>
                    <div class="fw-medium"><?= e($it['nama']) ?></div>
                    <div class="small text-muted"><?= (int)$it['qty'] ?> x <?= e(format_rupiah($it['harga'])) ?></div>
                  </div>
                  <span class="fw-semibold"><?= e(format_rupiah($it['subtotal'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>

            <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
              <span class="fw-bold">Total Pembayaran</span>
              <span class="h4 fw-bold text-primary-brand mb-0"><?= e(format_rupiah($checkoutGroup['subtotal'])) ?></span>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
              <i class="bi bi-bag-check me-1"></i> Buat Pesanan Pre-Order
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
