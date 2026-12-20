<?php
require_once __DIR__ . '/../backend/includes/auth.php';
require_login();

$paymentId = (int)($_GET['id'] ?? 0);

$sql = "SELECT p.*, o.order_kode, o.customer_id, o.tenant_id,
               t.store_name, u.nama AS nama_customer
        FROM payment p
        INNER JOIN orders o ON p.order_id = o.id
        INNER JOIN tenants t ON o.tenant_id = t.id
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN users u ON c.users_id = u.id
        WHERE p.id = ?
        LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([$paymentId]);
$payment = $stmt->fetch();

if (!$payment) {
    http_response_code(404);
    die('Bukti pembayaran tidak ditemukan.');
}

$role = $_SESSION['role'] ?? '';
if ($role === 'tenant' && (int)$payment['tenant_id'] !== (int)($_SESSION['tenant_id'] ?? 0)) {
    http_response_code(403);
    die('Anda tidak memiliki akses ke bukti pembayaran ini.');
}
if ($role === 'customer' && (int)$payment['customer_id'] !== (int)($_SESSION['customer_id'] ?? 0)) {
    http_response_code(403);
    die('Anda tidak memiliki akses ke bukti pembayaran ini.');
}
if (!in_array($role, ['admin', 'tenant', 'customer'], true)) {
    http_response_code(403);
    die('Anda tidak memiliki akses ke bukti pembayaran ini.');
}

$relativeFile = ltrim((string)$payment['bukti_pembayaran'], '/');
$filePath = ROOT_PATH . '/frontend/' . $relativeFile;

if (isset($_GET['download']) && $_GET['download'] === '1') {
    if (empty($relativeFile) || !str_starts_with($relativeFile, 'uploads/') || !file_exists($filePath) || !is_file($filePath)) {
        http_response_code(404);
        die('File bukti pembayaran tidak ditemukan.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $filePath);
    finfo_close($finfo);
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);
    header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="bukti-' . $payment['order_kode'] . '.' . $extension . '"');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
}

if ($role === 'admin') {
    $backUrl = url('admin/pembayaran.php');
} elseif ($role === 'tenant') {
    $backUrl = url('tenant/pembayaran.php');
} else {
    $backUrl = url('customer/pembayaran.php?order_id=' . (int)$payment['order_id']);
}

$pageTitle  = 'Bukti Pembayaran ' . $payment['order_kode'];
$layoutType = $role === 'tenant' || $role === 'admin' ? $role : 'customer';
$activeMenu = 'pembayaran';
include __DIR__ . '/includes/header.php';
?>
<section class="py-3 py-md-4 payment-proof-page">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
      <a href="<?= e($backUrl) ?>" class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Kembali
      </a>
      <?php if (!empty($relativeFile)): ?>
        <div class="d-flex gap-2">
          <a href="<?= e(url('bukti_pembayaran.php?id=' . $paymentId)) ?>" target="_blank" class="btn btn-light border">
            <i class="bi bi-arrows-fullscreen me-1"></i> Tab Baru
          </a>
          <a href="<?= e(url('bukti_pembayaran.php?id=' . $paymentId . '&download=1')) ?>" class="btn btn-primary">
            <i class="bi bi-download me-1"></i> Unduh
          </a>
        </div>
      <?php endif; ?>
    </div>

    <div class="row g-3 g-lg-4">
      <div class="col-lg-8">
        <div class="payment-proof-viewer card-modern">
          <?php if (!empty($relativeFile) && file_exists($filePath) && is_file($filePath)): ?>
            <img src="<?= e(url($relativeFile)) ?>" alt="Bukti pembayaran pesanan <?= e($payment['order_kode']) ?>">
          <?php else: ?>
            <div class="text-center py-5 text-muted">
              <i class="bi bi-image fs-1 d-block mb-2"></i>
              Bukti pembayaran tidak tersedia.
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card-modern payment-proof-details p-4">
          <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <h5 class="fw-bold mb-0">Detail Pembayaran</h5>
            <?= payment_status_badge($payment['status_pembayaran']) ?>
          </div>
          <dl class="payment-proof-meta mb-0">
            <div>
              <dt>Kode Pesanan</dt>
              <dd><?= e($payment['order_kode']) ?></dd>
            </div>
            <div>
              <dt>Toko</dt>
              <dd><?= e($payment['store_name']) ?></dd>
            </div>
            <div>
              <dt>Pelanggan</dt>
              <dd><?= e($payment['nama_customer']) ?></dd>
            </div>
            <div>
              <dt>Metode</dt>
              <dd><?= e($payment['metode_pembayaran']) ?></dd>
            </div>
            <div>
              <dt>Jumlah</dt>
              <dd class="text-primary-brand fw-bold"><?= e(format_rupiah($payment['jumlah_pembayaran'])) ?></dd>
            </div>
            <?php if (!empty($payment['tanggal_pembayaran'])): ?>
              <div>
                <dt>Tanggal</dt>
                <dd><?= e(format_tanggal($payment['tanggal_pembayaran'], true)) ?></dd>
              </div>
            <?php endif; ?>
            <?php if (!empty($payment['catatan_verifikasi'])): ?>
              <div>
                <dt>Catatan</dt>
                <dd><?= e($payment['catatan_verifikasi']) ?></dd>
              </div>
            <?php endif; ?>
          </dl>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
