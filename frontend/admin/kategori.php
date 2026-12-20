<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nama     = trim($_POST['nama'] ?? '');
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        if ($nama === '') {
            set_flash('danger', 'Nama kategori wajib diisi.');
        } else {
            $pdo->prepare('INSERT INTO kategori (tenant_id, nama) VALUES (?, ?)')
                ->execute([$tenantId > 0 ? $tenantId : null, $nama]);
            set_flash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
        }
        redirect('admin/kategori.php');
    }

    if ($action === 'update') {
        $id       = (int)($_POST['id'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        if ($nama !== '') {
            $pdo->prepare('UPDATE kategori SET nama = ?, tenant_id = ? WHERE id = ?')
                ->execute([$nama, $tenantId > 0 ? $tenantId : null, $id]);
            set_flash('success', 'Kategori diperbarui.');
        }
        redirect('admin/kategori.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = $pdo->prepare('SELECT COUNT(*) FROM produk WHERE category_id = ?');
        $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            set_flash('danger', 'Kategori tidak dapat dihapus karena masih memiliki produk.');
        } else {
            $pdo->prepare('DELETE FROM kategori WHERE id = ?')->execute([$id]);
            set_flash('success', 'Kategori berhasil dihapus.');
        }
        redirect('admin/kategori.php');
    }
}

$tenants = $pdo->query('SELECT id, store_name FROM tenants ORDER BY store_name ASC')->fetchAll();
$categories = $pdo->query(
    "SELECT k.*, t.store_name, (SELECT COUNT(*) FROM produk p WHERE p.category_id = k.id) AS total_produk
     FROM kategori k
     LEFT JOIN tenants t ON k.tenant_id = t.id
     ORDER BY k.tanggal_dibuat DESC"
)->fetchAll();

$editCat = null;
if (isset($_GET['edit'])) {
    $stEd = $pdo->prepare('SELECT * FROM kategori WHERE id = ? LIMIT 1');
    $stEd->execute([(int)$_GET['edit']]);
    $editCat = $stEd->fetch();
}

$pageTitle  = 'Data Kategori';
$layoutType = 'admin';
$activeMenu = 'kategori';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3"><?= $editCat ? 'Edit Kategori' : 'Tambah Kategori' ?></h5>
      <form method="POST" action="<?= e(url('admin/kategori.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editCat ? 'update' : 'create' ?>">
        <?php if ($editCat): ?><input type="hidden" name="id" value="<?= (int)$editCat['id'] ?>"><?php endif; ?>
        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Kategori</label>
          <input type="text" name="nama" class="form-control" value="<?= e($editCat['nama'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Pemilik Tenant (Opsional)</label>
          <select name="tenant_id" class="form-select">
            <option value="0">Global (Semua Toko)</option>
            <?php foreach ($tenants as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= ((int)($editCat['tenant_id'] ?? 0) === (int)$t['id']) ? 'selected' : '' ?>>
                <?= e($t['store_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-grow-1"><?= $editCat ? 'Simpan' : 'Tambah' ?></button>
          <?php if ($editCat): ?><a href="<?= e(url('admin/kategori.php')) ?>" class="btn btn-light border">Batal</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3">Daftar Kategori Lintas Tenant (<?= count($categories) ?>)</h5>
      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead><tr><th>Kategori</th><th>Toko Tenant</th><th>Produk</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td class="fw-semibold"><?= e($c['nama']) ?></td>
                <td class="small"><?= e($c['store_name'] ?? 'Global') ?></td>
                <td><span class="badge bg-primary-soft rounded-pill"><?= (int)$c['total_produk'] ?> Produk</span></td>
                <td class="text-end text-nowrap">
                  <a href="<?= e(url('admin/kategori.php?edit=' . (int)$c['id'])) ?>" class="btn btn-sm btn-light border me-1"><i class="bi bi-pencil"></i></a>
                  <form id="delAKat<?= (int)$c['id'] ?>" method="POST" action="<?= e(url('admin/kategori.php')) ?>" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-confirm-submit
                            data-confirm-form="delAKat<?= (int)$c['id'] ?>"
                            data-confirm-message="Hapus kategori '<?= e($c['nama']) ?>'?">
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
