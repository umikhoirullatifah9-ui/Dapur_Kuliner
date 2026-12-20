<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_status') {
        $tid = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE tenants SET status = IF(status = 'aktif', 'nonaktif', 'aktif') WHERE id = ?")->execute([$tid]);
        set_flash('success', 'Status tenant berhasil diubah.');
        redirect('admin/tenants.php');
    }

    if ($action === 'create') {
        $nama       = trim($_POST['nama'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';
        $storeName  = trim($_POST['store_name'] ?? '');
        $noHp       = trim($_POST['no_hp'] ?? '');
        $alamat     = trim($_POST['alamat'] ?? '');
        $deskripsi  = trim($_POST['deskripsi'] ?? '');
        $status     = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $storeName === '') {
            set_flash('danger', 'Lengkapi data pemilik, email valid, password min. 6 karakter, dan nama toko.');
            redirect('admin/tenants.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            set_flash('danger', 'Email sudah terdaftar.');
            redirect('admin/tenants.php');
        }

        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)')
                ->execute([$nama, $email, $hash, 'tenant']);
            $uid = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO tenants (user_id, store_name, deskripsi, alamat, no_hp, status) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$uid, $storeName, $deskripsi, $alamat ?: '-', $noHp ?: '-', $status]);
            $newTid = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO kategori (tenant_id, nama) VALUES (?, ?)')->execute([$newTid, 'Menu Utama']);
            $pdo->commit();
            set_flash('success', 'Tenant "' . $storeName . '" berhasil ditambahkan.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('danger', 'Gagal menambah tenant: ' . $e->getMessage());
        }
        redirect('admin/tenants.php');
    }

    if ($action === 'update') {
        $tid       = (int)($_POST['id'] ?? 0);
        $storeName = trim($_POST['store_name'] ?? '');
        $noHp      = trim($_POST['no_hp'] ?? '');
        $alamat    = trim($_POST['alamat'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $status    = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($storeName === '') {
            set_flash('danger', 'Nama toko wajib diisi.');
            redirect('admin/tenants.php');
        }
        $pdo->prepare('UPDATE tenants SET store_name = ?, no_hp = ?, alamat = ?, deskripsi = ?, status = ? WHERE id = ?')
            ->execute([$storeName, $noHp, $alamat, $deskripsi, $status, $tid]);
        set_flash('success', 'Data tenant berhasil diperbarui.');
        redirect('admin/tenants.php');
    }
}

$detailTenant = null;
$detailProducts = [];
$detailOrders = [];
if (isset($_GET['detail'])) {
    $did = (int)$_GET['detail'];
    $stDet = $pdo->prepare(
        "SELECT t.*, u.nama AS owner_name, u.email AS owner_email
         FROM tenants t INNER JOIN users u ON t.user_id = u.id WHERE t.id = ? LIMIT 1"
    );
    $stDet->execute([$did]);
    $detailTenant = $stDet->fetch();

    if ($detailTenant) {
        $stP = $pdo->prepare('SELECT p.*, k.nama AS nama_kategori FROM produk p INNER JOIN kategori k ON p.category_id = k.id WHERE p.tenant_id = ?');
        $stP->execute([$did]);
        $detailProducts = $stP->fetchAll();

        $stO = $pdo->prepare(
            "SELECT o.*, u.nama AS customer_name FROM orders o
             INNER JOIN customers c ON o.customer_id = c.id
             INNER JOIN users u ON c.users_id = u.id
             WHERE o.tenant_id = ? ORDER BY o.tanggal_pemesanan DESC LIMIT 10"
        );
        $stO->execute([$did]);
        $detailOrders = $stO->fetchAll();
    }
}

$editTenant = null;
if (isset($_GET['edit'])) {
    $stEd = $pdo->prepare('SELECT * FROM tenants WHERE id = ? LIMIT 1');
    $stEd->execute([(int)$_GET['edit']]);
    $editTenant = $stEd->fetch();
}

$tenants = $pdo->query(
    "SELECT t.*, u.nama AS owner_name, u.email AS owner_email,
            (SELECT COUNT(*) FROM produk p WHERE p.tenant_id = t.id) AS total_produk,
            (SELECT COUNT(*) FROM orders o WHERE o.tenant_id = t.id) AS total_order,
            (SELECT COALESCE(SUM(o.total_harga), 0) FROM orders o INNER JOIN payment py ON py.order_id = o.id WHERE o.tenant_id = t.id AND o.status != 'Dibatalkan' AND py.status_pembayaran = 'Berhasil') AS omzet
     FROM tenants t
     INNER JOIN users u ON t.user_id = u.id
     ORDER BY t.tanggal_daftar DESC"
)->fetchAll();

$pageTitle  = 'Data Tenant';
$layoutType = 'admin';
$activeMenu = 'tenants';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<?php if ($detailTenant): ?>
  <div class="mb-3">
    <a href="<?= e(url('admin/tenants.php')) ?>" class="btn btn-sm btn-light border"><i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Tenant</a>
  </div>
  <div class="card-modern p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3">
        <img src="<?= e(asset_image($detailTenant['logo'], 'assets/images/placeholder_food.svg')) ?>" alt="" class="store-logo-lg">
        <div>
          <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold mb-0"><?= e($detailTenant['store_name']) ?></h4>
            <?= tenant_status_badge($detailTenant['status']) ?>
          </div>
          <div class="text-muted small">Pemilik: <?= e($detailTenant['owner_name']) ?> (<?= e($detailTenant['owner_email']) ?>)</div>
          <div class="text-muted small"><?= e($detailTenant['alamat']) ?> &middot; <?= e($detailTenant['no_hp']) ?></div>
        </div>
      </div>
      <form method="POST" action="<?= e(url('admin/tenants.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle_status">
        <input type="hidden" name="id" value="<?= (int)$detailTenant['id'] ?>">
        <button type="submit" class="btn <?= $detailTenant['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-success' ?>">
          <?= $detailTenant['status'] === 'aktif' ? 'Nonaktifkan Toko' : 'Aktifkan Toko' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="card-modern p-4">
        <h5 class="fw-bold mb-3">Produk Toko (<?= count($detailProducts) ?>)</h5>
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead><tr><th>Menu</th><th>Kategori</th><th>Harga</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($detailProducts as $dp): ?>
                <tr>
                  <td class="fw-medium"><?= e($dp['nama']) ?></td>
                  <td class="small"><?= e($dp['nama_kategori']) ?></td>
                  <td><?= e(format_rupiah($dp['harga'])) ?></td>
                  <td><span class="badge <?= (int)$dp['is_active'] === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= (int)$dp['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card-modern p-4">
        <h5 class="fw-bold mb-3">Aktivitas Pesanan Terbaru</h5>
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($detailOrders as $do): ?>
                <tr>
                  <td class="small fw-semibold"><?= e($do['order_kode']) ?></td>
                  <td class="small"><?= e($do['customer_name']) ?></td>
                  <td class="small fw-bold"><?= e(format_rupiah($do['total_harga'])) ?></td>
                  <td><?= order_status_badge($do['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card-modern p-4">
        <h5 class="fw-bold mb-3"><?= $editTenant ? 'Edit Data Tenant' : 'Tambah Tenant Baru' ?></h5>
        <form method="POST" action="<?= e(url('admin/tenants.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editTenant ? 'update' : 'create' ?>">
          <?php if ($editTenant): ?>
            <input type="hidden" name="id" value="<?= (int)$editTenant['id'] ?>">
          <?php else: ?>
            <div class="mb-2">
              <label class="form-label small fw-medium">Nama Pemilik</label>
              <input type="text" name="nama" class="form-control" required>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-medium">Email Login</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <hr>
          <?php endif; ?>

          <div class="mb-2">
            <label class="form-label small fw-medium">Nama Toko</label>
            <input type="text" name="store_name" class="form-control" value="<?= e($editTenant['store_name'] ?? '') ?>" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-medium">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($editTenant['no_hp'] ?? '') ?>" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-medium">Alamat</label>
            <textarea name="alamat" class="form-control" rows="2" required><?= e($editTenant['alamat'] ?? '') ?></textarea>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-medium">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="2"><?= e($editTenant['deskripsi'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Status</label>
            <select name="status" class="form-select">
              <option value="aktif" <?= ($editTenant['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
              <option value="nonaktif" <?= ($editTenant['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><?= $editTenant ? 'Simpan Perubahan' : 'Daftarkan Tenant' ?></button>
            <?php if ($editTenant): ?>
              <a href="<?= e(url('admin/tenants.php')) ?>" class="btn btn-light border">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card-modern p-4">
        <h5 class="fw-bold mb-3">Daftar Tenant Terdaftar (<?= count($tenants) ?>)</h5>
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead>
              <tr>
                <th>Toko &amp; Pemilik</th>
                <th>Produk / Order</th>
                <th>Omzet</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($tenants as $t): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <img src="<?= e(asset_image($t['logo'], 'assets/images/placeholder_food.svg')) ?>" alt="" class="store-logo-sm" style="width:40px;height:40px;">
                      <div>
                        <div class="fw-bold"><?= e($t['store_name']) ?></div>
                        <div class="small text-muted"><?= e($t['owner_name']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="small"><?= (int)$t['total_produk'] ?> Menu &middot; <?= (int)$t['total_order'] ?> Order</td>
                  <td class="fw-semibold text-success small"><?= e(format_rupiah($t['omzet'])) ?></td>
                  <td><?= tenant_status_badge($t['status']) ?></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(url('admin/tenants.php?detail=' . (int)$t['id'])) ?>" class="btn btn-sm btn-light border" title="Detail"><i class="bi bi-eye"></i></a>
                    <a href="<?= e(url('admin/tenants.php?edit=' . (int)$t['id'])) ?>" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil"></i></a>
                    <form method="POST" action="<?= e(url('admin/tenants.php')) ?>" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                      <button type="submit" class="btn btn-sm <?= $t['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                        <?= $t['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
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
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
