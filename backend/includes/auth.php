<?php
/**
 * Manajemen Autentikasi, Role & Isolasi Multi-Tenant
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Mengecek apakah user sudah login.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

/**
 * Menyimpan data login user ke session dengan session regeneration.
 */
function login_user(PDO $pdo, array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['nama']    = $user['nama'];
    $_SESSION['email']   = $user['email'];
    $_SESSION['role']    = $user['role'];

    unset($_SESSION['tenant_id'], $_SESSION['customer_id'], $_SESSION['store_name']);

    if ($user['role'] === 'tenant') {
        $stmt = $pdo->prepare('SELECT id, store_name, status FROM tenants WHERE user_id = ? LIMIT 1');
        $stmt->execute([(int)$user['id']]);
        $tenant = $stmt->fetch();
        if ($tenant) {
            $_SESSION['tenant_id']  = (int)$tenant['id'];
            $_SESSION['store_name'] = $tenant['store_name'];
        }
    } elseif ($user['role'] === 'customer') {
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE users_id = ? LIMIT 1');
        $stmt->execute([(int)$user['id']]);
        $customer = $stmt->fetch();
        if ($customer) {
            $_SESSION['customer_id'] = (int)$customer['id'];
        }
    }
}

/**
 * Mengambil URL dashboard sesuai role.
 */
function dashboard_url_for_role(string $role): string
{
    return match ($role) {
        'admin'    => url('admin/index.php'),
        'tenant'   => url('tenant/index.php'),
        'customer' => url('customer/index.php'),
        default    => url('index.php'),
    };
}

/**
 * Mewajibkan pengguna untuk login sebelum mengakses halaman.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        redirect('login.php');
    }
}

/**
 * Mewajibkan pengguna memiliki role tertentu.
 * @param string|array $allowedRoles
 */
function require_role(string|array $allowedRoles): void
{
    require_login();
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect(dashboard_url_for_role($_SESSION['role']));
    }
}

/**
 * Memastikan user adalah tenant yang sah dan mengembalikan profil tokonya
 * berdasarkan session user_id (bukan parameter GET/POST).
 */
function require_tenant_access(PDO $pdo): array
{
    require_role('tenant');

    $stmt = $pdo->prepare('SELECT * FROM tenants WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $tenant = $stmt->fetch();

    if (!$tenant) {
        set_flash('danger', 'Data toko tidak ditemukan untuk akun Anda. Hubungi administrator.');
        redirect('logout.php');
    }

    $_SESSION['tenant_id']  = (int)$tenant['id'];
    $_SESSION['store_name'] = $tenant['store_name'];

    return $tenant;
}

/**
 * Memastikan user adalah customer yang sah dan mengembalikan profil pelanggannya
 * berdasarkan session user_id (kolom customers.users_id sesuai skema).
 */
function require_customer_access(PDO $pdo): array
{
    require_role('customer');

    $stmt = $pdo->prepare('SELECT c.*, u.nama, u.email FROM customers c INNER JOIN users u ON c.users_id = u.id WHERE c.users_id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $customer = $stmt->fetch();

    if (!$customer) {
        set_flash('danger', 'Profil pelanggan tidak ditemukan.');
        redirect('logout.php');
    }

    $_SESSION['customer_id'] = (int)$customer['id'];

    return $customer;
}
