<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $pid    = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE produk SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$pid]);
        set_flash('success', 'Status produk diperbarui.');
        redirect('admin/produk.php');
    }

    if ($action === 'delete') {
        $ref = $pdo->prepare('SELECT COUNT(*) FROM order_item WHERE produk_id = ?');
        $ref->execute([$pid]);
        if ((int)$ref->fetchColumn() > 0) {
            $pdo->prepare('UPDATE produk SET is_active = 0 WHERE id = ?')->execute([$pid]);
            set_flash('warning', 'Produk memiliki riwayat pesanan, sehingga dinonaktifkan.');
        } else {
            $stF = $pdo->prepare('SELECT foto FROM produk WHERE id = ? LIMIT 1');
            $stF->execute([$pid]);
            $fRow = $stF->fetch();
            if ($fRow) delete_uploaded_file($fRow['foto']);
            $pdo->prepare('DELETE FROM produk WHERE id = ?')->execute([$pid]);
            set_flash('success', 'Produk berhasil dihapus.');
        }
        redirect('admin/produk.php');
    }
}

$tenantFilter = (int)($_GET['tenant'] ?? 0);
$q            = trim($_GET['q'] ?? '');

$tenants = $pdo->query('SELECT id, store_name FROM tenants ORDER BY store_name ASC')->fetchAll();

$sql = "SELECT p.*, t.store_name, t.status AS tenant_status, k.nama AS nama_kategori
        FROM produk p
        INNER JOIN tenants t ON p.tenant_id = t.id
        INNER JOIN kategori k ON p.category_id = k.id
        WHERE 1=1";
$params = [];

if ($tenantFilter > 0) {
    $sql .= ' AND p.tenant_id = ?';
    $params[] = $tenantFilter;
}
if ($q !== '') {
    $sql .= ' AND (p.nama LIKE ? OR t.store_name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' ORDER BY p.tanggal_rilis DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle  = 'Data Produk';
$layoutType = 'admin';
$activeMenu = 'produk';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="card-modern p-4 mb-4">
  <form method="GET" action="<?= e(url('admin/produk.php')) ?>" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label small fw-medium">Cari Produk / Toko</label>
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Nama produk atau toko...">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Filter Tenant</label>
      <select name="tenant" class="form-select">
        <option value="0">Semua Tenant</option>
        <?php foreach ($tenants as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $tenantFilter === (int)$t['id'] ? 'selected' : '' ?>>
            <?= e($t['store_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-primary w-100">Filter</button>
      <?php if ($tenantFilter > 0 || $q !== ''): ?>
        <a href="<?= e(url('admin/produk.php')) ?>" class="btn btn-light border"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card-modern p-4">
  <h5 class="fw-bold mb-3">Seluruh Produk Tenant (<?= count($products) ?>)</h5>
  <div class="table-responsive">
    <table class="table table-modern mb-0">
      <thead>
        <tr>
          <th>Produk</th>
          <th>Toko Tenant</th>
          <th>Kategori</th>
          <th>Harga</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e(asset_image($p['foto'])) ?>" alt="" class="rounded-3 border" style="width:44px;height:44px;object-fit:cover;">
                <span class="fw-semibold"><?= e($p['nama']) ?></span>
              </div>
            </td>
            <td class="small"><?= e($p['store_name']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($p['nama_kategori']) ?></span></td>
            <td class="fw-semibold text-primary-brand"><?= e(format_rupiah($p['harga'])) ?></td>
            <td>
              <form method="POST" action="<?= e(url('admin/produk.php')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn btn-sm <?= (int)$p['is_active'] === 1 ? 'btn-success-subtle text-success border border-success-subtle' : 'btn-secondary-subtle text-secondary border' ?>">
                  <?= (int)$p['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                </button>
              </form>
            </td>
            <td class="text-end">
              <form id="delAProd<?= (int)$p['id'] ?>" method="POST" action="<?= e(url('admin/produk.php')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button type="button" class="btn btn-sm btn-outline-danger"
                        data-confirm-submit
                        data-confirm-form="delAProd<?= (int)$p['id'] ?>"
                        data-confirm-message="Hapus atau nonaktifkan produk '<?= e($p['nama']) ?>'?">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
