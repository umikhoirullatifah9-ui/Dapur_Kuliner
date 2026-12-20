<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

// Ambil daftar kategori milik tenant (plus global jika ada)
$stmtCats = $pdo->prepare('SELECT * FROM kategori WHERE tenant_id = ? OR tenant_id IS NULL ORDER BY nama ASC');
$stmtCats->execute([$tenantId]);
$categories = $stmtCats->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $produkId   = (int)($_POST['id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $nama       = trim($_POST['nama'] ?? '');
        $deskripsi  = trim($_POST['deskripsi'] ?? '');
        $harga      = (float)($_POST['harga'] ?? 0);
        $isActive   = isset($_POST['is_active']) ? 1 : 0;
        $toppingNames  = $_POST['topping_nama'] ?? [];
        $toppingPrices = $_POST['topping_harga'] ?? [];
        $toppings = [];

        if (is_array($toppingNames) && is_array($toppingPrices)) {
            foreach ($toppingNames as $index => $toppingName) {
                $toppingName = trim((string)$toppingName);
                $toppingPrice = (float)($toppingPrices[$index] ?? 0);
                if ($toppingName !== '') {
                    if ($toppingPrice < 0) {
                        $errors = $errors ?? [];
                        $errors[] = 'Harga topping tidak boleh kurang dari 0.';
                        break;
                    }
                    $toppings[] = ['nama' => $toppingName, 'harga' => $toppingPrice];
                }
            }
        }

        $errors = [];
        if ($nama === '') $errors[] = 'Nama produk wajib diisi.';
        if ($harga <= 0) $errors[] = 'Harga produk harus lebih dari 0.';

        // Pastikan kategori valid untuk tenant ini
        $stmtCatChk = $pdo->prepare('SELECT id FROM kategori WHERE id = ? AND (tenant_id = ? OR tenant_id IS NULL) LIMIT 1');
        $stmtCatChk->execute([$categoryId, $tenantId]);
        if (!$stmtCatChk->fetch()) {
            $errors[] = 'Kategori tidak valid untuk toko Anda.';
        }

        $existingFoto = null;
        if ($action === 'update') {
            $stmtOwn = $pdo->prepare('SELECT foto FROM produk WHERE id = ? AND tenant_id = ? LIMIT 1');
            $stmtOwn->execute([$produkId, $tenantId]);
            $ownRow = $stmtOwn->fetch();
            if (!$ownRow) {
                set_flash('danger', 'Produk tidak ditemukan atau bukan milik toko Anda.');
                redirect('tenant/produk.php');
            }
            $existingFoto = $ownRow['foto'];
        }

        $fotoPath = $existingFoto;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image_file($_FILES['foto'], 'products', 'prod_t' . $tenantId);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                if ($existingFoto) {
                    delete_uploaded_file($existingFoto);
                }
                $fotoPath = $upload['path'];
            }
        }

        if (!empty($errors)) {
            set_flash('danger', implode(' ', $errors));
            redirect('tenant/produk.php' . ($action === 'update' ? '?edit=' . $produkId : ''));
        }

        if ($action === 'create') {
            $stmtIns = $pdo->prepare(
                'INSERT INTO produk (tenant_id, category_id, nama, deskripsi, harga, foto, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtIns->execute([$tenantId, $categoryId, $nama, $deskripsi, $harga, $fotoPath, $isActive]);
            $produkId = (int)$pdo->lastInsertId();
            set_flash('success', 'Produk "' . $nama . '" berhasil ditambahkan.');
        } else {
            $stmtUpd = $pdo->prepare(
                'UPDATE produk SET category_id = ?, nama = ?, deskripsi = ?, harga = ?, foto = ?, is_active = ?
                 WHERE id = ? AND tenant_id = ?'
            );
            $stmtUpd->execute([$categoryId, $nama, $deskripsi, $harga, $fotoPath, $isActive, $produkId, $tenantId]);
            set_flash('success', 'Produk "' . $nama . '" berhasil diperbarui.');
        }

        $pdo->prepare('DELETE FROM produk_topping WHERE produk_id = ?')->execute([$produkId]);
        if (!empty($toppings)) {
            $stmtTop = $pdo->prepare(
                'INSERT INTO produk_topping (produk_id, nama, harga, is_active, urutan)
                 VALUES (?, ?, ?, 1, ?)'
            );
            foreach ($toppings as $index => $topping) {
                $stmtTop->execute([$produkId, $topping['nama'], $topping['harga'], $index + 1]);
            }
        }
        redirect('tenant/produk.php');
    }

    if ($action === 'toggle') {
        $produkId = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE produk SET is_active = IF(is_active = 1, 0, 1) WHERE id = ? AND tenant_id = ?');
        $stmt->execute([$produkId, $tenantId]);
        if ($stmt->rowCount() > 0) {
            set_flash('success', 'Status ketersediaan produk diperbarui.');
        } else {
            set_flash('danger', 'Produk tidak ditemukan atau bukan milik toko Anda.');
        }
        redirect('tenant/produk.php');
    }

    if ($action === 'delete') {
        $produkId = (int)($_POST['id'] ?? 0);
        $stmtOwn = $pdo->prepare('SELECT foto FROM produk WHERE id = ? AND tenant_id = ? LIMIT 1');
        $stmtOwn->execute([$produkId, $tenantId]);
        $prodRow = $stmtOwn->fetch();
        if (!$prodRow) {
            set_flash('danger', 'Produk tidak ditemukan atau bukan milik toko Anda.');
            redirect('tenant/produk.php');
        }

        $stmtRef = $pdo->prepare('SELECT COUNT(*) FROM order_item WHERE produk_id = ?');
        $stmtRef->execute([$produkId]);
        if ((int)$stmtRef->fetchColumn() > 0) {
            // Nonaktifkan otomatis agar riwayat pesanan tetap utuh
            $pdo->prepare('UPDATE produk SET is_active = 0 WHERE id = ? AND tenant_id = ?')->execute([$produkId, $tenantId]);
            set_flash('warning', 'Produk sudah pernah dipesan pelanggan sehingga tidak dihapus permanen, melainkan dinonaktifkan.');
        } else {
            delete_uploaded_file($prodRow['foto']);
            $pdo->prepare('DELETE FROM produk WHERE id = ? AND tenant_id = ?')->execute([$produkId, $tenantId]);
            set_flash('success', 'Produk berhasil dihapus.');
        }
        redirect('tenant/produk.php');
    }
}

