<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $paymentId = (int)($_POST['payment_id'] ?? 0);
    $decision  = $_POST['decision'] ?? '';
    $catatan   = trim($_POST['catatan_verifikasi'] ?? '');

    if (!in_array($decision, ['Berhasil', 'Ditolak'], true)) {
        set_flash('danger', 'Keputusan verifikasi tidak valid.');
        redirect('tenant/pembayaran.php');
    }

    // Pastikan payment milik order dari tenant yang sedang login
    $stmtCheck = $pdo->prepare(
        "SELECT p.*, o.id AS ord_id, o.status AS order_status
         FROM payment p
         INNER JOIN orders o ON p.order_id = o.id
         WHERE p.id = ? AND o.tenant_id = ?
         LIMIT 1"
    );
    $stmtCheck->execute([$paymentId, $tenantId]);
    $payRow = $stmtCheck->fetch();

    if (!$payRow) {
        set_flash('danger', 'Data pembayaran tidak ditemukan atau bukan milik toko Anda.');
        redirect('tenant/pembayaran.php');
    }

    $pdo->beginTransaction();
    try {
        $stmtUpd = $pdo->prepare(
            "UPDATE payment
             SET status_pembayaran = ?,
                 tanggal_pembayaran = COALESCE(tanggal_pembayaran, NOW()),
                 catatan_verifikasi = ?
             WHERE id = ?"
        );
        $stmtUpd->execute([$decision, $catatan, $paymentId]);

        if ($decision === 'Berhasil' && in_array($payRow['order_status'], ['Menunggu Pembayaran', 'Menunggu Konfirmasi'], true)) {
            $pdo->prepare("UPDATE orders SET status = 'Diproses' WHERE id = ? AND tenant_id = ?")
                ->execute([(int)$payRow['ord_id'], $tenantId]);
        } elseif ($decision === 'Ditolak' && $payRow['order_status'] === 'Menunggu Konfirmasi') {
            $pdo->prepare("UPDATE orders SET status = 'Menunggu Pembayaran' WHERE id = ? AND tenant_id = ?")
                ->execute([(int)$payRow['ord_id'], $tenantId]);
        }

        $pdo->commit();
        set_flash('success', 'Status pembayaran berhasil diverifikasi sebagai "' . $decision . '".');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Gagal memverifikasi pembayaran.');
    }
    redirect('tenant/pembayaran.php');
}

$filter = trim($_GET['status'] ?? '');
$sql = "SELECT p.*, o.order_kode, o.tanggal_mengambil, o.jam_mengambil, o.status AS order_status,
               u.nama AS nama_customer
        FROM payment p
        INNER JOIN orders o ON p.order_id = o.id
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN users u ON c.users_id = u.id
        WHERE o.tenant_id = ?";
$params = [$tenantId];

if ($filter !== '') {
    $sql .= " AND p.status_pembayaran = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY FIELD(p.status_pembayaran, 'Menunggu Verifikasi', 'Menunggu Pembayaran', 'Berhasil', 'Ditolak'), p.id DESC";

$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$payments = $stmtList->fetchAll();

$pageTitle  = 'Verifikasi Pembayaran - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'pembayaran';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="card-modern p-3 mb-4">
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(url('tenant/pembayaran.php')) ?>" class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-light border' ?>">Semua</a>
    <?php foreach (['Menunggu Verifikasi', 'Menunggu Pembayaran', 'Berhasil', 'Ditolak'] as $st): ?>
      <a href="<?= e(url('tenant/pembayaran.php?status=' . urlencode($st))) ?>"
         class="btn btn-sm <?= $filter === $st ? 'btn-primary' : 'btn-light border' ?>">
        <?= e($st) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card-modern p-4">
  <div class="table-responsive">
    <table class="table table-modern mb-0">
      <thead>
        <tr>
          <th>Kode Order</th>
          <th>Pelanggan</th>
          <th>Metode</th>
          <th>Jumlah</th>
          <th>Bukti Bayar</th>
          <th>Status</th>
          <th>Verifikasi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data pembayaran.</td></tr>
        <?php else: ?>
          <?php foreach ($payments as $pay): ?>
            <tr>
              <td>
                <a href="<?= e(url('tenant/detail_pesanan.php?id=' . (int)$pay['order_id'])) ?>" class="fw-bold text-decoration-none cell-nowrap">
                  <?= e($pay['order_kode']) ?>
                </a>
                <div class="small text-muted cell-nowrap">Ambil: <?= e(format_tanggal($pay['tanggal_mengambil'])) ?></div>
              </td>
              <td><span class="cell-truncate" title="<?= e($pay['nama_customer']) ?>"><?= e($pay['nama_customer']) ?></span></td>
              <td>
                <div><?= e($pay['metode_pembayaran']) ?></div>
                <div class="small text-muted cell-nowrap"><?= e(format_tanggal($pay['tanggal_pembayaran'], true)) ?></div>
              </td>
              <td class="fw-bold cell-nowrap"><?= e(format_rupiah($pay['jumlah_pembayaran'])) ?></td>
              <td>
                <?php if (!empty($pay['bukti_pembayaran'])): ?>
                  <a href="<?= e(url('bukti_pembayaran.php?id=' . (int)$pay['id'])) ?>" class="btn btn-sm btn-outline-secondary cell-nowrap">
                    <i class="bi bi-image me-1"></i>Lihat Bukti
                  </a>
                <?php else: ?>
                  <span class="small text-muted">-</span>
                <?php endif; ?>
              </td>
              <td>
                <?= payment_status_badge($pay['status_pembayaran']) ?>
                <?php if (!empty($pay['catatan_verifikasi'])): ?>
                  <div class="small text-muted mt-1"><?= e($pay['catatan_verifikasi']) ?></div>
                <?php endif; ?>
              </td>
              <td style="min-width: 240px;">
                <?php if ($pay['order_status'] !== 'Dibatalkan' && $pay['status_pembayaran'] !== 'Berhasil'): ?>
                  <form method="POST" action="<?= e(url('tenant/pembayaran.php')) ?>" class="d-flex flex-column gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="payment_id" value="<?= (int)$pay['id'] ?>">
                    <input type="text" name="catatan_verifikasi" class="form-control form-control-sm" placeholder="Catatan verifikasi (opsional)">
                    <div class="d-flex gap-1">
                      <button type="submit" name="decision" value="Berhasil" class="btn btn-sm btn-success flex-grow-1">
                        <i class="bi bi-check-lg"></i> Terima
                      </button>
                      <button type="submit" name="decision" value="Ditolak" class="btn btn-sm btn-outline-danger flex-grow-1">
                        <i class="bi bi-x-lg"></i> Tolak
                      </button>
                    </div>
                  </form>
                <?php else: ?>
                  <span class="small text-muted">Selesai diverifikasi</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
