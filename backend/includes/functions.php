<?php
/**
 * Fungsi Utilitas & Keamanan Global
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escaping output untuk mencegah XSS.
 */
function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Membuat URL lengkap aplikasi.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL;
    }

    if (str_starts_with($clean, 'frontend/')) {
        return BASE_URL . '/' . $clean;
    }

    if (str_starts_with($clean, 'assets/') || str_starts_with($clean, 'uploads/')) {
        return BASE_URL . '/frontend/' . $clean;
    }

    return BASE_URL . '/frontend/' . $clean;
}

/**
 * Menampilkan URL gambar atau fallback placeholder.
 */
function asset_image(?string $path, string $fallback = 'assets/images/placeholder_food.svg'): string
{
    if (!empty($path)) {
        $cleanPath = ltrim($path, '/');
        $fullPath = ROOT_PATH . '/' . (str_starts_with($cleanPath, 'uploads/') || str_starts_with($cleanPath, 'assets/')
            ? 'frontend/' . $cleanPath
            : $cleanPath);
        if (file_exists($fullPath) && is_file($fullPath)) {
            return url($path);
        }
    }
    return url($fallback);
}

/**
 * Redirect aman ke halaman tujuan.
 */
function redirect(string $path): void
{
    $target = (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0 || strpos($path, BASE_URL) === 0)
        ? $path
        : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Menghasilkan / mengambil CSRF Token dari session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Input hidden CSRF Token untuk form HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memverifikasi CSRF Token pada request POST.
 */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            set_flash('danger', 'Permintaan tidak valid atau sesi form kedaluwarsa (CSRF). Silakan coba lagi.');
            $back = $_SERVER['HTTP_REFERER'] ?? url('index.php');
            header('Location: ' . $back);
            exit;
        }
    }
}

/**
 * Menyimpan pesan notifikasi flash ke session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan flash.
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Merender alert Bootstrap 5 dari flash message.
 */
function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }
    $allowedTypes = ['success', 'danger', 'warning', 'info'];
    $type = in_array($flash['type'], $allowedTypes, true) ? $flash['type'] : 'info';
    $iconMap = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info'    => 'bi-info-circle-fill',
    ];
    $icon = $iconMap[$type];

    return '<div class="alert alert-' . e($type) . ' alert-dismissible fade show shadow-sm border-0 rounded-3 d-flex align-items-center mb-4" role="alert">'
        . '<i class="bi ' . e($icon) . ' me-2 fs-5"></i>'
        . '<div>' . e($flash['message']) . '</div>'
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
        . '</div>';
}

/**
 * Format mata uang Rupiah.
 */
function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

/**
 * Format tanggal Indonesia.
 */
function format_tanggal(?string $dateStr, bool $withTime = false): string
{
    if (empty($dateStr)) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $formatted = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $formatted .= ' ' . date('H:i', $ts);
    }
    return $formatted;
}

/**
 * Format jam (HH:MM).
 */
function format_waktu(?string $timeStr): string
{
    if (empty($timeStr)) {
        return '-';
    }
    $ts = strtotime($timeStr);
    return $ts !== false ? date('H:i', $ts) . ' WIB' : e($timeStr);
}

/**
 * Badge HTML untuk status pesanan pre-order.
 */
function order_status_badge(string $status): string
{
    $map = [
        'Menunggu Pembayaran' => 'status-badge-warning',
        'Menunggu Konfirmasi' => 'status-badge-info',
        'Diproses'            => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        'Siap Diambil'        => 'bg-purple-subtle text-purple-emphasis border',
        'Selesai'             => 'status-badge-success',
        'Dibatalkan'          => 'status-badge-danger',
    ];
    $cls = $map[$status] ?? 'bg-secondary-subtle text-secondary-emphasis';
    return '<span class="badge badge-status ' . $cls . '">' . e($status) . '</span>';
}

/**
 * Badge HTML untuk status pembayaran.
 */
