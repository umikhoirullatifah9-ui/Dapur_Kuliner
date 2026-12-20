-- =============================================================================
-- SISTEM PRE-ORDER MAKANAN MULTI-TENANT
-- Database Schema & Seeder (MySQL InnoDB, utf8mb4)
-- Mengikuti skema utama: USERS, TENANTS, CUSTOMERS, KATEGORI, PRODUK,
-- ORDER (orders), ORDER_ITEM (order_item), PAYMENT (payment)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `preorder_makanan`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `preorder_makanan`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `payment`;
DROP TABLE IF EXISTS `order_item_topping`;
DROP TABLE IF EXISTS `order_item`;
DROP TABLE IF EXISTS `produk_topping`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `tenants`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. TABEL USERS
--    Kolom tambahan teknis: `created_at` untuk audit waktu pendaftaran akun.
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'tenant', 'customer') NOT NULL DEFAULT 'customer',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. TABEL TENANTS (Relasi: Users 1:1 Tenants)
--    Kolom tambahan teknis: `info_pembayaran` untuk nomor rekening / e-wallet
--    milik masing-masing toko saat pembayaran manual.
-- -----------------------------------------------------------------------------
CREATE TABLE `tenants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `store_name` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `alamat` TEXT NOT NULL,
  `no_hp` VARCHAR(30) NOT NULL,
  `logo` VARCHAR(255) NULL,
  `info_pembayaran` TEXT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `tanggal_daftar` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tenants_user_id` (`user_id`),
  KEY `idx_tenants_status` (`status`),
  CONSTRAINT `fk_tenants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. TABEL CUSTOMERS (Relasi: Users 1:1 Customers)
--    Mempertahankan nama kolom FK `users_id` sesuai skema.
-- -----------------------------------------------------------------------------
CREATE TABLE `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `users_id` INT UNSIGNED NOT NULL,
  `no_hp` VARCHAR(30) NOT NULL,
  `alamat` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_users_id` (`users_id`),
  CONSTRAINT `fk_customers_user` FOREIGN KEY (`users_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. TABEL KATEGORI (Relasi: Kategori 1:N Produk)
--    Kolom tambahan teknis: `tenant_id` (NULL = kategori global, terisi =
--    kategori khusus milik tenant) agar setiap tenant dapat mengelola
--    kategorinya sendiri secara terisolasi.
-- -----------------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NULL,
  `nama` VARCHAR(100) NOT NULL,
  `tanggal_dibuat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kategori_tenant` (`tenant_id`),
  CONSTRAINT `fk_kategori_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. TABEL PRODUK (Relasi: Tenants 1:N Produk, Kategori 1:N Produk)
--    Kolom tambahan teknis: `foto` untuk menyimpan path gambar produk.
-- -----------------------------------------------------------------------------
CREATE TABLE `produk` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `foto` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `tanggal_rilis` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_produk_tenant` (`tenant_id`),
  KEY `idx_produk_category` (`category_id`),
  KEY `idx_produk_active` (`is_active`),
  CONSTRAINT `fk_produk_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`category_id`) REFERENCES `kategori` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5A. TOPPING OPSIONAL PRODUK
-- -----------------------------------------------------------------------------
CREATE TABLE `produk_topping` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `urutan` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_produk_topping_produk` (`produk_id`),
  CONSTRAINT `fk_produk_topping_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. TABEL ORDERS (Entitas ORDER; dinamai `orders` karena ORDER adalah keyword SQL)
--    Relasi: Tenants 1:N Order, Customers 1:N Order
-- -----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `order_kode` VARCHAR(50) NOT NULL,
  `tanggal_pemesanan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_mengambil` DATE NOT NULL,
  `jam_mengambil` TIME NOT NULL,
  `total_harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM(
    'Menunggu Konfirmasi',
    'Menunggu Pembayaran',
    'Diproses',
    'Siap Diambil',
    'Selesai',
    'Dibatalkan'
  ) NOT NULL DEFAULT 'Menunggu Pembayaran',
  `notes` TEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_kode` (`order_kode`),
  KEY `idx_orders_tenant` (`tenant_id`),
  KEY `idx_orders_customer` (`customer_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_pickup_date` (`tanggal_mengambil`),
  CONSTRAINT `fk_orders_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. TABEL ORDER_ITEM (Relasi: Order 1:N Order Item)
