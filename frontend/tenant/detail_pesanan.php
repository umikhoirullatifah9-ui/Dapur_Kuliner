<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

$orderId = (int)($_GET['id'] ?? 0);

$stmtOrder = $pdo->prepare(
    "SELECT o.*, u.nama AS nama_customer, u.email AS email_customer, c.no_hp AS hp_customer, c.alamat AS alamat_customer,
            p.id AS payment_id, p.metode_pembayaran, p.jumlah_pembayaran, p.status_pembayaran,
            p.tanggal_pembayaran, p.bukti_pembayaran, p.catatan_verifikasi
     FROM orders o
     INNER JOIN customers c ON o.customer_id = c.id
     INNER JOIN users u ON c.users_id = u.id
     LEFT JOIN payment p ON p.order_id = o.id
     WHERE o.id = ? AND o.tenant_id = ?
     LIMIT 1"
);
$stmtOrder->execute([$orderId, $tenantId]);
$order = $stmtOrder->fetch();

if (!$order) {
    set_flash('danger', 'Pesanan tidak ditemukan atau bukan milik toko Anda.');
    redirect('tenant/pesanan.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $newStatus = trim($_POST['status'] ?? '');
    $allowed   = get_allowed_order_transitions($order['status']);

    if (!in_array($newStatus, $allowed, true)) {
        set_flash('danger', 'Perubahan status pesanan tidak sesuai alur yang diperbolehkan.');
        redirect('tenant/detail_pesanan.php?id=' . $orderId);
    }

    // Jika metode non-tunai dan ingin mulai diproses, pastikan pembayaran sudah berhasil
    if (
        $newStatus === 'Diproses'
        && $order['metode_pembayaran'] !== 'Bayar Tunai Saat Pengambilan'
        && $order['status_pembayaran'] !== 'Berhasil'
    ) {
        set_flash('warning', 'Verifikasi pembayaran terlebih dahulu sebelum memproses pesanan non-tunai.');
        redirect('tenant/detail_pesanan.php?id=' . $orderId);
    }

    $pdo->beginTransaction();
    try {
        $stmtUpd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND tenant_id = ?');
        $stmtUpd->execute([$newStatus, $orderId, $tenantId]);

        // Jika Bayar Tunai Saat Pengambilan dan status menjadi Selesai, otomatis tandai pembayaran Berhasil
        if ($newStatus === 'Selesai' && $order['metode_pembayaran'] === 'Bayar Tunai Saat Pengambilan' && $order['status_pembayaran'] !== 'Berhasil') {
            $pdo->prepare("UPDATE payment SET status_pembayaran = 'Berhasil', tanggal_pembayaran = COALESCE(tanggal_pembayaran, NOW()) WHERE order_id = ?")
                ->execute([$orderId]);
        }

        $pdo->commit();
        set_flash('success', 'Status pesanan berhasil diperbarui menjadi "' . $newStatus . '".');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Gagal memperbarui status pesanan.');
    }
    redirect('tenant/detail_pesanan.php?id=' . $orderId);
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

$allowedTransitions = get_allowed_order_transitions($order['status']);

$pageTitle  = 'Detail Pesanan ' . $order['order_kode'];
$layoutType = 'tenant';
$activeMenu = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="mb-3">
  <a href="<?= e(url('tenant/pesanan.php')) ?>" class="btn btn-sm btn-light border">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pesanan
  </a>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-modern p-4 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3 pb-3 border-bottom">
        <div>
          <span class="small text-muted">Kode Pesanan</span>
          <h4 class="fw-bold mb-0"><?= e($order['order_kode']) ?></h4>
          <span class="small text-muted">Dipesan pada <?= e(format_tanggal($order['tanggal_pemesanan'], true)) ?></span>
        </div>
        <div class="text-end">
          <?= order_status_badge($order['status']) ?>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-sm-6">
          <div class="bg-light rounded-3 p-3 h-100">
            <div class="small text-muted fw-semibold mb-1">Data Pelanggan</div>
            <div class="fw-bold"><?= e($order['nama_customer']) ?></div>
            <div class="small"><?= e($order['hp_customer']) ?></div>
            <div class="small text-muted"><?= e($order['alamat_customer']) ?></div>
          </div>
        </div>
        <div class="col-sm-6">
          <div class="bg-primary-soft rounded-3 p-3 h-100">
            <div class="small fw-semibold mb-1">Jadwal Pengambilan Pre-Order</div>
            <div class="fw-bold fs-5"><?= e(format_tanggal($order['tanggal_mengambil'])) ?></div>
            <div class="fw-semibold"><i class="bi bi-clock me-1"></i><?= e(format_waktu($order['jam_mengambil'])) ?></div>
          </div>
        </div>
      </div>

      <?php if (!empty($order['notes'])): ?>
        <div class="alert alert-light border rounded-3 mb-4">
          <div class="small fw-semibold text-muted mb-1">Catatan Pelanggan:</div>
          <div><?= nl2br(e($order['notes'])) ?></div>
        </div>
      <?php endif; ?>

      <h6 class="fw-bold mb-3">Rincian Item Pesanan</h6>
      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead>
            <tr>
              <th>Menu</th>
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
              <th colspan="3" class="text-end">Total Pesanan</th>
              <th class="text-end text-primary-brand fs-5"><?= e(format_rupiah($order['total_harga'])) ?></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <!-- Kontrol Status Pesanan -->
    <div class="card-modern p-4 mb-4">
      <h5 class="fw-bold mb-3">Perbarui Status Pesanan</h5>
      <?php if (empty($allowedTransitions)): ?>
        <p class="small text-muted mb-0">Pesanan sudah berstatus final (<strong><?= e($order['status']) ?></strong>) dan tidak dapat diubah lagi.</p>
      <?php else: ?>
        <form method="POST" action="<?= e(url('tenant/detail_pesanan.php?id=' . $orderId)) ?>">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label small fw-medium">Pilih Status Berikutnya</label>
            <select name="status" class="form-select" required>
              <?php foreach ($allowedTransitions as $nextSt): ?>
                <option value="<?= e($nextSt) ?>"><?= e($nextSt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-arrow-repeat me-1"></i> Update Status
          </button>
        </form>
      <?php endif; ?>
    </div>

    <!-- Info & Verifikasi Pembayaran -->
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3">Status Pembayaran</h5>
      <div class="mb-2 d-flex justify-content-between">
        <span class="text-muted small">Metode:</span>
        <span class="fw-semibold small"><?= e($order['metode_pembayaran'] ?? '-') ?></span>
      </div>
      <div class="mb-2 d-flex justify-content-between">
        <span class="text-muted small">Nominal:</span>
        <span class="fw-bold text-primary-brand"><?= e(format_rupiah($order['jumlah_pembayaran'] ?? $order['total_harga'])) ?></span>
      </div>
      <div class="mb-3 d-flex justify-content-between align-items-center">
        <span class="text-muted small">Status:</span>
        <?= payment_status_badge($order['status_pembayaran'] ?? 'Menunggu Pembayaran') ?>
      </div>

      <?php if (!empty($order['bukti_pembayaran'])): ?>
        <div class="mb-3">
          <div class="small text-muted mb-1">Bukti Pembayaran:</div>
          <a href="<?= e(url('bukti_pembayaran.php?id=' . (int)$order['payment_id'])) ?>">
            <img src="<?= e(asset_image($order['bukti_pembayaran'])) ?>" alt="Bukti Bayar" class="img-fluid rounded-3 border">
          </a>
        </div>
      <?php endif; ?>

      <?php if ($order['status_pembayaran'] === 'Menunggu Verifikasi' || $order['status_pembayaran'] === 'Menunggu Pembayaran'): ?>
        <a href="<?= e(url('tenant/pembayaran.php')) ?>" class="btn btn-outline-primary w-100 btn-sm">
          <i class="bi bi-shield-check me-1"></i> Kelola di Halaman Pembayaran
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
