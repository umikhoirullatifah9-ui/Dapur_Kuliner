<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

if (isset($_GET['edit'])) {
    redirect('admin/tambah_pengguna.php?edit=' . (int)$_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nama     = trim($_POST['nama'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = $_POST['role'] ?? 'customer';
        $password = $_POST['password'] ?? '';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || !in_array($role, ['admin', 'tenant', 'customer'], true)) {
            set_flash('danger', 'Data pengguna tidak valid (pastikan email valid dan password min. 6 karakter).');
            redirect('admin/users.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            set_flash('danger', 'Email sudah terdaftar.');
            redirect('admin/users.php');
        }

        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)')
                ->execute([$nama, $email, $hash, $role]);
            $uid = (int)$pdo->lastInsertId();

            if ($role === 'tenant') {
                $pdo->prepare('INSERT INTO tenants (user_id, store_name, alamat, no_hp, status) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$uid, 'Toko ' . $nama, 'Belum dilengkapi', '-', 'aktif']);
            } elseif ($role === 'customer') {
                $pdo->prepare('INSERT INTO customers (users_id, no_hp, alamat) VALUES (?, ?, ?)')
                    ->execute([$uid, '-', 'Belum dilengkapi']);
            }

            $pdo->commit();
            set_flash('success', 'Pengguna "' . $nama . '" berhasil ditambahkan.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('danger', 'Gagal menambah pengguna: ' . $e->getMessage());
        }
        redirect('admin/users.php');
    }

    if ($action === 'update') {
        $uid      = (int)($_POST['id'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Nama dan email wajib valid.');
            redirect('admin/users.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $chk->execute([$email, $uid]);
        if ($chk->fetch()) {
            set_flash('danger', 'Email sudah digunakan oleh akun lain.');
            redirect('admin/users.php');
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                set_flash('danger', 'Password baru minimal 6 karakter.');
                redirect('admin/tambah_pengguna.php?edit=' . $uid);
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE users SET nama = ?, email = ?, password = ? WHERE id = ?')
                ->execute([$nama, $email, $hash, $uid]);
        } else {
            $pdo->prepare('UPDATE users SET nama = ?, email = ? WHERE id = ?')
                ->execute([$nama, $email, $uid]);
        }
        set_flash('success', 'Data pengguna berhasil diperbarui.');
        redirect('admin/users.php');
    }

    if ($action === 'delete') {
        $uid = (int)($_POST['id'] ?? 0);
        if ($uid === (int)$_SESSION['user_id']) {
            set_flash('danger', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.');
            redirect('admin/users.php');
        }
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        set_flash('success', 'Pengguna berhasil dihapus.');
        redirect('admin/users.php');
    }
}

$roleFilter = trim($_GET['role'] ?? '');
$sql = 'SELECT * FROM users';
$params = [];
if (in_array($roleFilter, ['admin', 'tenant', 'customer'], true)) {
    $sql .= ' WHERE role = ?';
    $params[] = $roleFilter;
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle  = 'Data Pengguna';
$layoutType = 'admin';
$activeMenu = 'users';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="card-modern p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h5 class="fw-bold mb-1">Daftar Semua Pengguna (<?= count($users) ?>)</h5>
      <p class="text-muted small mb-0">Kelola seluruh akun Administrator, Tenant, dan Customer dalam sistem.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <div class="d-flex flex-wrap gap-1 me-md-2">
        <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-sm <?= $roleFilter === '' ? 'btn-primary' : 'btn-light border' ?>">Semua</a>
        <a href="<?= e(url('admin/users.php?role=admin')) ?>" class="btn btn-sm <?= $roleFilter === 'admin' ? 'btn-primary' : 'btn-light border' ?>">Admin</a>
        <a href="<?= e(url('admin/users.php?role=tenant')) ?>" class="btn btn-sm <?= $roleFilter === 'tenant' ? 'btn-primary' : 'btn-light border' ?>">Tenant</a>
        <a href="<?= e(url('admin/users.php?role=customer')) ?>" class="btn btn-sm <?= $roleFilter === 'customer' ? 'btn-primary' : 'btn-light border' ?>">Customer</a>
      </div>
      <a href="<?= e(url('admin/tambah_pengguna.php')) ?>" class="btn btn-primary btn-sm px-3 py-2 fw-semibold">
        <i class="bi bi-plus-lg me-1"></i> Tambah Pengguna
      </a>
    </div>
  </div>

  <div class="table-responsive table-responsive-lg-clean">
    <table class="table table-modern table-compact table-fixed-desktop mb-0">
      <colgroup>
        <col style="width: 26%;">
        <col style="width: 30%;">
        <col style="width: 14%;">
        <col style="width: 16%;">
        <col style="width: 14%;">
      </colgroup>
      <thead>
        <tr>
          <th>Nama</th>
          <th>Email</th>
          <th class="text-center">Role</th>
          <th>Terdaftar</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-5">Tidak ada pengguna ditemukan.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($users as $u): ?>
            <?php
            $roleClass = match ($u['role']) {
                'admin'  => 'bg-dark-subtle text-dark border border-dark-subtle',
                'tenant' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                default  => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            };
            ?>
            <tr>
              <td>
                <span class="cell-truncate fw-semibold text-dark" title="<?= e($u['nama']) ?>"><?= e($u['nama']) ?></span>
              </td>
              <td>
                <span class="cell-truncate text-secondary" title="<?= e($u['email']) ?>"><?= e($u['email']) ?></span>
              </td>
              <td class="text-center">
                <span class="badge rounded-pill badge-status <?= $roleClass ?>"><?= e(ucfirst($u['role'])) ?></span>
              </td>
              <td>
                <span class="cell-nowrap text-muted" style="font-size: 0.8rem;"><?= e(format_tanggal($u['created_at'])) ?></span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center justify-content-end gap-2 flex-nowrap">
                  <a href="<?= e(url('admin/tambah_pengguna.php?edit=' . (int)$u['id'])) ?>" class="btn btn-sm btn-light border" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                    <form id="delUser<?= (int)$u['id'] ?>" method="POST" action="<?= e(url('admin/users.php')) ?>" class="d-inline m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                      <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                              data-confirm-submit
                              data-confirm-form="delUser<?= (int)$u['id'] ?>"
                              data-confirm-message="Menghapus pengguna '<?= e($u['nama']) ?>' juga akan menghapus data toko/pelanggan terkait. Lanjutkan?">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
