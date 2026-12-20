<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$userId        = (int)$_SESSION['user_id'];

$stmtUser = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmtUser->execute([$userId]);
$user = $stmtUser->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama        = trim($_POST['nama'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($nama === '') $errors[] = 'Nama wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';

    $stmtDup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $stmtDup->execute([$email, $userId]);
    if ($stmtDup->fetch()) {
        $errors[] = 'Email sudah digunakan oleh akun lain.';
    }

    $hashedPassword = $user['password'];
    if ($newPassword !== '' || $confirmPass !== '' || $oldPassword !== '') {
        if (!password_verify($oldPassword, $user['password'])) {
            $errors[] = 'Password lama tidak sesuai.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        } elseif ($newPassword !== $confirmPass) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        }
    }

    if (empty($errors)) {
        $stmtUpd = $pdo->prepare('UPDATE users SET nama = ?, email = ?, password = ? WHERE id = ?');
        $stmtUpd->execute([$nama, $email, $hashedPassword, $userId]);
        $_SESSION['nama']  = $nama;
        $_SESSION['email'] = $email;
        set_flash('success', 'Pengaturan akun pemilik toko berhasil diperbarui.');
        redirect('tenant/pengaturan.php');
    }
}

$pageTitle  = 'Pengaturan Akun - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'pengaturan';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 rounded-3">
    <ul class="mb-0 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="row">
  <div class="col-lg-7">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-4">Pengaturan Akun Pemilik Toko</h5>
      <form method="POST" action="<?= e(url('tenant/pengaturan.php')) ?>">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label fw-medium">Nama Pemilik</label>
          <input type="text" name="nama" class="form-control" value="<?= e($user['nama']) ?>" required>
        </div>
        <div class="mb-4">
          <label class="form-label fw-medium">Email Login</label>
          <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
        </div>

        <hr class="my-4">
        <h6 class="fw-bold mb-3">Ubah Password (Opsional)</h6>
        <div class="mb-3">
          <label class="form-label fw-medium">Password Lama</label>
          <input type="password" name="old_password" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti password">
        </div>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label fw-medium">Password Baru</label>
            <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Konfirmasi Password Baru</label>
            <input type="password" name="confirm_password" class="form-control">
          </div>
        </div>
        <button type="submit" class="btn btn-primary px-4">
          <i class="bi bi-save me-1"></i> Simpan Pengaturan
        </button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
