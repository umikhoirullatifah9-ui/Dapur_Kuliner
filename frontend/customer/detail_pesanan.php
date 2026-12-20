<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$customerProfile = require_customer_access($pdo);
$customerId      = (int)$customerProfile['id'];

$orderId = (int)($_GET['id'] ?? 0);

$stmtOrder = $pdo->prepare(
    "SELECT o.*, t.store_name, t.alamat AS tenant_alamat, t.no_hp AS tenant_hp, t.logo AS tenant_logo,
            p.id AS payment_id, p.metode_pembayaran, p.jumlah_pembayaran, p.status_pembayaran, p.tanggal_pembayaran,
            p.bukti_pembayaran, p.catatan_verifikasi
     FROM orders o
     INNER JOIN tenants t ON o.tenant_id = t.id
     LEFT JOIN payment p ON p.order_id = o.id
     WHERE o.id = ? AND o.customer_id = ?
     LIMIT 1"
);
$stmtOrder->execute([$orderId, $customerId]);
$order = $stmtOrder->fetch();

if (!$order) {
    set_flash('danger', 'Pesanan tidak ditemukan atau bukan milik akun Anda.');
    redirect('customer/pesanan.php');
}

$stmtItems = $pdo->prepare('SELECT * FROM order_item WHERE order_id = ?');
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();
foreach ($items as &$item) {
    $stmtItemToppings = $pdo->prepare(
        'SELECT nama_topping, harga FROM order_item_topping WHERE order_item_id = ?'
    );
    $stmtItemToppings->execute([(int)$item['id']]);
    $item['toppings'] = $stmtItemToppings->fetchAll();
}
unset($item);

// Langkah visual pre-order
$flowSteps = ['Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Diproses', 'Siap Diambil', 'Selesai'];
$currentIdx = array_search($order['status'], $flowSteps, true);