function payment_status_badge(string $status): string
{
    $map = [
        'Menunggu Pembayaran' => 'status-badge-warning',
        'Menunggu Verifikasi' => 'status-badge-info',
        'Berhasil'            => 'status-badge-success',
        'Ditolak'             => 'status-badge-danger',
    ];
    $cls = $map[$status] ?? 'bg-secondary-subtle text-secondary-emphasis';
    return '<span class="badge badge-status ' . $cls . '">' . e($status) . '</span>';
}

/**
 * Badge HTML untuk status tenant.
 */
function tenant_status_badge(string $status): string
{
    if ($status === 'aktif') {
        return '<span class="badge rounded-pill badge-status bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Aktif</span>';
    }
    return '<span class="badge rounded-pill badge-status bg-danger-subtle text-danger-emphasis border border-danger-subtle"><i class="bi bi-x-circle me-1"></i>Nonaktif</span>';
}

/**
 * Upload file gambar secara aman (JPG, PNG, WEBP, maks 2MB).
 * Mengembalikan array ['success' => bool, 'path' => string|null, 'error' => string|null]
 */
function upload_image_file(array $file, string $subFolder, string $prefix = 'img'): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => 'Terjadi kesalahan saat mengunggah file (kode: ' . $file['error'] . ').'];
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'path' => null, 'error' => 'Ukuran file melebihi batas maksimal 2 MB.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMimes[$mime])) {
        return ['success' => false, 'path' => null, 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    $ext = $allowedMimes[$mime];
    $allowedSub = ['logos', 'products', 'payments'];
    if (!in_array($subFolder, $allowedSub, true)) {
        return ['success' => false, 'path' => null, 'error' => 'Folder tujuan unggah tidak valid.'];
    }

    $targetDir = ROOT_PATH . '/frontend/uploads/' . $subFolder;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
    $fileName = $safePrefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'path' => null, 'error' => 'Gagal menyimpan file ke server.'];
    }

    return [
        'success' => true,
        'path'    => 'uploads/' . $subFolder . '/' . $fileName,
        'error'   => null,
    ];
}

/**
 * Hapus file upload lama jika berasal dari folder uploads/ dan bukan file sample.
 */
function delete_uploaded_file(?string $relativePath): void
{
    if (empty($relativePath)) {
        return;
    }
    $clean = ltrim($relativePath, '/');
    if (strpos($clean, 'uploads/') !== 0 || strpos($clean, 'bukti_sample.svg') !== false) {
        return;
    }
    $full = ROOT_PATH . '/' . (str_starts_with($clean, 'uploads/') ? 'frontend/' . $clean : $clean);
    if (file_exists($full) && is_file($full)) {
        @unlink($full);
    }
}

/**
 * Generate kode pesanan pre-order unik.
 */
function generate_order_code(PDO $pdo, int $tenantId): string
{
    do {
        $rand = strtoupper(bin2hex(random_bytes(2)));
        $code = 'PO-' . date('Ymd') . '-T' . $tenantId . '-' . $rand;
        $stmt = $pdo->prepare('SELECT id FROM orders WHERE order_kode = ? LIMIT 1');
        $stmt->execute([$code]);
    } while ($stmt->fetch());

    return $code;
}

/**
 * Menghitung total jumlah item di keranjang session.
 */
function get_cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    $count = 0;
    foreach ($cart as $entry) {
        $count += is_array($entry) ? max(0, (int)($entry['qty'] ?? 0)) : max(0, (int)$entry);
    }
    return $count;
}

/**
 * Mengambil isi keranjang dari database dikelompokkan per tenant.
 * Harga selalu diambil ulang dari database untuk mencegah manipulasi client.
 */
