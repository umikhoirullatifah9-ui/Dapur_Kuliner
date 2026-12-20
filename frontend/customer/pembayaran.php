<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$customerProfile = require_customer_access($pdo);
$customerId      = (int)$customerProfile['id'];

$orderId = (int)($_GET['order_id'] ?? ($_POST['order_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $stmtOrd = $pdo->prepare(
        "SELECT o.*, p.id AS payment_id, p.metode_pembayaran, p.status_pembayaran, p.bukti_pembayaran
         FROM orders o
         INNER JOIN payment p ON p.order_id = o.id
         WHERE o.id = ? AND o.customer_id = ?
         LIMIT 1"
    );
    $stmtOrd->execute([$orderId, $customerId]);
    $ord = $stmtOrd->fetch();

    if (!$ord) {
        set_flash('danger', 'Pesanan tidak ditemukan atau bukan milik akun Anda.');
        redirect('customer/pesanan.php');
    }

    if ($ord['status'] === 'Dibatalkan') {
        set_flash('danger', 'Pesanan sudah dibatalkan sehingga tidak dapat mengunggah bukti pembayaran.');
        redirect('customer/pembayaran.php?order_id=' . $orderId);
    }

    if ($ord['metode_pembayaran'] === 'Bayar Tunai Saat Pengambilan') {
        set_flash('info', 'Pesanan ini menggunakan metode Bayar Tunai Saat Pengambilan.');
        redirect('customer/detail_pesanan.php?id=' . $orderId);
    }

    if (!isset($_FILES['bukti_pembayaran']) || $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_NO_FILE) {
        set_flash('danger', 'Pilih file gambar bukti pembayaran terlebih dahulu.');
        redirect('customer/pembayaran.php?order_id=' . $orderId);
    }

    $upload = upload_image_file($_FILES['bukti_pembayaran'], 'payments', 'pay_o' . $orderId);
    if (!$upload['success']) {
        set_flash('danger', $upload['error']);
        redirect('customer/pembayaran.php?order_id=' . $orderId);
    }

    $pdo->beginTransaction();
    try {
        delete_uploaded_file($ord['bukti_pembayaran']);

        $stmtPay = $pdo->prepare(
            "UPDATE payment
             SET bukti_pembayaran = ?,
                 status_pembayaran = 'Menunggu Verifikasi',
                 tanggal_pembayaran = NOW(),
                 catatan_verifikasi = NULL
             WHERE id = ?"
        );
        $stmtPay->execute([$upload['path'], (int)$ord['payment_id']]);

        if ($ord['status'] === 'Menunggu Pembayaran') {
            $pdo->prepare("UPDATE orders SET status = 'Menunggu Konfirmasi' WHERE id = ? AND customer_id = ?")
                ->execute([$orderId, $customerId]);
        }

        $pdo->commit();
        set_flash('success', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi toko.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Gagal menyimpan bukti pembayaran.');
    }
    redirect('customer/pembayaran.php?order_id=' . $orderId);
}

$selectedOrder = null;
if ($orderId > 0) {
    $stmtSel = $pdo->prepare(
        "SELECT o.*, t.store_name, t.info_pembayaran,
                p.metode_pembayaran, p.jumlah_pembayaran, p.status_pembayaran,
                p.tanggal_pembayaran, p.bukti_pembayaran, p.catatan_verifikasi
         FROM orders o
         INNER JOIN tenants t ON o.tenant_id = t.id
         INNER JOIN payment p ON p.order_id = o.id
         WHERE o.id = ? AND o.customer_id = ?
         LIMIT 1"
    );
    $stmtSel->execute([$orderId, $customerId]);
    $selectedOrder = $stmtSel->fetch();
}

// Daftar seluruh pembayaran milik customer ini
$stmtAll = $pdo->prepare(
    "SELECT p.*, o.order_kode, o.status AS order_status, t.store_name
     FROM payment p
     INNER JOIN orders o ON p.order_id = o.id
     INNER JOIN tenants t ON o.tenant_id = t.id
     WHERE o.customer_id = ?
     ORDER BY p.id DESC"
);
$stmtAll->execute([$customerId]);
$allPayments = $stmtAll->fetchAll();

$pageTitle  = 'Pembayaran - ' . APP_NAME;
$layoutType = 'customer';
$activeMenu = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <?= render_flash() ?>

    <?php if ($selectedOrder): ?>
      <div class="mb-3">
        <a href="<?= e(url('customer/detail_pesanan.php?id=' . (int)$selectedOrder['id'])) ?>" class="btn btn-sm btn-light border">
          <i class="bi bi-arrow-left me-1"></i> Detail Pesanan
        </a>
      </div>

      <div class="row g-4 mb-5">
        <div class="col-lg-6">
          <div class="card-modern p-4 h-100">
            <h5 class="fw-bold mb-3">Instruksi Pembayaran</h5>
            <div class="mb-2 d-flex justify-content-between">
              <span class="text-muted">Kode Pesanan</span>
              <span class="fw-bold"><?= e($selectedOrder['order_kode']) ?></span>
            </div>
            <div class="mb-2 d-flex justify-content-between">
              <span class="text-muted">Toko Tujuan</span>
              <span class="fw-semibold"><?= e($selectedOrder['store_name']) ?></span>
            </div>
            <div class="mb-2 d-flex justify-content-between">
              <span class="text-muted">Metode</span>
              <span class="fw-semibold"><?= e($selectedOrder['metode_pembayaran']) ?></span>
            </div>
            <div class="mb-3 d-flex justify-content-between align-items-center">
              <span class="text-muted">Status Pembayaran</span>
              <?= payment_status_badge($selectedOrder['status_pembayaran']) ?>
            </div>

            <div class="p-3 bg-primary-soft rounded-3 mb-3 text-center">
              <div class="small text-muted">Total yang Harus Dibayar</div>
              <div class="h3 fw-bold text-primary-brand mb-0"><?= e(format_rupiah($selectedOrder['jumlah_pembayaran'])) ?></div>
            </div>

            <?php if (!empty($selectedOrder['info_pembayaran'])): ?>
              <div class="alert alert-light border small mb-0">
                <div class="fw-bold mb-1">Rekening / E-Wallet <?= e($selectedOrder['store_name']) ?>:</div>
                <?= nl2br(e($selectedOrder['info_pembayaran'])) ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($selectedOrder['catatan_verifikasi'])): ?>
              <div class="alert alert-info border-0 small mt-3 mb-0">
                <strong>Catatan Toko:</strong> <?= e($selectedOrder['catatan_verifikasi']) ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card-modern p-4 h-100">
            <h5 class="fw-bold mb-3">Unggah Bukti Pembayaran</h5>
            <?php if ($selectedOrder['metode_pembayaran'] === 'Bayar Tunai Saat Pengambilan'): ?>
              <div class="alert alert-info border-0">
                Pesanan Anda menggunakan metode <strong>Bayar Tunai Saat Pengambilan</strong>. Pembayaran dilakukan langsung saat mengambil makanan pada <?= e(format_tanggal($selectedOrder['tanggal_mengambil'])) ?> pukul <?= e(format_waktu($selectedOrder['jam_mengambil'])) ?>.
              </div>
            <?php elseif ($selectedOrder['status_pembayaran'] === 'Berhasil'): ?>
              <div class="alert alert-success border-0">
                <i class="bi bi-check-circle-fill me-1"></i> Pembayaran Anda sudah diverifikasi <strong>Berhasil</strong> oleh toko.
              </div>
              <?php if (!empty($selectedOrder['bukti_pembayaran'])): ?>
                <?php
                  $paymentPreviewStmt = $pdo->prepare('SELECT id FROM payment WHERE order_id = ? LIMIT 1');
                  $paymentPreviewStmt->execute([(int)$selectedOrder['id']]);
                  $paymentPreview = $paymentPreviewStmt->fetch();
                ?>
                <?php if ($paymentPreview): ?>
                  <a href="<?= e(url('bukti_pembayaran.php?id=' . (int)$paymentPreview['id'])) ?>">
                    <img src="<?= e(asset_image($selectedOrder['bukti_pembayaran'])) ?>" alt="Bukti Bayar" class="img-fluid rounded-3 border payment-proof-thumb">
                  </a>
                <?php endif; ?>
              <?php endif; ?>
            <?php elseif ($selectedOrder['status'] === 'Dibatalkan'): ?>
              <div class="alert alert-danger border-0">Pesanan telah dibatalkan.</div>
            <?php else: ?>
              <form method="POST" action="<?= e(url('customer/pembayaran.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$selectedOrder['id'] ?>">
                <div class="mb-3">
                  <label class="form-label fw-medium">Pilih File Bukti Transfer (JPG, PNG, WEBP, maks 2MB)</label>
                  <input type="file" name="bukti_pembayaran" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview-target="payPreview" required>
                </div>
                <div class="mb-3">
                  <img id="payPreview"
                       src="<?= e(!empty($selectedOrder['bukti_pembayaran']) ? asset_image($selectedOrder['bukti_pembayaran']) : '') ?>"
                       alt="Preview Bukti"
                       class="img-fluid rounded-3 border <?= empty($selectedOrder['bukti_pembayaran']) ? 'd-none' : '' ?>"
                       style="max-height:220px;">
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="bi bi-cloud-upload me-1"></i> Kirim Bukti Pembayaran
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3">Riwayat Pembayaran Saya</h5>
      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead>
            <tr>
              <th>Kode Order</th>
              <th>Toko</th>
              <th>Metode</th>
              <th>Nominal</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($allPayments)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat pembayaran.</td></tr>
            <?php else: ?>
              <?php foreach ($allPayments as $pay): ?>
                <tr>
                  <td class="fw-bold"><?= e($pay['order_kode']) ?></td>
                  <td><?= e($pay['store_name']) ?></td>
                  <td><?= e($pay['metode_pembayaran']) ?></td>
                  <td class="fw-semibold"><?= e(format_rupiah($pay['jumlah_pembayaran'])) ?></td>
                  <td><?= payment_status_badge($pay['status_pembayaran']) ?></td>
                  <td class="text-end">
                    <a href="<?= e(url('customer/pembayaran.php?order_id=' . (int)$pay['order_id'])) ?>" class="btn btn-sm btn-outline-primary">
                      Lihat / Unggah
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