$pageTitle  = 'Detail Pesanan ' . $order['order_kode'];
$layoutType = 'customer';
$activeMenu = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
      <a href="<?= e(url('customer/pesanan.php')) ?>" class="btn btn-sm btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pesanan Saya
      </a>
      <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-printer me-1"></i> Cetak Bukti Pre-Order
      </button>
    </div>

    <!-- Tracker Status Pre-Order -->
    <div class="card-modern p-4 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
        <div>
          <span class="small text-muted">Kode Pre-Order</span>
          <h4 class="fw-bold mb-0"><?= e($order['order_kode']) ?></h4>
          <span class="small text-muted">Dipesan <?= e(format_tanggal($order['tanggal_pemesanan'], true)) ?></span>
        </div>
        <div><?= order_status_badge($order['status']) ?></div>
      </div>

      <?php if ($order['status'] === 'Dibatalkan'): ?>
        <div class="alert alert-danger border-0 mb-0">
          <i class="bi bi-x-circle-fill me-2"></i>Pesanan ini telah dibatalkan.
        </div>
      <?php else: ?>
        <div class="po-timeline">
          <?php foreach ($flowSteps as $idx => $stepName): ?>
            <?php
            $cls = '';
            if ($currentIdx !== false) {
                if ($idx < $currentIdx) $cls = 'done';
                elseif ($idx === $currentIdx) $cls = 'current';
            }
            ?>
            <div class="po-step <?= $cls ?>">
              <div class="po-step-dot">
                <?php if ($cls === 'done'): ?>
                  <i class="bi bi-check-lg"></i>
                <?php else: ?>
                  <?= $idx + 1 ?>
                <?php endif; ?>
              </div>
              <div class="small fw-medium d-none d-sm-block"><?= e($stepName) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card-modern p-4">
          <h5 class="fw-bold mb-3">Rincian Menu Pesanan</h5>
          <div class="table-responsive">
            <table class="table table-modern mb-0">
              <thead>
                <tr>
                  <th>Produk</th>
                  <th class="text-end">Harga</th>
                  <th class="text-center">Qty</th>
                  <th class="text-end">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $it): ?>
                  <tr>
                    <td class="fw-medium">
                      <?= e($it['nama_produk']) ?>
                      <?php if (!empty($it['toppings'])): ?>
                        <div class="small text-muted mt-1">
                          <?php foreach ($it['toppings'] as $top): ?>
                            <span class="d-block">+ <?= e($top['nama_topping']) ?> (<?= e(format_rupiah($top['harga'])) ?>)</span>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td class="text-end"><?= e(format_rupiah($it['harga'])) ?></td>
                    <td class="text-center"><?= (int)$it['jumlah'] ?></td>
                    <td class="text-end fw-semibold"><?= e(format_rupiah($it['subtotal'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="3" class="text-end">Total Harga</th>
                  <th class="text-end text-primary-brand fs-5"><?= e(format_rupiah($order['total_harga'])) ?></th>
                </tr>
              </tfoot>
            </table>
          </div>

          <?php if (!empty($order['notes'])): ?>
            <div class="alert alert-light border rounded-3 mt-4 mb-0">
              <div class="small fw-semibold text-muted mb-1">Catatan Pesanan:</div>
              <?= nl2br(e($order['notes'])) ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card-modern p-4 mb-4">
          <h5 class="fw-bold mb-3">Jadwal &amp; Lokasi Pickup</h5>
          <div class="bg-primary-soft rounded-3 p-3 mb-3">
            <div class="small text-muted">Jadwal Pengambilan</div>
            <div class="fw-bold fs-5"><?= e(format_tanggal($order['tanggal_mengambil'])) ?></div>
            <div class="fw-semibold"><i class="bi bi-clock me-1"></i><?= e(format_waktu($order['jam_mengambil'])) ?></div>
          </div>
          <div class="d-flex align-items-center gap-3">
            <img src="<?= e(asset_image($order['tenant_logo'], 'assets/images/placeholder_food.svg')) ?>" alt="" class="store-logo-sm">
            <div>
              <div class="fw-bold"><?= e($order['store_name']) ?></div>
              <div class="small text-muted"><?= e($order['tenant_alamat']) ?></div>
              <div class="small text-muted">Telp: <?= e($order['tenant_hp']) ?></div>
            </div>
          </div>
        </div>

        <div class="card-modern p-4">
          <h5 class="fw-bold mb-3">Pembayaran</h5>
          <div class="mb-2 d-flex justify-content-between">
            <span class="text-muted small">Metode</span>
            <span class="fw-semibold small"><?= e($order['metode_pembayaran'] ?? '-') ?></span>
          </div>
          <div class="mb-2 d-flex justify-content-between">
            <span class="text-muted small">Jumlah</span>
            <span class="fw-bold text-primary-brand"><?= e(format_rupiah($order['jumlah_pembayaran'] ?? $order['total_harga'])) ?></span>
          </div>
          <div class="mb-3 d-flex justify-content-between align-items-center">
            <span class="text-muted small">Status</span>
            <?= payment_status_badge($order['status_pembayaran'] ?? 'Menunggu Pembayaran') ?>
          </div>

          <?php if (!empty($order['catatan_verifikasi'])): ?>
            <div class="alert alert-light border small mb-3">
              <strong>Catatan Toko:</strong> <?= e($order['catatan_verifikasi']) ?>
            </div>
          <?php endif; ?>

          <?php if (($order['metode_pembayaran'] ?? '') !== 'Bayar Tunai Saat Pengambilan' && ($order['status_pembayaran'] ?? '') !== 'Berhasil' && $order['status'] !== 'Dibatalkan'): ?>
            <a href="<?= e(url('customer/pembayaran.php?order_id=' . $orderId)) ?>" class="btn btn-primary w-100 no-print">
              <i class="bi bi-cloud-upload me-1"></i> Bayar / Unggah Bukti
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
