<?php
/**
 * Footer & Modal Konfirmasi Global
 */
$layoutType = $layoutType ?? 'public';
$useChart   = $useChart ?? false;
?>
<?php if ($layoutType === 'public' || $layoutType === 'customer'): ?>
  </main>
  <footer class="bg-white border-top py-4 mt-5 no-print">
    <div class="container">
      <div class="row align-items-center gy-3">
        <div class="col-md-6">
          <div class="d-flex align-items-center gap-2 fw-bold font-heading">
            <img src="<?= e(url('assets/images/logo-dapur-kuliner.png')) ?>" alt="Logo Dapur Kuliner" class="brand-mark" style="width:32px;height:32px;">
            <span>Dapur <span class="text-primary-brand">Kuliner</span></span>
          </div>
          <p class="text-muted small mb-0 mt-1">Platform Pre-Order Makanan Multi-Tenant. Pesan lebih awal, ambil sesuai jadwal tanpa antre.</p>
        </div>
        <div class="col-md-6 text-md-end small text-muted">
          &copy; <?= date('Y') ?> Dapur Kuliner Multi-Tenant System. Dibangun dengan PHP Native &amp; MySQL.
        </div>
      </div>
    </div>
  </footer>
<?php elseif ($layoutType === 'admin' || $layoutType === 'tenant'): ?>
      </div><!-- /.p-3 -->
      <footer class="px-4 py-3 border-top bg-white small text-muted no-print">
        &copy; <?= date('Y') ?> Dapur Kuliner Multi-Tenant System &middot; Panel <?= $layoutType === 'admin' ? 'Administrator' : 'Tenant' ?>
      </footer>
    </div><!-- /.dashboard-main -->
  </div><!-- /.dashboard-wrapper -->
<?php endif; ?>

<!-- Modal Konfirmasi Global -->
<div class="modal fade" id="globalConfirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Konfirmasi Tindakan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body text-secondary" id="globalConfirmMessage">
        Apakah Anda yakin ingin melanjutkan tindakan ini?
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="globalConfirmSubmitBtn">Ya, Lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($useChart): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<?php $jsVer = @filemtime(ROOT_PATH . '/frontend/assets/js/main.js') ?: '1'; ?>
<script src="<?= e(url('assets/js/main.js?v=' . $jsVer)) ?>"></script>
</body>
</html>