-- -----------------------------------------------------------------------------
CREATE TABLE `order_item` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_item_order` (`order_id`),
  KEY `idx_order_item_produk` (`produk_id`),
  CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_item_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7A. TOPPING YANG DIPILIH PADA ORDER ITEM
-- -----------------------------------------------------------------------------
CREATE TABLE `order_item_topping` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_item_id` INT UNSIGNED NOT NULL,
  `topping_id` INT UNSIGNED NULL,
  `nama_topping` VARCHAR(150) NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_order_item_topping_item` (`order_item_id`),
  CONSTRAINT `fk_order_item_topping_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_item` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. TABEL PAYMENT (Relasi: Order 1:1 Payment)
--    Kolom tambahan teknis: `catatan_verifikasi` untuk alasan persetujuan /
--    penolakan verifikasi pembayaran oleh tenant.
-- -----------------------------------------------------------------------------
CREATE TABLE `payment` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `metode_pembayaran` ENUM(
    'Transfer Bank',
    'E-Wallet',
    'Bayar Tunai Saat Pengambilan'
  ) NOT NULL,
  `jumlah_pembayaran` DECIMAL(12,2) NOT NULL,
  `status_pembayaran` ENUM(
    'Menunggu Pembayaran',
    'Menunggu Verifikasi',
    'Berhasil',
    'Ditolak'
  ) NOT NULL DEFAULT 'Menunggu Pembayaran',
  `tanggal_pembayaran` DATETIME NULL,
  `bukti_pembayaran` VARCHAR(255) NULL,
  `catatan_verifikasi` TEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_order` (`order_id`),
  KEY `idx_payment_status` (`status_pembayaran`),
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED DATA DEMO
-- Password untuk seluruh akun demo adalah: password123
-- Bcrypt Hash: $2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa
-- =============================================================================

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Administrator Sistem', 'admin@preorder.com', '$2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa', 'admin', '2026-10-01 08:00:00'),
(2, 'Chef Nadia Kusuma', 'tokokue@preorder.com', '$2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa', 'tenant', '2026-10-03 09:00:00'),
(3, 'Teh Rina Marlina', 'seblak@preorder.com', '$2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa', 'tenant', '2026-10-05 10:00:00'),
(4, 'Kenji Pratama', 'ricebowl@preorder.com', '$2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa', 'tenant', '2026-10-08 11:00:00'),
(5, 'Budi Santoso', 'budi@gmail.com', '$2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa', 'customer', '2026-10-10 13:00:00'),
(6, 'Siti Rahmawati', 'siti@gmail.com', '$2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa', 'customer', '2026-10-12 14:30:00'),
(7, 'Andi Pratama', 'andi@gmail.com', '$2y$10$BgLemJi1StdosB/pnPhJFey51MYzYqw6Wxe..xfHwVPm2/.EkljXa', 'customer', '2026-10-15 16:00:00');

