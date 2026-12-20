<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
$tenantProfile = require_tenant_access($pdo);
$tenantId      = (int)$tenantProfile['id'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $storeName      = trim($_POST['store_name'] ?? '');
    $noHp           = trim($_POST['no_hp'] ?? '');
    $alamat         = trim($_POST['alamat'] ?? '');
    $deskripsi      = trim($_POST['deskripsi'] ?? '');
    $infoPembayaran = trim($_POST['info_pembayaran'] ?? '');

    if ($storeName === '') {
        $errors[] = 'Nama toko wajib diisi.';
    }
    if ($noHp === '') {
        $errors[] = 'Nomor HP toko wajib diisi.';
    }
    if ($alamat === '') {
        $errors[] = 'Alamat toko wajib diisi.';
    }

    $newLogoPath = $tenantProfile['logo'];
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = upload_image_file($_FILES['logo'], 'logos', 'logo_t' . $tenantId);
        if (!$upload['success']) {
            $errors[] = $upload['error'];
        } else {
            delete_uploaded_file($tenantProfile['logo']);
            $newLogoPath = $upload['path'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE tenants SET store_name = ?, no_hp = ?, alamat = ?, deskripsi = ?, info_pembayaran = ?, logo = ? WHERE id = ?'
        );
        $stmt->execute([$storeName, $noHp, $alamat, $deskripsi, $infoPembayaran, $newLogoPath, $tenantId]);
        $_SESSION['store_name'] = $storeName;
        set_flash('success', 'Profil toko berhasil diperbarui.');
        redirect('tenant/profil.php');
    }
}

$pageTitle  = 'Profil Toko - ' . $tenantProfile['store_name'];
$layoutType = 'tenant';
$activeMenu = 'profil';
include __DIR__ . '/../includes/header.php';
?>
<?= render_flash() ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 rounded-3">
    <ul class="mb-0 ps-3">
      <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-modern p-4 text-center">
      <img id="logoPreview"
           src="<?= e(asset_image($tenantProfile['logo'], 'assets/images/placeholder_food.svg')) ?>"
           alt="<?= e($tenantProfile['store_name']) ?>"
           class="store-logo-lg mx-auto mb-3" style="width:120px;height:120px;">
      <h5 class="fw-bold mb-1"><?= e($tenantProfile['store_name']) ?></h5>
      <div class="mb-2"><?= tenant_status_badge($tenantProfile['status']) ?></div>
      <p class="small text-muted mb-0">Terdaftar sejak <?= e(format_tanggal($tenantProfile['tanggal_daftar'])) ?></p>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-modern p-4">
      <h5 class="fw-bold mb-4">Perbarui Informasi Toko</h5>
      <form method="POST" action="<?= e(url('tenant/profil.php')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Nama Toko <span class="text-danger">*</span></label>
            <input type="text" name="store_name" class="form-control" value="<?= e($tenantProfile['store_name']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">No. HP / WhatsApp <span class="text-danger">*</span></label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($tenantProfile['no_hp']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Alamat Pickup Toko <span class="text-danger">*</span></label>
            <textarea name="alamat" class="form-control" rows="2" required><?= e($tenantProfile['alamat']) ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Deskripsi Toko</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= e($tenantProfile['deskripsi']) ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Informasi Rekening / E-Wallet untuk Pelanggan</label>
            <textarea name="info_pembayaran" class="form-control" rows="3" placeholder="Contoh: BCA 1234567890 a.n. Pemilik"><?= e($tenantProfile['info_pembayaran']) ?></textarea>
            <div class="form-text">Informasi ini tampil saat pelanggan membayar via Transfer Bank atau E-Wallet.</div>
          </div>
          <div class="col-12">
            <label class="form-label fw-medium">Unggah Logo Toko Baru (JPG, PNG, WEBP, maks 2MB)</label>
            <input type="file" name="logo" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview-target="logoPreview">
          </div>
        </div>
        <div class="mt-4">
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
