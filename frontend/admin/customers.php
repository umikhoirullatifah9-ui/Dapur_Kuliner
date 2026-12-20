<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $cid    = (int)($_POST['id'] ?? 0);
        $nama   = trim($_POST['nama'] ?? '');
        $noHp   = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        $stC = $pdo->prepare('SELECT users_id FROM customers WHERE id = ? LIMIT 1');
        $stC->execute([$cid]);
        $cRow = $stC->fetch();
        if ($cRow && $nama !== '') {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$nama, (int)$cRow['users_id']]);
                $pdo->prepare('UPDATE customers SET no_hp = ?, alamat = ? WHERE id = ?')->execute([$noHp, $alamat, $cid]);
                $pdo->commit();
                set_flash('success', 'Data pelanggan diperbarui.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('danger', 'Gagal memperbarui pelanggan.');
            }
        }
        redirect('admin/customers.php');
    }

    if ($action === 'delete') {
        $cid = (int)($_POST['id'] ?? 0);
        $stC = $pdo->prepare('SELECT users_id FROM customers WHERE id = ? LIMIT 1');
        $stC->execute([$cid]);
        $cRow = $stC->fetch();
        if ($cRow) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$cRow['users_id']]);
            set_flash('success', 'Data pelanggan dan akunnya berhasil dihapus.');
        }
        redirect('admin/customers.php');
    }
}

$editCust = null;
if (isset($_GET['edit'])) {
    $stEd = $pdo->prepare(
        'SELECT c.*, u.nama, u.email FROM customers c INNER JOIN users u ON c.users_id = u.id WHERE c.id = ? LIMIT 1'
    );
    $stEd->execute([(int)$_GET['edit']]);
    $editCust = $stEd->fetch();
}

$customers = $pdo->query(
    "SELECT c.*, u.nama, u.email, u.created_at,
            (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS total_order,
            (SELECT COALESCE(SUM(o.total_harga), 0) FROM orders o WHERE o.customer_id = c.id AND o.status != 'Dibatalkan') AS total_belanja
     FROM customers c
     INNER JOIN users u ON c.users_id = u.id
     ORDER BY u.created_at DESC"
)->fetchAll();

$pageTitle  = 'Data Pelanggan';
$layoutType = 'admin';
$activeMenu = 'customers';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="row g-4">
  <?php if ($editCust): ?>
    <div class="col-lg-4">
      <div class="card-modern p-4">
        <h5 class="fw-bold mb-3">Edit Pelanggan</h5>
        <form method="POST" action="<?= e(url('admin/customers.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$editCust['id'] ?>">
          <div class="mb-3">
            <label class="form-label small fw-medium">Nama</label>
            <input type="text" name="nama" class="form-control" value="<?= e($editCust['nama']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Email</label>
            <input type="email" class="form-control" value="<?= e($editCust['email']) ?>" disabled>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($editCust['no_hp']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Alamat</label>
            <textarea name="alamat" class="form-control" rows="2" required><?= e($editCust['alamat']) ?></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Simpan</button>
            <a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-light border">Batal</a>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <div class="<?= $editCust ? 'col-lg-8' : 'col-12' ?>">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3">Daftar Pelanggan (<?= count($customers) ?>)</h5>
      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead>
            <tr>
              <th>Pelanggan</th>
              <th>Kontak &amp; Alamat</th>
              <th>Pesanan</th>
              <th>Nilai Transaksi</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($customers as $c): ?>
              <tr>
                <td>
                  <div class="fw-bold"><?= e($c['nama']) ?></div>
                  <div class="small text-muted"><?= e($c['email']) ?></div>
                </td>
                <td class="small">
                  <div><?= e($c['no_hp']) ?></div>
                  <div class="text-muted"><?= e($c['alamat']) ?></div>
                </td>
                <td><span class="badge bg-primary-soft rounded-pill"><?= (int)$c['total_order'] ?> Order</span></td>
                <td class="fw-semibold text-success"><?= e(format_rupiah($c['total_belanja'])) ?></td>
                <td class="text-end text-nowrap">
                  <a href="<?= e(url('admin/customers.php?edit=' . (int)$c['id'])) ?>" class="btn btn-sm btn-light border me-1"><i class="bi bi-pencil"></i></a>
                  <form id="delCust<?= (int)$c['id'] ?>" method="POST" action="<?= e(url('admin/customers.php')) ?>" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-confirm-submit
                            data-confirm-form="delCust<?= (int)$c['id'] ?>"
                            data-confirm-message="Hapus pelanggan '<?= e($c['nama']) ?>' beserta seluruh riwayat pesanannya?">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