INSERT INTO `tenants` (`id`, `user_id`, `store_name`, `deskripsi`, `alamat`, `no_hp`, `logo`, `info_pembayaran`, `status`, `tanggal_daftar`) VALUES
(1, 2, 'Maison de Kue', 'Toko kue artisan dan pastry fresh-from-the-oven setiap hari. Menerima pre-order kue ulang tahun, brownies, dan croissant hangat.', 'Jl. Melati Raya No. 24, Menteng, Jakarta Pusat', '081280001122', 'uploads/logos/logo_maison.svg', 'BCA: 1234567890 a.n. Maison de Kue\nGoPay / OVO / DANA: 081280001122', 'aktif', '2026-10-03 09:00:00'),
(2, 3, 'Dapur Seblak Teh Rina', 'Seblak khas Bandung dengan kuah kencur autentik dan level pedas pilihan. Dimasak fresh sesuai jam pengambilan.', 'Jl. Cihampelas Indah No. 88, Bandung', '081390002233', 'uploads/logos/logo_seblak.svg', 'Mandiri: 9876543210 a.n. Rina Marlina\nShopeePay / DANA: 081390002233', 'aktif', '2026-10-05 10:00:00'),
(3, 4, 'Kuro Rice Bowl', 'Rice bowl modern ala Jepang & Nusantara dengan daging pilihan, telur omega setengah matang, dan saus racikan homemade.', 'Jl. Kemang Timur No. 15, Jakarta Selatan', '081570003344', 'uploads/logos/logo_kuro.svg', 'BRI: 5566778899 a.n. Kuro Rice Bowl\nQRIS / OVO: 081570003344', 'aktif', '2026-10-08 11:00:00');

INSERT INTO `customers` (`id`, `users_id`, `no_hp`, `alamat`) VALUES
(1, 5, '081211112222', 'Jl. Sudirman Kav. 12, Jakarta Selatan'),
(2, 6, '081322223333', 'Jl. Diponegoro No. 45, Bandung'),
(3, 7, '081733334444', 'Jl. Ahmad Yani No. 9, Jakarta Timur');

INSERT INTO `kategori` (`id`, `tenant_id`, `nama`, `tanggal_dibuat`) VALUES
(1, 1, 'Cake & Tart', '2026-10-03 09:15:00'),
(2, 1, 'Pastry & Croissant', '2026-10-03 09:16:00'),
(3, 1, 'Brownies & Cookies', '2026-10-03 09:17:00'),
(4, 2, 'Seblak Spesial', '2026-10-05 10:15:00'),
(5, 2, 'Seblak Seafood', '2026-10-05 10:16:00'),
(6, 2, 'Minuman Segar', '2026-10-05 10:17:00'),
(7, 3, 'Chicken Rice Bowl', '2026-10-08 11:15:00'),
(8, 3, 'Beef Rice Bowl', '2026-10-08 11:16:00'),
(9, 3, 'Side Dish', '2026-10-08 11:17:00');

INSERT INTO `produk` (`id`, `tenant_id`, `category_id`, `nama`, `deskripsi`, `harga`, `foto`, `is_active`, `tanggal_rilis`) VALUES
(1, 1, 1, 'Strawberry Shortcake 18cm', 'Sponge cake lembut dengan lapisan krim segar dan potongan stroberi manis pilihan.', 165000.00, 'uploads/products/prod_shortcake.svg', 1, '2026-10-04 08:00:00'),
(2, 1, 2, 'Butter Croissant Box (Isi 4)', 'Croissant renyah berlapis menggunakan pure French butter, dipanggang pagi sebelum jam pickup.', 68000.00, 'uploads/products/prod_croissant.svg', 1, '2026-10-04 08:30:00'),
(3, 1, 3, 'Fudgy Dark Chocolate Brownies', 'Brownies panggang dengan tekstur fudgy, shiny crust, dan taburan almond panggang.', 85000.00, 'uploads/products/prod_brownies.svg', 1, '2026-10-04 09:00:00'),
(4, 1, 1, 'Basque Burnt Cheesecake', 'Cheesecake karamel lembut khas Spanyol dengan bagian tengah creamy lumer.', 145000.00, 'uploads/products/prod_cheesecake.svg', 1, '2026-10-06 10:00:00'),