function get_cart_grouped_by_tenant(PDO $pdo): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (empty($cart)) {
        return [];
    }

    $productIds = [];
    foreach (array_keys($cart) as $cartKey) {
        $parts = explode('|', (string)$cartKey, 2);
        $pid = (int)$parts[0];
        if ($pid > 0) $productIds[$pid] = $pid;
    }
    $productIds = array_values($productIds);
    if (empty($productIds)) {
        $_SESSION['cart'] = [];
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $sql = "SELECT p.id, p.tenant_id, p.nama, p.harga, p.foto, p.is_active,
                   t.store_name, t.logo, t.alamat, t.no_hp, t.info_pembayaran, t.status AS tenant_status
            FROM produk p
            INNER JOIN tenants t ON p.tenant_id = t.id
            WHERE p.id IN ($placeholders) AND p.is_active = 1 AND t.status = 'aktif'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    $grouped = [];
    $validIds = [];
    foreach ($cart as $cartKey => $entry) {
        $parts = explode('|', (string)$cartKey, 2);
        $pid = (int)$parts[0];
        $prod = null;
        foreach ($products as $candidate) {
            if ((int)$candidate['id'] === $pid) {
                $prod = $candidate;
                break;
            }
        }
        if (!$prod) continue;

        $qty = is_array($entry) ? max(1, (int)($entry['qty'] ?? 1)) : max(1, (int)$entry);
        $validIds[$cartKey] = is_array($entry)
            ? ['qty' => $qty, 'topping_ids' => array_values(array_map('intval', $entry['topping_ids'] ?? []))]
            : $qty;
        $tid = (int)$prod['tenant_id'];

        if (!isset($grouped[$tid])) {
            $grouped[$tid] = [
                'tenant_id'       => $tid,
                'store_name'      => $prod['store_name'],
                'logo'            => $prod['logo'],
                'alamat'          => $prod['alamat'],
                'no_hp'           => $prod['no_hp'],
                'info_pembayaran' => $prod['info_pembayaran'],
                'items'           => [],
                'subtotal'        => 0.0,
            ];
        }

        $toppingIds = is_array($entry) ? array_values(array_filter(array_map('intval', $entry['topping_ids'] ?? []), fn($id) => $id > 0)) : [];
        $toppings = [];
        if (!empty($toppingIds)) {
            $placeholders = implode(',', array_fill(0, count($toppingIds), '?'));
            $stmtTop = $pdo->prepare(
                "SELECT id, nama, harga FROM produk_topping
                 WHERE produk_id = ? AND id IN ($placeholders) AND is_active = 1
                 ORDER BY urutan ASC, id ASC"
            );
            $stmtTop->execute(array_merge([$pid], $toppingIds));
            $toppings = $stmtTop->fetchAll();
        }

        $toppingTotal = 0.0;
        foreach ($toppings as $topping) {
            $toppingTotal += (float)$topping['harga'];
        }
        $lineSubtotal = ((float)$prod['harga'] + $toppingTotal) * $qty;
        $grouped[$tid]['items'][] = [
            'produk_id' => $pid,
            'cart_key'  => (string)$cartKey,
            'nama'      => $prod['nama'],
            'harga'     => (float)$prod['harga'],
            'foto'      => $prod['foto'],
            'qty'       => $qty,
            'toppings'  => $toppings,
            'topping_ids' => array_map(fn($top) => (int)$top['id'], $toppings),
            'subtotal'  => $lineSubtotal,
        ];
        $grouped[$tid]['subtotal'] += $lineSubtotal;
    }

    // Sinkronkan session cart hanya untuk produk yang valid dan aktif
    $_SESSION['cart'] = $validIds;

    return $grouped;
}

/**
 * Daftar alur status pesanan dan transisi yang diizinkan untuk tenant.
 */
function get_allowed_order_transitions(string $currentStatus): array
{
    $transitions = [
        'Menunggu Pembayaran' => ['Menunggu Konfirmasi', 'Diproses', 'Dibatalkan'],
        'Menunggu Konfirmasi' => ['Diproses', 'Dibatalkan'],
        'Diproses'            => ['Siap Diambil', 'Dibatalkan'],
        'Siap Diambil'        => ['Selesai'],
        'Selesai'             => [],
        'Dibatalkan'          => [],
    ];
    return $transitions[$currentStatus] ?? [];
}
