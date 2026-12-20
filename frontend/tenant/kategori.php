<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nama = trim($_POST['nama'] ?? '');
        if ($nama === '') {
            set_flash('danger', 'Nama kategori wajib diisi.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO kategori (tenant_id, nama) VALUES (?, ?)');
            $stmt->execute([$tenantId, $nama]);
            set_flash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
        }
        redirect('tenant/kategori.php');
    }

    if ($action === 'update') {
        $katId = (int)($_POST['id'] ?? 0);
        $nama  = trim($_POST['nama'] ?? '');
        if ($nama === '') {
            set_flash('danger', 'Nama kategori wajib diisi.');
        } else {
            $stmt = $pdo->prepare('UPDATE kategori SET nama = ? WHERE id = ? AND tenant_id = ?');
            $stmt->execute([$nama, $katId, $tenantId]);
            if ($stmt->rowCount() > 0) {
                set_flash('success', 'Kategori berhasil diperbarui.');
            } else {
                set_flash('warning', 'Tidak ada perubahan atau kategori bukan milik toko Anda.');
            }
        }
        redirect('tenant/kategori.php');
    }

    if ($action === 'delete') {
        $katId = (int)($_POST['id'] ?? 0);
        $stmtOwner = $pdo->prepare('SELECT id FROM kategori WHERE id = ? AND tenant_id = ? LIMIT 1');
        $stmtOwner->execute([$katId, $tenantId]);
        if (!$stmtOwner->fetch()) {
            set_flash('danger', 'Kategori tidak ditemukan atau bukan milik toko Anda.');
            redirect('tenant/kategori.php');
        }

        $stmtUsed = $pdo->prepare('SELECT COUNT(*) FROM produk WHERE category_id = ?');
        $stmtUsed->execute([$katId]);
        if ((int)$stmtUsed->fetchColumn() > 0) {
            set_flash('danger', 'Kategori tidak dapat dihapus karena masih digunakan oleh produk.');
        } else {
            $stmtDel = $pdo->prepare('DELETE FROM kategori WHERE id = ? AND tenant_id = ?');
            $stmtDel->execute([$katId, $tenantId]);
            set_flash('success', 'Kategori berhasil dihapus.');
        }
        redirect('tenant/kategori.php');
    }
}

$stmtList = $pdo->prepare(
    "SELECT k.*, (SELECT COUNT(*) FROM produk p WHERE p.category_id = k.id AND p.tenant_id = ?) AS total_produk
     FROM kategori k
     WHERE k.tenant_id = ?
     ORDER BY k.tanggal_dibuat DESC"
);
$stmtList->execute([$tenantId, $tenantId]);
$categories = $stmtList->fetchAll();

$editCat = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $pdo->prepare('SELECT * FROM kategori WHERE id = ? AND tenant_id = ? LIMIT 1');
    $stmtEdit->execute([$editId, $tenantId]);
    $editCat = $stmtEdit->fetch();
}

$pageTitle  = 'Kategori Produk - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'kategori';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3"><?= $editCat ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h5>
      <form method="POST" action="<?= e(url('tenant/kategori.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editCat ? 'update' : 'create' ?>">
        <?php if ($editCat): ?>
          <input type="hidden" name="id" value="<?= (int)$editCat['id'] ?>">
        <?php endif; ?>
        <div class="mb-3">
          <label class="form-label fw-medium">Nama Kategori <span class="text-danger">*</span></label>
          <input type="text" name="nama" class="form-control" value="<?= e($editCat['nama'] ?? '') ?>" placeholder="Contoh: Kue Tart, Minuman" required>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-grow-1">
            <i class="bi bi-check-lg me-1"></i><?= $editCat ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
          </button>
          <?php if ($editCat): ?>
            <a href="<?= e(url('tenant/kategori.php')) ?>" class="btn btn-light border">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3">Daftar Kategori Toko Anda</h5>
      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Nama Kategori</th>
              <th>Jumlah Produk</th>
              <th>Tanggal Dibuat</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($categories)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori. Silakan tambahkan kategori di sebelah kiri.</td></tr>
            <?php else: ?>
              <?php foreach ($categories as $idx => $cat): ?>
                <tr>
                  <td><?= $idx + 1 ?></td>
                  <td class="fw-semibold"><?= e($cat['nama']) ?></td>
                  <td><span class="badge bg-primary-soft rounded-pill"><?= (int)$cat['total_produk'] ?> Produk</span></td>
                  <td class="small text-muted"><?= e(format_tanggal($cat['tanggal_dibuat'])) ?></td>
                  <td class="text-end">
                    <a href="<?= e(url('tenant/kategori.php?edit=' . (int)$cat['id'])) ?>" class="btn btn-sm btn-light border me-1">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <form id="delCat<?= (int)$cat['id'] ?>" method="POST" action="<?= e(url('tenant/kategori.php')) ?>" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                      <button type="button"
                              class="btn btn-sm btn-outline-danger"
                              data-confirm-submit
                              data-confirm-form="delCat<?= (int)$cat['id'] ?>"
                              data-confirm-message="Yakin ingin menghapus kategori '<?= e($cat['nama']) ?>'?">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