(5, 2, 4, 'Seblak Komplit Tulang Rangu', 'Seblak kuah pedas gurih dengan tulang rangu sapi, ceker empuk, bakso aci, dan kerupuk aci.', 28000.00, 'uploads/products/prod_seblak_rangu.svg', 1, '2026-10-06 11:00:00'),
(6, 2, 5, 'Seblak Seafood Cumi & Udang', 'Seblak istimewa berisi udang segar, cumi ring, dumpling keju, dan siomay kering.', 36000.00, 'uploads/products/prod_seblak_seafood.svg', 1, '2026-10-06 11:30:00'),
(7, 2, 4, 'Seblak Mie Kwetiau Pedas', 'Kombinasi kwetiau kenyal, telur orak-arik, sosis sapi, dan bumbu kencur khas Bandung.', 24000.00, 'uploads/products/prod_seblak_kwetiau.svg', 1, '2026-10-07 09:00:00'),
(8, 2, 6, 'Es Jeruk Kunci Madu', 'Perasan jeruk kunci segar dengan madu murni untuk menetralisir rasa pedas.', 12000.00, 'uploads/products/prod_jeruk_madu.svg', 1, '2026-10-07 09:30:00'),

(9, 3, 7, 'Chicken Teriyaki Rice Bowl', 'Nasi Jepang hangat dengan ayam panggang saus teriyaki manis gurih dan wijen sangrai.', 34000.00, 'uploads/products/prod_teriyaki.svg', 1, '2026-10-09 10:00:00'),
(10, 3, 8, 'Beef Gyudon Truffle Egg', 'Irisan daging sapi US shortplate dimasak dengan dashi bawang bombay dan telur onsen.', 48000.00, 'uploads/products/prod_gyudon.svg', 1, '2026-10-09 10:30:00'),
(11, 3, 7, 'Salted Egg Crispy Chicken Bowl', 'Ayam goreng tepung renyah disiram saus telur asin creamy dengan daun kari harum.', 38000.00, 'uploads/products/prod_salted_egg.svg', 1, '2026-10-10 11:00:00'),
(12, 3, 9, 'Gyoza Ayam Panggang (Isi 5)', 'Dumpling ayam dan sayuran dengan kulit renyah di bawah dan saus cocol wijen.', 25000.00, 'uploads/products/prod_gyoza.svg', 1, '2026-10-10 11:30:00');

INSERT INTO `orders` (`id`, `tenant_id`, `customer_id`, `order_kode`, `tanggal_pemesanan`, `tanggal_mengambil`, `jam_mengambil`, `total_harga`, `status`, `notes`) VALUES
(1, 1, 1, 'PO-20261110-T1-1001', '2026-11-10 09:15:00', '2026-11-11', '14:00:00', 233000.00, 'Selesai', 'Tolong tulis ucapan Happy Birthday di kartu ya.'),
(2, 1, 2, 'PO-20261112-T1-1002', '2026-11-12 10:30:00', '2026-11-14', '16:00:00', 170000.00, 'Diproses', 'Brownies dipotong jadi 12 bagian.'),
(3, 1, 3, 'PO-20261114-T1-1003', '2026-11-14 08:20:00', '2026-11-15', '11:00:00', 145000.00, 'Menunggu Konfirmasi', 'Ambil tepat jam 11 siang.'),
(4, 2, 1, 'PO-20261111-T2-2001', '2026-11-11 11:00:00', '2026-11-11', '17:30:00', 80000.00, 'Selesai', 'Level pedas 3, kerupuk dipisah.'),
(5, 2, 2, 'PO-20261113-T2-2002', '2026-11-13 13:45:00', '2026-11-14', '17:00:00', 60000.00, 'Siap Diambil', 'Level pedas sedang, tambah bawang goreng.'),
(6, 2, 3, 'PO-20261114-T2-2003', '2026-11-14 09:50:00', '2026-11-15', '13:00:00', 36000.00, 'Menunggu Pembayaran', 'Level pedas 2.'),
(7, 3, 1, 'PO-20261112-T3-3001', '2026-11-12 12:10:00', '2026-11-13', '12:30:00', 111000.00, 'Selesai', 'Saus teriyaki ekstra.'),
(8, 3, 2, 'PO-20261114-T3-3002', '2026-11-14 10:15:00', '2026-11-15', '12:00:00', 86000.00, 'Diproses', 'Tanpa daun bawang pada salted egg.'),
(9, 3, 3, 'PO-20261114-T3-3003', '2026-11-14 11:20:00', '2026-11-14', '18:00:00', 34000.00, 'Dibatalkan', 'Jadwal berubah mendadak.');