$editProd = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $pdo->prepare('SELECT * FROM produk WHERE id = ? AND tenant_id = ? LIMIT 1');
    $stmtEdit->execute([$editId, $tenantId]);
    $editProd = $stmtEdit->fetch();
}
$editToppings = [];
if ($editProd) {
    $stmtToppings = $pdo->prepare(
        'SELECT nama, harga FROM produk_topping WHERE produk_id = ? ORDER BY urutan ASC, id ASC'
    );
    $stmtToppings->execute([(int)$editProd['id']]);
    $editToppings = $stmtToppings->fetchAll();
}

$stmtList = $pdo->prepare(
    "SELECT p.*, k.nama AS nama_kategori
     FROM produk p
     INNER JOIN kategori k ON p.category_id = k.id
     WHERE p.tenant_id = ?
     ORDER BY p.tanggal_rilis DESC"
);
$stmtList->execute([$tenantId]);
$products = $stmtList->fetchAll();

$pageTitle  = 'Kelola Produk - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'produk';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-3"><?= $editProd ? 'Edit Produk' : 'Tambah Produk Baru' ?></h5>
      <?php if (empty($categories)): ?>
        <div class="alert alert-warning small">
          Buat <a href="<?= e(url('tenant/kategori.php')) ?>">kategori produk</a> terlebih dahulu sebelum menambah produk.
        </div>
      <?php else: ?>
        <form method="POST" action="<?= e(url('tenant/produk.php')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editProd ? 'update' : 'create' ?>">
          <?php if ($editProd): ?>
            <input type="hidden" name="id" value="<?= (int)$editProd['id'] ?>">
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label fw-medium">Nama Produk <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control" value="<?= e($editProd['nama'] ?? '') ?>" placeholder="Contoh: Brownies Almond" required>
          </div>

          <div class="mb-3">
            <label class="form-label fw-medium">Kategori <span class="text-danger">*</span></label>
            <select name="category_id" class="form-select" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= ((int)($editProd['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                  <?= e($cat['nama']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-medium">Harga (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="harga" min="500" step="100" class="form-control" value="<?= e((string)($editProd['harga'] ?? '')) ?>" placeholder="35000" required>
          </div>

          <div class="mb-3">
            <label class="form-label fw-medium">Deskripsi Menu</label>
            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan bahan, ukuran porsi, atau catatan pre-order"><?= e($editProd['deskripsi'] ?? '') ?></textarea>
          </div>

          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <label class="form-label fw-medium mb-0">Menu Tambahan / Topping <span class="text-muted">(Opsional)</span></label>
              <button type="button" class="btn btn-sm btn-light border" id="addToppingRow">
                <i class="bi bi-plus-lg"></i> Tambah
              </button>
            </div>
            <div id="toppingRows" class="d-flex flex-column gap-2">
              <?php
                $toppingRows = $editToppings;
                if (empty($toppingRows)) {
                    $toppingRows = [['nama' => '', 'harga' => '']];
                }
              ?>
              <?php foreach ($toppingRows as $topping): ?>
                <div class="row g-2 topping-row">
                  <div class="col-7">
                    <input type="text" name="topping_nama[]" class="form-control form-control-sm" value="<?= e($topping['nama']) ?>" placeholder="Nama topping">
                  </div>
                  <div class="col-4">
                    <input type="number" name="topping_harga[]" class="form-control form-control-sm" value="<?= e((string)$topping['harga']) ?>" min="0" step="500" placeholder="Rp">
                  </div>
                  <div class="col-1 d-grid">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-topping-row" title="Hapus"><i class="bi bi-x-lg"></i></button>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="form-text">Kosongkan jika produk tidak memiliki topping. Harga topping otomatis ditambahkan saat dipilih pelanggan.</div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-medium">Foto Menu (JPG/PNG/WEBP, maks 2MB)</label>
            <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview-target="prodPreview">
            <div class="mt-2">
              <img id="prodPreview"
                   src="<?= e(asset_image($editProd['foto'] ?? null)) ?>"
                   alt="Preview"
                   class="rounded-3 border <?= empty($editProd['foto']) ? 'd-none' : '' ?>"
                   style="width:100%;max-height:160px;object-fit:cover;">
            </div>
          </div>

          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" name="is_active" id="prodActiveSwitch"
                   <?= (!isset($editProd['is_active']) || (int)$editProd['is_active'] === 1) ? 'checked' : '' ?>>
            <label class="form-check-label" for="prodActiveSwitch">Tampilkan &amp; Aktif untuk Pre-Order</label>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
              <i class="bi bi-save me-1"></i><?= $editProd ? 'Simpan Perubahan' : 'Tambah Produk' ?>
            </button>
            <?php if ($editProd): ?>
              <a href="<?= e(url('tenant/produk.php')) ?>" class="btn btn-light border">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-modern p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Daftar Produk Toko (<?= count($products) ?>)</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-modern mb-0">
          <thead>
            <tr>
              <th>Produk</th>
              <th>Kategori</th>
              <th>Harga</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($products)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada produk di toko Anda.</td></tr>
            <?php else: ?>
              <?php foreach ($products as $p): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <img src="<?= e(asset_image($p['foto'])) ?>" alt="<?= e($p['nama']) ?>"
                           class="rounded-3 border" style="width:52px;height:52px;object-fit:cover;">
                      <div>
                        <div class="fw-semibold"><?= e($p['nama']) ?></div>
                        <div class="small text-muted"><?= e(mb_strimwidth($p['deskripsi'] ?? '', 0, 48, '...')) ?></div>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= e($p['nama_kategori']) ?></span></td>
                  <td class="fw-semibold text-primary-brand"><?= e(format_rupiah($p['harga'])) ?></td>
                  <td>
                    <form method="POST" action="<?= e(url('tenant/produk.php')) ?>" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button type="submit" class="btn btn-sm <?= (int)$p['is_active'] === 1 ? 'btn-success-subtle text-success border border-success-subtle' : 'btn-secondary-subtle text-secondary border' ?>">
                        <?= (int)$p['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                      </button>
                    </form>
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(url('tenant/produk.php?edit=' . (int)$p['id'])) ?>" class="btn btn-sm btn-light border me-1" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <form id="delProd<?= (int)$p['id'] ?>" method="POST" action="<?= e(url('tenant/produk.php')) ?>" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button type="button"
                              class="btn btn-sm btn-outline-danger"
                              data-confirm-submit
                              data-confirm-form="delProd<?= (int)$p['id'] ?>"
                              data-confirm-message="Yakin ingin menghapus produk '<?= e($p['nama']) ?>'?">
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
