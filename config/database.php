<?php
// config/database.php - Koneksi Database Cerdas (Mendukung MySQL XAMPP & SQLite Portabel)

if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    $sess_dir = __DIR__ . '/../sessions';
    if (!is_dir($sess_dir)) {
        @mkdir($sess_dir, 0777, true);
    }
    if (is_dir($sess_dir) && is_writable($sess_dir)) {
        session_save_path($sess_dir);
    }
    session_start();
}

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'khirshop_db';

$pdo = null;
$db_driver = '';

try {
    // 1. Coba hubungkan ke MySQL XAMPP terlebih dahulu
    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2
    ]);
    
    // Pastikan database khirshop_db dibuat jika belum ada
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `$db_name`;");
    $db_driver = 'mysql';

} catch (Exception $e) {
    // 2. Jika MySQL XAMPP belum menyala, gunakan SQLite agar langsung bisa dijalankan tanpa repot
    $sqlite_dir = __DIR__ . '/../database';
    if (!is_dir($sqlite_dir)) {
        mkdir($sqlite_dir, 0777, true);
    }
    $sqlite_path = $sqlite_dir . '/khirshop.sqlite';
    
    $pdo = new PDO("sqlite:" . $sqlite_path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $pdo->exec("PRAGMA foreign_keys = ON;");
    $db_driver = 'sqlite';
}

// Inisialisasi Tabel & Seed Data Otomatis jika database masih kosong
function initDatabase($pdo, $driver) {
    // Cek apakah tabel 'products' sudah ada
    try {
        $check = $pdo->query("SELECT 1 FROM products LIMIT 1");
    } catch (Exception $e) {
        // Buat tabel jika belum ada
        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL,
                    email TEXT NOT NULL UNIQUE,
                    password TEXT NOT NULL,
                    role TEXT DEFAULT 'customer',
                    phone TEXT,
                    address TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS categories (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL,
                    slug TEXT NOT NULL
                );

                CREATE TABLE IF NOT EXISTS brands (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL,
                    slug TEXT NOT NULL
                );

                CREATE TABLE IF NOT EXISTS suppliers (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL,
                    phone TEXT,
                    address TEXT
                );

                CREATE TABLE IF NOT EXISTS products (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    category_id INTEGER NOT NULL,
                    brand_id INTEGER NOT NULL,
                    name TEXT NOT NULL,
                    description TEXT,
                    image_url TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS product_variants (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    product_id INTEGER NOT NULL,
                    supplier_id INTEGER,
                    ram TEXT NOT NULL,
                    storage TEXT NOT NULL,
                    color TEXT NOT NULL,
                    price_buy REAL NOT NULL,
                    price_sell REAL NOT NULL,
                    stock INTEGER DEFAULT 0
                );

                CREATE TABLE IF NOT EXISTS orders (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    invoice_code TEXT NOT NULL UNIQUE,
                    user_id INTEGER,
                    cashier_id INTEGER,
                    order_type TEXT DEFAULT 'online',
                    customer_name TEXT,
                    total_amount REAL NOT NULL,
                    paid_amount REAL NOT NULL,
                    change_amount REAL DEFAULT 0,
                    payment_method TEXT DEFAULT 'Cash',
                    status TEXT DEFAULT 'completed',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS order_items (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    order_id INTEGER NOT NULL,
                    variant_id INTEGER NOT NULL,
                    product_name TEXT NOT NULL,
                    variant_info TEXT NOT NULL,
                    qty INTEGER NOT NULL,
                    unit_price REAL NOT NULL,
                    subtotal REAL NOT NULL
                );
            ");
        } else {
            // Skema MySQL
            $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
            $pdo->exec($sql);
        }

        // Jalankan Seeding Data Dummy KhirShop
        seedSampleData($pdo);
    }
}

function seedSampleData($pdo) {
    // 1. Akun Pengguna (Password: admin123, kasir123, customer123)
    $passAdmin = password_hash('admin123', PASSWORD_BCRYPT);
    $passKasir = password_hash('kasir123', PASSWORD_BCRYPT);
    $passUser  = password_hash('customer123', PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['Admin KhirShop', 'admin@khirshop.com', $passAdmin, 'admin', '081234567890']);
    $stmt->execute(['Kasir Store', 'kasir@khirshop.com', $passKasir, 'kasir', '081234567891']);
    $stmt->execute(['Budi Santoso', 'budi@gmail.com', $passUser, 'customer', '081298765432']);

    // 2. Kategori
    $cats = [
        ['Smartphone', 'smartphone'],
        ['Tablet', 'tablet'],
        ['Aksesori', 'accessories'],
        ['Smartwatch', 'smartwatch']
    ];
    $cStmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
    foreach ($cats as $c) { $cStmt->execute($c); }

    // 3. Brands
    $brands = [
        ['Apple', 'apple'],
        ['Samsung', 'samsung'],
        ['Xiaomi', 'xiaomi'],
        ['Google', 'google'],
        ['OPPO', 'oppo'],
        ['KhirShop Edition', 'khirshop']
    ];
    $bStmt = $pdo->prepare("INSERT INTO brands (name, slug) VALUES (?, ?)");
    foreach ($brands as $b) { $bStmt->execute($b); }

    // 4. Supplier
    $sStmt = $pdo->prepare("INSERT INTO suppliers (name, phone, address) VALUES (?, ?, ?)");
    $sStmt->execute(['PT Distributor Gadget Nusantara', '021-5551234', 'Jakarta Barat']);
    $sStmt->execute(['Global Mobile Wholesale', '024-8889999', 'Semarang']);

    // 5. Produk
    $products = [
        [1, 1, 'iPhone 16 Pro Max', 'Smartphone flagship Apple dengan chip A18 Bionic, kamera profesional, dan bodi Titanium.', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=600&auto=format&fit=crop&q=80'],
        [1, 2, 'Samsung Galaxy S24 Ultra', 'Flagship AI Phone terbaik Samsung, Snapdragon 8 Gen 3, S-Pen terintegrasi.', 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=600&auto=format&fit=crop&q=80'],
        [1, 4, 'Google Pixel 9 Pro', 'Kamera komputasi AI murni dari Google dengan prosesor Tensor G4 & layar Super Actua.', 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=600&auto=format&fit=crop&q=80'],
        [1, 3, 'Xiaomi 14', 'Flagship compact dengan lensa kamera Leica Summilux dan performa kencang.', 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600&auto=format&fit=crop&q=80'],
        [1, 6, 'Khir Neo X1', 'Edisi spesial KhirShop: Layar AMOLED 144Hz, baterai 6000mAh, dan garansi resmi toko 2 tahun.', 'https://images.unsplash.com/photo-1580910051074-3eb694886505?w=600&auto=format&fit=crop&q=80'],
        [3, 1, 'Apple 20W USB-C Power Adapter', 'Adaptor daya cepat asli Apple 20 Watt dengan port USB-C.', 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=600&auto=format&fit=crop&q=80']
    ];

    $pStmt = $pdo->prepare("INSERT INTO products (category_id, brand_id, name, description, image_url) VALUES (?, ?, ?, ?, ?)");
    foreach ($products as $p) { $pStmt->execute($p); }

    // 6. Varian Produk (Spesifikasi RAM, Storage, Warna, Harga Jual & Stok)
    $variants = [
        // iPhone 16 Pro Max (Prod ID: 1)
        [1, 1, '8 GB', '256 GB', 'Space Black', 21500000, 23999000, 15],
        [1, 1, '8 GB', '512 GB', 'Natural Titanium', 24500000, 27499000, 10],
        // Samsung S24 Ultra (Prod ID: 2)
        [2, 1, '12 GB', '256 GB', 'Titanium Gray', 19000000, 21999000, 18],
        [2, 1, '12 GB', '512 GB', 'Titanium Yellow', 21500000, 23999000, 8],
        // Google Pixel 9 Pro (Prod ID: 3)
        [3, 2, '16 GB', '256 GB', 'Obsidian Black', 16500000, 18500000, 12],
        // Xiaomi 14 (Prod ID: 4)
        [4, 2, '12 GB', '256 GB', 'Jade Green', 10500000, 11999000, 20],
        // Khir Neo X1 (Prod ID: 5)
        [5, 1, '12 GB', '512 GB', 'Solar Amber', 7000000, 8499000, 25],
        // Charger (Prod ID: 6)
        [6, 1, 'Standard', 'Standard', 'White', 300000, 450000, 50]
    ];

    $vStmt = $pdo->prepare("INSERT INTO product_variants (product_id, supplier_id, ram, storage, color, price_buy, price_sell, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($variants as $v) { $vStmt->execute($v); }

    // 7. Seed beberapa sample order untuk demonstrasi dashboard laporan
    $orders = [
        ['INV-202611-001', 3, null, 'online', 'Budi Santoso', 27499000, 27499000, 0, 'Bank Transfer', 'completed', '2026-11-18 10:15:00'],
        ['INV-202611-002', null, 2, 'pos', 'Walk-in Customer (Agus)', 21999000, 22000000, 1000, 'Cash', 'completed', '2026-11-19 14:30:00'],
        ['INV-202611-003', null, 2, 'pos', 'Walk-in Customer (Siti)', 8499000, 8500000, 1000, 'Cash', 'completed', '2026-11-20 16:45:00']
    ];
    $oStmt = $pdo->prepare("INSERT INTO orders (invoice_code, user_id, cashier_id, order_type, customer_name, total_amount, paid_amount, change_amount, payment_method, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($orders as $o) { $oStmt->execute($o); }

    // Rincian Item Order
    $items = [
        [1, 2, 'iPhone 16 Pro Max', '8 GB / 512 GB - Natural Titanium', 1, 27499000, 27499000],
        [2, 3, 'Samsung Galaxy S24 Ultra', '12 GB / 256 GB - Titanium Gray', 1, 21999000, 21999000],
        [3, 7, 'Khir Neo X1', '12 GB / 512 GB - Solar Amber', 1, 8499000, 8499000]
    ];
    $iStmt = $pdo->prepare("INSERT INTO order_items (order_id, variant_id, product_name, variant_info, qty, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($items as $it) { $iStmt->execute($it); }
}

// Jalankan inisialisasi
initDatabase($pdo, $db_driver);
?>