INSERT INTO `order_item` (`id`, `order_id`, `produk_id`, `nama_produk`, `harga`, `jumlah`, `subtotal`) VALUES
(1, 1, 1, 'Strawberry Shortcake 18cm', 165000.00, 1, 165000.00),
(2, 1, 2, 'Butter Croissant Box (Isi 4)', 68000.00, 1, 68000.00),
(3, 2, 3, 'Fudgy Dark Chocolate Brownies', 85000.00, 2, 170000.00),
(4, 3, 4, 'Basque Burnt Cheesecake', 145000.00, 1, 145000.00),
(5, 4, 5, 'Seblak Komplit Tulang Rangu', 28000.00, 2, 56000.00),
(6, 4, 8, 'Es Jeruk Kunci Madu', 12000.00, 2, 24000.00),
(7, 5, 6, 'Seblak Seafood Cumi & Udang', 36000.00, 1, 36000.00),
(8, 5, 7, 'Seblak Mie Kwetiau Pedas', 24000.00, 1, 24000.00),
(9, 6, 6, 'Seblak Seafood Cumi & Udang', 36000.00, 1, 36000.00),
(10, 7, 10, 'Beef Gyudon Truffle Egg', 48000.00, 1, 48000.00),
(11, 7, 11, 'Salted Egg Crispy Chicken Bowl', 38000.00, 1, 38000.00),
(12, 7, 12, 'Gyoza Ayam Panggang (Isi 5)', 25000.00, 1, 25000.00),
(13, 8, 10, 'Beef Gyudon Truffle Egg', 48000.00, 1, 48000.00),
(14, 8, 11, 'Salted Egg Crispy Chicken Bowl', 38000.00, 1, 38000.00),
(15, 9, 9, 'Chicken Teriyaki Rice Bowl', 34000.00, 1, 34000.00);

INSERT INTO `payment` (`id`, `order_id`, `metode_pembayaran`, `jumlah_pembayaran`, `status_pembayaran`, `tanggal_pembayaran`, `bukti_pembayaran`, `catatan_verifikasi`) VALUES
(1, 1, 'Transfer Bank', 233000.00, 'Berhasil', '2026-11-10 09:30:00', 'uploads/payments/bukti_sample.svg', 'Transfer BCA terverifikasi.'),
(2, 2, 'E-Wallet', 170000.00, 'Berhasil', '2026-11-12 10:45:00', 'uploads/payments/bukti_sample.svg', 'Pembayaran GoPay valid.'),
(3, 3, 'Transfer Bank', 145000.00, 'Menunggu Verifikasi', '2026-11-14 08:35:00', 'uploads/payments/bukti_sample.svg', NULL),
(4, 4, 'E-Wallet', 80000.00, 'Berhasil', '2026-11-11 11:15:00', 'uploads/payments/bukti_sample.svg', 'Dana masuk terkonfirmasi.'),
(5, 5, 'Bayar Tunai Saat Pengambilan', 60000.00, 'Berhasil', '2026-11-13 13:45:00', NULL, 'Pembayaran tunai saat pickup.'),
(6, 6, 'Transfer Bank', 36000.00, 'Menunggu Pembayaran', NULL, NULL, NULL),
(7, 7, 'Transfer Bank', 111000.00, 'Berhasil', '2026-11-12 12:30:00', 'uploads/payments/bukti_sample.svg', 'BRI terkonfirmasi.'),
(8, 8, 'Bayar Tunai Saat Pengambilan', 86000.00, 'Menunggu Pembayaran', NULL, NULL, 'Bayar tunai saat pickup.'),
(9, 9, 'E-Wallet', 34000.00, 'Ditolak', NULL, NULL, 'Pesanan dibatalkan oleh pelanggan.');
