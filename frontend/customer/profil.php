<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$customerProfile = require_customer_access($pdo);
$userId          = (int)$_SESSION['user_id'];
$customerId      = (int)$customerProfile['id'];

$stmtUser = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmtUser->execute([$userId]);
$user = $stmtUser->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama        = trim($_POST['nama'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $noHp        = trim($_POST['no_hp'] ?? '');
    $alamat      = trim($_POST['alamat'] ?? '');
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($nama === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($noHp === '') $errors[] = 'Nomor HP wajib diisi.';
    if ($alamat === '') $errors[] = 'Alamat wajib diisi.';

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
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET nama = ?, email = ?, password = ? WHERE id = ?')
                ->execute([$nama, $email, $hashedPassword, $userId]);
            $pdo->prepare('UPDATE customers SET no_hp = ?, alamat = ? WHERE id = ? AND users_id = ?')
                ->execute([$noHp, $alamat, $customerId, $userId]);
            $pdo->commit();

            $_SESSION['nama']  = $nama;
            $_SESSION['email'] = $email;
            set_flash('success', 'Profil pelanggan berhasil diperbarui.');
            redirect('customer/profil.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal memperbarui profil.';
        }
    }
}

$pageTitle  = 'Profil Saya - ' . APP_NAME;
$layoutType = 'customer';
$activeMenu = 'profil';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <?= render_flash() ?>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger border-0 rounded-3">
            <ul class="mb-0 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>

        <div class="card-modern p-4 p-md-5">
          <h4 class="fw-bold mb-1">Profil Pelanggan</h4>
          <p class="text-muted small mb-4">Kelola informasi pribadi dan kata sandi akun Anda.</p>

          <form method="POST" action="<?= e(url('customer/profil.php')) ?>">
            <?= csrf_field() ?>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label fw-medium">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" value="<?= e($customerProfile['nama']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($customerProfile['email']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">No. HP / WhatsApp</label>
                <input type="text" name="no_hp" class="form-control" value="<?= e($customerProfile['no_hp']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Alamat</label>
                <input type="text" name="alamat" class="form-control" value="<?= e($customerProfile['alamat']) ?>" required>
              </div>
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
              <i class="bi bi-save me-1"></i> Simpan Perubahan
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
