/**
 * Dapur Kuliner - Interaksi UI Global (Bootstrap 5)
 */

document.addEventListener('DOMContentLoaded', () => {
  const toppingContainer = document.getElementById('toppingRows');
  const addToppingButton = document.getElementById('addToppingRow');

  if (toppingContainer && addToppingButton) {
    addToppingButton.addEventListener('click', () => {
      const row = document.createElement('div');
      row.className = 'row g-2 topping-row';
      row.innerHTML = `
        <div class="col-7">
          <input type="text" name="topping_nama[]" class="form-control form-control-sm" placeholder="Nama topping">
        </div>
        <div class="col-4">
          <input type="number" name="topping_harga[]" class="form-control form-control-sm" min="0" step="500" placeholder="Rp">
        </div>
        <div class="col-1 d-grid">
          <button type="button" class="btn btn-sm btn-outline-danger remove-topping-row" title="Hapus"><i class="bi bi-x-lg"></i></button>
        </div>`;
      toppingContainer.appendChild(row);
    });

    toppingContainer.addEventListener('click', (event) => {
      const button = event.target.closest('.remove-topping-row');
      if (!button) return;
      const rows = toppingContainer.querySelectorAll('.topping-row');
      if (rows.length > 1) {
        button.closest('.topping-row').remove();
      } else {
        rows[0].querySelectorAll('input').forEach((input) => input.value = '');
      }
    });
  }

  const detailQty = document.getElementById('detailQty');
  const detailTotal = document.getElementById('detailProductTotal');
  const basePrice = document.querySelector('.h3.fw-bold.text-primary-brand.mb-3');

  if (detailQty && detailTotal && basePrice) {
    const baseAmount = Number(String(basePrice.textContent).replace(/[^0-9]/g, '')) || 0;
    const updateDetailTotal = () => {
      const qty = Math.max(1, Number(detailQty.value) || 1);
      let toppingAmount = 0;
      document.querySelectorAll('.detail-topping:checked').forEach((input) => {
        toppingAmount += Number(input.dataset.price) || 0;
      });
      const total = (baseAmount + toppingAmount) * qty;
      detailTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
    };

    detailQty.addEventListener('input', updateDetailTotal);
    document.querySelectorAll('.detail-topping').forEach((input) => {
      input.addEventListener('change', updateDetailTotal);
    });
  }
});
document.addEventListener('DOMContentLoaded', function () {
  // Toggle Sidebar di layar mobile
  const sidebarToggle = document.getElementById('sidebarToggleBtn');
  const sidebarEl = document.getElementById('dashboardSidebar');
  if (sidebarToggle && sidebarEl) {
    sidebarToggle.addEventListener('click', function () {
      sidebarEl.classList.toggle('show');
    });
    document.addEventListener('click', function (e) {
      if (
        window.innerWidth < 992 &&
        sidebarEl.classList.contains('show') &&
        !sidebarEl.contains(e.target) &&
        !sidebarToggle.contains(e.target)
      ) {
        sidebarEl.classList.remove('show');
      }
    });
  }

  // Modal Konfirmasi Hapus / Aksi Destruktif
  const confirmModalEl = document.getElementById('globalConfirmModal');
  if (confirmModalEl && typeof bootstrap !== 'undefined') {
    const confirmModal = new bootstrap.Modal(confirmModalEl);
    const msgEl = document.getElementById('globalConfirmMessage');
    const confirmBtn = document.getElementById('globalConfirmSubmitBtn');
    let targetForm = null;

    document.querySelectorAll('[data-confirm-submit]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        const formId = btn.getAttribute('data-confirm-form');
        targetForm = formId ? document.getElementById(formId) : btn.closest('form');
        const message =
          btn.getAttribute('data-confirm-message') ||
          'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        if (msgEl) msgEl.textContent = message;
        confirmModal.show();
      });
    });

    if (confirmBtn) {
      confirmBtn.addEventListener('click', function () {
        if (targetForm) {
          confirmModal.hide();
          targetForm.submit();
        }
      });
    }
  }

  // Preview gambar sebelum upload
  document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (input) {
    input.addEventListener('change', function () {
      const targetId = input.getAttribute('data-preview-target');
      const img = document.getElementById(targetId);
      if (img && input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (ev) {
          img.src = ev.target.result;
          img.classList.remove('d-none');
        };
        reader.readAsDataURL(input.files[0]);
      }
    });
  });

});
