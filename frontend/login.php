<?php
require_once __DIR__ . '/../backend/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role($_SESSION['role']));
}

$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailInput = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($emailInput === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$emailInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            login_user($pdo, $user);
            set_flash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');
            redirect(dashboard_url_for_role($user['role']));
        } else {
            $error = 'Email atau password salah.';
        }
    }
}

$pageTitle  = 'Masuk - ' . APP_NAME;
$layoutType = 'auth';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-split-wrapper d-flex align-items-stretch">
  <div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
      <div class="col-lg-5 d-none d-lg-flex auth-hero-pane flex-column justify-content-between p-5">
        <div>
          <a href="<?= e(url('index.php')) ?>" class="text-white text-decoration-none d-inline-flex align-items-center gap-2 fs-4 fw-bold font-heading">
            <img src="<?= e(url('assets/images/logo-dapur-kuliner.png')) ?>" alt="Logo Dapur Kuliner" class="brand-mark">
            <span>Dapur Kuliner</span>
          </a>
        </div>
        <div>
          <span class="badge bg-white text-dark rounded-pill px-3 py-2 mb-3 fw-semibold">Multi-Tenant Food Pre-Order</span>
          <h2 class="display-6 fw-bold mb-3">Pesan Makanan Favorit Tanpa Antre.</h2>
          <p class="text-white-50 fs-6 mb-4">
            Kelola toko kuliner Anda atau jadwalkan pengambilan pesanan pre-order dari berbagai tenant pilihan dalam satu platform terpadu.
          </p>
          <div class="row g-3 text-white-50 small">
            <div class="col-6"><i class="bi bi-check2-circle text-warning me-1"></i> Jadwal Ambil Fleksibel</div>
            <div class="col-6"><i class="bi bi-check2-circle text-warning me-1"></i> Isolasi Data Multi-Tenant</div>
            <div class="col-6"><i class="bi bi-check2-circle text-warning me-1"></i> Pantau Status Real-Time</div>
            <div class="col-6"><i class="bi bi-check2-circle text-warning me-1"></i> Upload Bukti Transfer</div>
          </div>
        </div>
        <div class="small text-white-50">&copy; <?= date('Y') ?> Dapur Kuliner Multi-Tenant</div>
      </div>

      <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5">
        <div class="w-100" style="max-width: 470px;">
          <div class="d-lg-none mb-4 text-center">
            <a href="<?= e(url('index.php')) ?>" class="text-decoration-none text-dark d-inline-flex align-items-center gap-2 fs-4 fw-bold font-heading">
              <img src="<?= e(url('assets/images/logo-dapur-kuliner.png')) ?>" alt="Logo Dapur Kuliner" class="brand-mark">
              <span>Dapur <span class="text-primary-brand">Kuliner</span></span>
            </a>
          </div>

          <div class="card-modern p-4 p-md-5">
            <div class="mb-4">
              <h3 class="fw-bold mb-1">Masuk ke Akun Anda</h3>
              <p class="text-muted small mb-0">Masukkan email dan password sesuai peran Anda.</p>
            </div>

            <?= render_flash() ?>
            <?php if ($error !== ''): ?>
              <div class="alert alert-danger border-0 rounded-3 small d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?>
              </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('login.php')) ?>" novalidate>
              <?= csrf_field() ?>
              <div class="mb-3">
                <label class="form-label fw-medium">Alamat Email</label>
                <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($emailInput) ?>" placeholder="nama@email.com" required autofocus>
              </div>
              <div class="mb-4">
                <label class="form-label fw-medium">Password</label>
                <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Masukkan password" required>
              </div>
              <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
              </button>
            </form>

            <div class="text-center mt-4 small">
              Belum punya akun? <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-primary-brand text-decoration-none">Daftar di sini</a>
              <span class="mx-2 text-muted">&middot;</span>
              <a href="<?= e(url('index.php')) ?>" class="text-muted text-decoration-none">Kembali ke Beranda</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
