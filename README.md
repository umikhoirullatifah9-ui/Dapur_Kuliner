# Dapur Kuliner — Sistem Pre-Order Makanan Berbasis Web Multi-Tenant

Aplikasi web **Sistem Pre-Order Makanan Multi-Tenant** dibangun menggunakan **PHP Native (PDO)**, **MySQL (InnoDB)**, **HTML5**, **CSS3**, **JavaScript**, **Bootstrap 5**, **Bootstrap Icons**, dan **Chart.js** yang siap dijalankan di lingkungan lokal **XAMPP**.

---

## Arsitektur & Struktur Folder

```text
preorder-makanan/
├── backend/
│   ├── config/database.php # Konfigurasi koneksi PDO MySQL
│   ├── includes/           # Autentikasi dan helper server-side
│   └── database/database.sql # Skema dan data awal
├── frontend/
│   ├── admin/              # Tampilan dan handler halaman Administrator
│   ├── tenant/             # Tampilan dan handler Pemilik Toko
│   ├── customer/           # Tampilan dan handler Pelanggan
│   ├── includes/           # Header, sidebar, dan footer bersama
│   ├── assets/             # CSS, JavaScript, dan gambar
│   ├── uploads/            # Upload logo, produk, dan bukti bayar
│   └── *.php               # Halaman publik
├── index.php               # Wrapper beranda agar URL lama tetap aktif
└── .htaccess               # Proteksi listing direktori & file sensitif
```

---

## Skema Database (`backend/database/database.sql`)

Seluruh 8 entitas utama dan relasi dari `SKEMA DB.pdf` dipertahankan menggunakan engine **InnoDB**:

1. `users` (`id`, `nama`, `email`, `password`, `role`, `created_at`*)
2. `tenants` (`id`, `user_id` FK 1:1 `users`, `store_name`, `deskripsi`, `alamat`, `no_hp`, `logo`, `info_pembayaran`*, `status`, `tanggal_daftar`)
3. `customers` (`id`, `users_id` FK 1:1 `users`, `no_hp`, `alamat`)
4. `kategori` (`id`, `tenant_id`* FK nullable ke `tenants`, `nama`, `tanggal_dibuat`)
5. `produk` (`id`, `tenant_id` FK `tenants`, `category_id` FK `kategori`, `nama`, `deskripsi`, `harga`, `foto`*, `is_active`, `tanggal_rilis`)
6. `orders` *(menggantikan kata khusus SQL `ORDER`)* (`id`, `tenant_id`, `customer_id`, `order_kode`, `tanggal_pemesanan`, `tanggal_mengambil`, `jam_mengambil`, `total_harga`, `status`, `notes`)
7. `order_item` (`id`, `order_id`, `produk_id`, `nama_produk`, `harga`, `jumlah`, `subtotal`)
8. `payment` (`id`, `order_id` FK 1:1 `orders`, `metode_pembayaran`, `jumlah_pembayaran`, `status_pembayaran`, `tanggal_pembayaran`, `bukti_pembayaran`, `catatan_verifikasi`*)

*\*Kolom tambahan teknis:*
- `users.created_at`: mencatat waktu pembuatan akun untuk audit data pengguna.
- `tenants.info_pembayaran`: menyimpan rekening bank / e-wallet masing-masing tenant untuk pembayaran manual.
- `kategori.tenant_id`: memungkinkan masing-masing tenant membuat dan mengelola kategori produknya secara terisolasi.
- `produk.foto`: menyimpan path gambar produk untuk tampilan katalog dan validasi upload.
- `payment.catatan_verifikasi`: menyimpan catatan persetujuan atau penolakan verifikasi pembayaran dari tenant.

---

## Cara Instalasi di XAMPP

1. Letakkan folder `preorder-makanan` di dalam `C:\xampp\htdocs\preorder-makanan`.
2. Jalankan **Apache** dan **MySQL** melalui **XAMPP Control Panel**.
3. Impor database `backend/database/database.sql` via **phpMyAdmin** (`http://localhost/phpmyadmin`) atau terminal:
   ```bash
   C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\preorder-makanan\backend\database\database.sql
   ```
4. Sesuaikan kredensial database di `backend/config/database.php` jika MySQL Anda menggunakan password (default XAMPP: user `root`, password kosong).
5. Buka browser dan akses:
   `http://localhost/preorder-makanan/`

---

## Akun Demo Siap Pakai

Seluruh akun demo menggunakan password: **`password123`** (tersimpan dengan `password_hash()` bcrypt).

| Role | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@preorder.com` | `password123` | Administrator sistem |
| **Tenant 1** | `tokokue@preorder.com` | `password123` | Maison de Kue (Toko Kue) |
| **Tenant 2** | `seblak@preorder.com` | `password123` | Dapur Seblak Teh Rina |
| **Tenant 3** | `ricebowl@preorder.com` | `password123` | Kuro Rice Bowl |
| **Customer 1** | `budi@gmail.com` | `password123` | Budi Santoso |
| **Customer 2** | `siti@gmail.com` | `password123` | Siti Rahmawati |
| **Customer 3** | `andi@gmail.com` | `password123` | Andi Pratama |

---

## Fitur Keamanan yang Diterapkan

- **Password Hashing**: `password_hash()` (bcrypt) & `password_verify()`.
- **PDO Prepared Statements**: seluruh query menggunakan parameter binding (`PDO::ATTR_EMULATE_PREPARES => false`).
- **Isolasi Multi-Tenant & Customer**: seluruh endpoint `tenant/*` memeriksa `tenant_id` dari session terautentikasi (`require_tenant_access()`), dan seluruh endpoint `customer/*` memeriksa `customer_id` dari session (`require_customer_access()`).
- **Kalkulasi Harga Server-Side**: proses checkout menghitung ulang harga dan total langsung dari tabel `produk` di database.
- **CSRF Protection**: token CSRF unik pada setiap form POST yang mengubah data.
- **XSS Protection**: fungsi helper `e()` membungkus `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Upload Validation**: pemeriksaan ukuran maks 2MB dan MIME type aktual melalui `finfo_file` (hanya JPG, PNG, WEBP) serta pencegahan eksekusi PHP di `uploads/.htaccess`.
