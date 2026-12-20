<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_role('admin');

$editId   = (int)($_GET['edit'] ?? ($_POST['id'] ?? 0));
$editUser = null;

if ($editId > 0) {
    $stEdit = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stEdit->execute([$editId]);
    $editUser = $stEdit->fetch();
    if (!$editUser) {
        set_flash('danger', 'Data pengguna tidak ditemukan.');
        redirect('admin/users.php');
    }
}

$errors = [];
$formData = [
    'nama'  => $editUser['nama'] ?? '',
    'email' => $editUser['email'] ?? '',
    'role'  => $editUser['role'] ?? 'customer',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action   = $_POST['action'] ?? ($editUser ? 'update' : 'create');
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role     = $_POST['role'] ?? ($editUser['role'] ?? 'customer');
    $password = $_POST['password'] ?? '';

    $formData['nama']  = $nama;
    $formData['email'] = $email;
    $formData['role']  = $role;

    if ($nama === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (!in_array($role, ['admin', 'tenant', 'customer'], true)) {
        $errors[] = 'Role pengguna tidak valid.';
    }

    if ($action === 'create') {
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }

        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $errors[] = 'Email sudah terdaftar. Gunakan email lain.';
            }
        }

        if (empty($errors)) {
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
                redirect('admin/users.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Gagal menyimpan pengguna: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update' && $editUser) {
        if ($password !== '' && strlen($password) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        }

        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $chk->execute([$email, (int)$editUser['id']]);
            if ($chk->fetch()) {
                $errors[] = 'Email sudah digunakan oleh akun lain.';
            }
        }

        if (empty($errors)) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare('UPDATE users SET nama = ?, email = ?, password = ? WHERE id = ?')
                    ->execute([$nama, $email, $hash, (int)$editUser['id']]);
            } else {
                $pdo->prepare('UPDATE users SET nama = ?, email = ? WHERE id = ?')
                    ->execute([$nama, $email, (int)$editUser['id']]);
            }
            set_flash('success', 'Data pengguna "' . $nama . '" berhasil diperbarui.');
            redirect('admin/users.php');
        }
    }
}

$pageTitle  = $editUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru';
$layoutType = 'admin';
$activeMenu = 'users';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<div class="mb-3">
  <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-sm btn-light border">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengguna
  </a>
</div>

<div class="row justify-content-center">
  <div class="col-lg-8 col-xl-7">
    <div class="card-modern p-4 p-md-5">
      <div class="mb-4 pb-3 border-bottom">
        <h5 class="fw-bold mb-1"><?= $editUser ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' ?></h5>
        <p class="text-muted small mb-0">
          <?= $editUser ? 'Perbarui informasi akun pengguna yang dipilih.' : 'Lengkapi formulir di bawah ini untuk menambahkan akun Admin, Tenant, atau Customer.' ?>
        </p>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger border-0 rounded-3 small mb-4">
          <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('admin/tambah_pengguna.php' . ($editUser ? '?edit=' . (int)$editUser['id'] : ''))) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editUser ? 'update' : 'create' ?>">
        <?php if ($editUser): ?>
          <input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label small fw-medium" for="userNama">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" id="userNama" name="nama" class="form-control" value="<?= e($formData['nama']) ?>" placeholder="Masukkan nama lengkap" required autofocus>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium" for="userEmail">Email <span class="text-danger">*</span></label>
          <input type="email" id="userEmail" name="email" class="form-control" value="<?= e($formData['email']) ?>" placeholder="nama@email.com" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium" for="userRole">Role <span class="text-danger">*</span></label>
          <?php if ($editUser): ?>
            <input type="hidden" name="role" value="<?= e($editUser['role']) ?>">
            <select id="userRole" class="form-select" disabled>
              <option selected><?= e(ucfirst($editUser['role'])) ?></option>
            </select>
            <div class="form-text">Role akun tidak dapat diubah setelah dibuat.</div>
          <?php else: ?>
            <select id="userRole" name="role" class="form-select" required>
              <option value="customer" <?= $formData['role'] === 'customer' ? 'selected' : '' ?>>Customer</option>
              <option value="tenant" <?= $formData['role'] === 'tenant' ? 'selected' : '' ?>>Tenant</option>
              <option value="admin" <?= $formData['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
          <?php endif; ?>
        </div>

        <div class="mb-4">
          <label class="form-label small fw-medium" for="userPassword">
            <?= $editUser ? 'Password Baru (Opsional)' : 'Password <span class="text-danger">*</span>' ?>
          </label>
          <input type="password" id="userPassword" name="password" class="form-control"
                 <?= $editUser ? '' : 'required' ?>
                 placeholder="<?= $editUser ? 'Kosongkan jika tidak ingin mengubah password' : 'Minimal 6 karakter' ?>">
        </div>

        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
          <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-light border px-4">Batal</a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check-lg me-1"></i> <?= $editUser ? 'Simpan Perubahan' : 'Simpan Pengguna' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
