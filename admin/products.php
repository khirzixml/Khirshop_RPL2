<?php
// admin/products.php - Manajemen Master Produk & Varian Handphone
require_once __DIR__ . '/../config/database.php';

// Cek autentikasi
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'kasir'])) {
    header('Location: /login.php');
    exit;
}

$page_title = 'Kelola Produk & Varian Handphone';
$msg = '';
$err = '';

// Handle Tambah Produk Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    $name        = trim($_POST['name'] ?? '');
    $category_id = (int)$_POST['category_id'];
    $brand_id    = (int)$_POST['brand_id'];
    $description = trim($_POST['description'] ?? '');
    $image_url   = trim($_POST['image_url'] ?? 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600');

    // Data varian default
    $ram        = trim($_POST['ram'] ?? '8 GB');
    $storage    = trim($_POST['storage'] ?? '256 GB');
    $color      = trim($_POST['color'] ?? 'Black');
    $price_buy  = (float)str_replace(['.', ','], '', $_POST['price_buy'] ?? 0);
    $price_sell = (float)str_replace(['.', ','], '', $_POST['price_sell'] ?? 0);
    $stock      = (int)$_POST['stock'];

    if ($name === '' || $price_sell <= 0) {
        $err = 'Nama produk dan harga jual wajib diisi dengan benar.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (category_id, brand_id, name, description, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$category_id, $brand_id, $name, $description, $image_url]);
        $prod_id = $pdo->lastInsertId();

        $vStmt = $pdo->prepare("INSERT INTO product_variants (product_id, ram, storage, color, price_buy, price_sell, stock) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $vStmt->execute([$prod_id, $ram, $storage, $color, $price_buy, $price_sell, $stock]);

        $msg = "Produk <strong>" . htmlspecialchars($name) . "</strong> berhasil ditambahkan!";
    }
}

// Handle Update Stok Cepat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stock') {
    $var_id = (int)$_POST['variant_id'];
    $new_stk = (int)$_POST['new_stock'];
    $uStmt = $pdo->prepare("UPDATE product_variants SET stock = ? WHERE id = ?");
    $uStmt->execute([$new_stk, $var_id]);
    $msg = "Stok varian berhasil diperbarui menjadi $new_stk unit.";
}

// Handle Hapus Produk
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$del_id]);
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$del_id]);
    $msg = "Produk berhasil dihapus.";
}

// Ambil Kategori & Brands untuk dropdown form
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$brands     = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll();

// Ambil Seluruh Data Produk & Varian
$products = $pdo->query("
    SELECT 
        p.id AS product_id,
        p.name AS product_name,
        p.image_url,
        b.name AS brand_name,
        c.name AS category_name,
        pv.id AS variant_id,
        pv.ram,
        pv.storage,
        pv.color,
        pv.price_buy,
        pv.price_sell,
        pv.stock
    FROM products p
    JOIN brands b ON p.brand_id = b.id
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_variants pv ON pv.product_id = p.id
    ORDER BY p.id DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Manajemen Produk & Inventaris Handphone</h3>
            <p class="text-muted small">Kelola master data katalog, spesifikasi RAM/ROM, warna, harga, dan ketersediaan stok fisik.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="bi bi-plus-circle me-1"></i> Tambah Handphone Baru
            </button>
            <a href="/admin/index.php" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $msg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($err): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $err ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tabel Daftar Produk -->
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Foto</th>
                        <th>Nama Handphone / Merek</th>
                        <th>Kategori</th>
                        <th>Varian Spesifikasi</th>
                        <th>Warna</th>
                        <th>Harga Modal</th>
                        <th>Harga Jual</th>
                        <th>Stok Fisik</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada produk handphone terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="Thumb" class="rounded-3 border" style="width: 50px; height: 50px; object-fit: contain; background: #f8fafc;">
                                </td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($p['brand_name']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($p['category_name']) ?></td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary">
                                        <?= htmlspecialchars($p['ram']) ?> / <?= htmlspecialchars($p['storage']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($p['color']) ?></td>
                                <td class="text-muted small">Rp <?= number_format($p['price_buy'], 0, ',', '.') ?></td>
                                <td class="fw-bold text-primary">Rp <?= number_format($p['price_sell'], 0, ',', '.') ?></td>
                                <td>
                                    <form method="POST" action="/admin/products.php" class="d-flex align-items-center gap-1">
                                        <input type="hidden" name="action" value="update_stock">
                                        <input type="hidden" name="variant_id" value="<?= $p['variant_id'] ?>">
                                        <input type="number" name="new_stock" value="<?= $p['stock'] ?>" class="form-control form-control-sm text-center" style="width: 65px;" min="0">
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Simpan Perubahan Stok"><i class="bi bi-check"></i></button>
                                    </form>
                                </td>
                                <td class="text-center">
                                    <a href="/admin/products.php?delete=<?= $p['product_id'] ?>" onclick="return confirm('Yakin ingin menghapus produk ini?')" class="btn btn-sm btn-outline-danger rounded-circle" style="width: 32px; height: 32px;" title="Hapus Produk">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Produk -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Produk Handphone Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/admin/products.php">
                <input type="hidden" name="action" value="add_product">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nama Model / Seri Handphone</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: iPhone 16 Pro Max" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Merek (Brand)</label>
                            <select name="brand_id" class="form-select" required>
                                <?php foreach ($brands as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Kategori</label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Kapasitas RAM</label>
                            <select name="ram" class="form-select">
                                <option value="4 GB">4 GB</option>
                                <option value="6 GB">6 GB</option>
                                <option value="8 GB" selected>8 GB</option>
                                <option value="12 GB">12 GB</option>
                                <option value="16 GB">16 GB</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Penyimpanan Internal (ROM)</label>
                            <select name="storage" class="form-select">
                                <option value="64 GB">64 GB</option>
                                <option value="128 GB">128 GB</option>
                                <option value="256 GB" selected>256 GB</option>
                                <option value="512 GB">512 GB</option>
                                <option value="1 TB">1 TB</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Pilihan Warna</label>
                            <input type="text" name="color" class="form-control" placeholder="Natural Titanium / Black" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Harga Modal (Rp)</label>
                            <input type="number" name="price_buy" class="form-control" placeholder="20000000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Harga Jual Konsumen (Rp)</label>
                            <input type="number" name="price_sell" class="form-control" placeholder="22999000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Stok Awal</label>
                            <input type="number" name="stock" class="form-control" placeholder="10" value="10" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">URL Foto Produk</label>
                            <input type="url" name="image_url" class="form-control" placeholder="https://..." value="https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=600">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Deskripsi & Keunggulan</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Spesifikasi prosesor, kamera, layar..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
