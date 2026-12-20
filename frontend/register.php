<?php
require_once __DIR__ . '/../backend/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role($_SESSION['role']));
}

$errors = [];
$accountType = $_POST['account_type'] ?? ($_GET['type'] ?? 'customer');
if (!in_array($accountType, ['customer', 'tenant'], true)) {
    $accountType = 'customer';
}

$formData = [
    'nama'            => '',
    'email'           => '',
    'no_hp'           => '',
    'alamat'          => '',
    'store_name'      => '',
    'deskripsi'       => '',
    'info_pembayaran' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $accountType = ($_POST['account_type'] ?? 'customer') === 'tenant' ? 'tenant' : 'customer';

    foreach ($formData as $k => $v) {
        $formData[$k] = trim($_POST[$k] ?? '');
    }
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($formData['nama'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }
    if ($formData['no_hp'] === '') {
        $errors[] = 'Nomor HP/WhatsApp wajib diisi.';
    }
    if ($formData['alamat'] === '') {
        $errors[] = 'Alamat wajib diisi.';
    }
    if ($accountType === 'tenant' && $formData['store_name'] === '') {
        $errors[] = 'Nama toko wajib diisi untuk pendaftaran tenant.';
    }

    if (empty($errors)) {
        $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmtCheck->execute([$formData['email']]);
        if ($stmtCheck->fetch()) {
            $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmtUser = $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
            $stmtUser->execute([$formData['nama'], $formData['email'], $hashedPassword, $accountType]);
            $newUserId = (int)$pdo->lastInsertId();

            if ($accountType === 'tenant') {
                $stmtTenant = $pdo->prepare(
                    'INSERT INTO tenants (user_id, store_name, deskripsi, alamat, no_hp, info_pembayaran, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmtTenant->execute([
                    $newUserId,
                    $formData['store_name'],
                    $formData['deskripsi'],
                    $formData['alamat'],
                    $formData['no_hp'],
                    $formData['info_pembayaran'],
                    'aktif',
                ]);
                $newTenantId = (int)$pdo->lastInsertId();

                // Buat satu kategori awal milik tenant baru
                $stmtKat = $pdo->prepare('INSERT INTO kategori (tenant_id, nama) VALUES (?, ?)');
                $stmtKat->execute([$newTenantId, 'Menu Utama']);
            } else {
                $stmtCust = $pdo->prepare('INSERT INTO customers (users_id, no_hp, alamat) VALUES (?, ?, ?)');
                $stmtCust->execute([$newUserId, $formData['no_hp'], $formData['alamat']]);
            }

            $pdo->commit();

            // Auto-login setelah registrasi berhasil
            $stmtFetch = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmtFetch->execute([$newUserId]);
            $newUser = $stmtFetch->fetch();
            login_user($pdo, $newUser);

            set_flash('success', 'Pendaftaran berhasil! Selamat datang di ' . APP_NAME . '.');
            redirect(dashboard_url_for_role($accountType));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Terjadi kesalahan saat menyimpan pendaftaran: ' . $e->getMessage();
        }
    }
}

$pageTitle  = 'Daftar Akun - ' . APP_NAME;
$layoutType = 'auth';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-split-wrapper py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-xl-7">
        <div class="text-center mb-4">
          <a href="<?= e(url('index.php')) ?>" class="text-decoration-none text-dark d-inline-flex align-items-center gap-2 fs-3 fw-bold font-heading">
            <img src="<?= e(url('assets/images/logo-dapur-kuliner.png')) ?>" alt="Logo Dapur Kuliner" class="brand-mark">
            <span>Dapur <span class="text-primary-brand">Kuliner</span></span>
          </a>
          <p class="text-muted mt-2 mb-0">Buat akun baru sebagai Pelanggan atau Pemilik Usaha Makanan (Tenant)</p>
        </div>

        <div class="card-modern p-4 p-md-5">
          <!-- Pilihan Jenis Akun -->
          <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-4">
            <li class="nav-item">
              <a class="nav-link <?= $accountType === 'customer' ? 'active bg-white text-primary-brand shadow-sm fw-semibold' : 'text-secondary' ?>"
                 href="<?= e(url('register.php?type=customer')) ?>">
                <i class="bi bi-person-heart me-1"></i> Daftar Pelanggan
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $accountType === 'tenant' ? 'active bg-white text-primary-brand shadow-sm fw-semibold' : 'text-secondary' ?>"
                 href="<?= e(url('register.php?type=tenant')) ?>">
                <i class="bi bi-shop me-1"></i> Buka Toko (Tenant)
              </a>
            </li>
          </ul>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 rounded-3 small">
              <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="POST" action="<?= e(url('register.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="account_type" value="<?= e($accountType) ?>">

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" name="nama" class="form-control" value="<?= e($formData['nama']) ?>" placeholder="Contoh: Rina Marlina" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= e($formData['email']) ?>" placeholder="nama@email.com" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Konfirmasi Password <span class="text-danger">*</span></label>
                <input type="password" name="password_confirm" class="form-control" placeholder="Ulangi password" required>
              </div>

              <?php if ($accountType === 'tenant'): ?>
                <div class="col-12">
                  <hr class="my-2">
                  <h6 class="fw-bold text-primary-brand mb-0"><i class="bi bi-shop me-1"></i> Informasi Toko Tenant</h6>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-medium">Nama Toko <span class="text-danger">*</span></label>
                  <input type="text" name="store_name" class="form-control" value="<?= e($formData['store_name']) ?>" placeholder="Contoh: Dapur Kue Nusantara" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-medium">No. HP / WhatsApp Toko <span class="text-danger">*</span></label>
                  <input type="text" name="no_hp" class="form-control" value="<?= e($formData['no_hp']) ?>" placeholder="0812xxxxxxxx" required>
                </div>
                <div class="col-12">
                  <label class="form-label fw-medium">Alamat Pengambilan Toko <span class="text-danger">*</span></label>
                  <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap lokasi pickup makanan" required><?= e($formData['alamat']) ?></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label fw-medium">Deskripsi Singkat Toko</label>
                  <textarea name="deskripsi" class="form-control" rows="2" placeholder="Ceritakan menu andalan toko Anda"><?= e($formData['deskripsi']) ?></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label fw-medium">Informasi Rekening / E-Wallet</label>
                  <textarea name="info_pembayaran" class="form-control" rows="2" placeholder="Contoh: BCA 1234567890 a.n. Nama Pemilik / GoPay 0812xxxx"><?= e($formData['info_pembayaran']) ?></textarea>
                </div>
              <?php else: ?>
                <div class="col-md-6">
                  <label class="form-label fw-medium">No. HP / WhatsApp <span class="text-danger">*</span></label>
                  <input type="text" name="no_hp" class="form-control" value="<?= e($formData['no_hp']) ?>" placeholder="0812xxxxxxxx" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-medium">Alamat Lengkap <span class="text-danger">*</span></label>
                  <input type="text" name="alamat" class="form-control" value="<?= e($formData['alamat']) ?>" placeholder="Alamat domisili Anda" required>
                </div>
              <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 mt-4 fw-semibold">
              <i class="bi bi-person-plus-fill me-1"></i>
              <?= $accountType === 'tenant' ? 'Daftarkan Toko Sekarang' : 'Buat Akun Pelanggan' ?>
            </button>
          </form>

          <div class="text-center mt-4 small">
            Sudah punya akun? <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-primary-brand text-decoration-none">Masuk di sini</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
