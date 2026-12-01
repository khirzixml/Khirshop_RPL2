<?php
// cart.php - Halaman Keranjang & Checkout (Sesuai Mockup Halaman 16)
require_once __DIR__ . '/config/database.php';

$page_title = 'Shopping Cart';

// Handle Cart Actions (Update, Remove, Clear, Checkout)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_qty') {
        $var_id = (int)$_POST['variant_id'];
        $new_qty = (int)$_POST['qty'];
        if ($new_qty > 0 && isset($_SESSION['cart'][$var_id])) {
            $_SESSION['cart'][$var_id]['qty'] = $new_qty;
        } elseif ($new_qty <= 0 && isset($_SESSION['cart'][$var_id])) {
            unset($_SESSION['cart'][$var_id]);
        }
        header('Location: /cart.php');
        exit;
    }

    if ($action === 'remove_item') {
        $var_id = (int)$_POST['variant_id'];
        unset($_SESSION['cart'][$var_id]);
        $_SESSION['flash_msg'] = "Item berhasil dihapus dari keranjang.";
        header('Location: /cart.php');
        exit;
    }

    if ($action === 'checkout') {
        $cart = $_SESSION['cart'] ?? [];
        if (!empty($cart)) {
            $customer_name   = trim($_POST['customer_name'] ?? 'Pelanggan Online');
            $customer_phone  = trim($_POST['customer_phone'] ?? '');
            $payment_method  = trim($_POST['payment_method'] ?? 'Bank Transfer');
            $user_id         = $_SESSION['user']['id'] ?? null;
            $invoice_code    = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            // Hitung Grand Total
            $grand_total = 0;
            foreach ($cart as $item) {
                $grand_total += ($item['price'] * $item['qty']);
            }

            // Simpan ke Orders
            $stmt = $pdo->prepare("
                INSERT INTO orders (invoice_code, user_id, order_type, customer_name, total_amount, paid_amount, payment_method, status) 
                VALUES (?, ?, 'online', ?, ?, ?, ?, 'completed')
            ");
            $stmt->execute([$invoice_code, $user_id, $customer_name, $grand_total, $grand_total, $payment_method]);
            $order_id = $pdo->lastInsertId();

            // Simpan ke Order Items & Kurangi Stok
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, variant_id, product_name, variant_info, qty, unit_price, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stockStmt = $pdo->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ?");

            foreach ($cart as $item) {
                $subtotal = $item['price'] * $item['qty'];
                $itemStmt->execute([
                    $order_id,
                    $item['variant_id'],
                    $item['product_name'],
                    $item['variant_info'],
                    $item['qty'],
                    $item['price'],
                    $subtotal
                ]);
                $stockStmt->execute([$item['qty'], $item['variant_id']]);
            }

            // Kosongkan keranjang
            $_SESSION['cart'] = [];
            $_SESSION['last_order'] = [
                'invoice' => $invoice_code,
                'total'   => $grand_total,
                'name'    => $customer_name,
                'method'  => $payment_method
            ];

            header('Location: /cart.php?success=1');
            exit;
        }
    }
}

$cart = $_SESSION['cart'] ?? [];
$total_products = 0;
$subtotal_price = 0;
foreach ($cart as $c) {
    $total_products += $c['qty'];
    $subtotal_price += ($c['price'] * $c['qty']);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <!-- Sukses Checkout View -->
    <?php if (isset($_GET['success']) && isset($_SESSION['last_order'])): 
        $order = $_SESSION['last_order'];
    ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center my-4 mx-auto" style="max-width: 600px;">
            <div class="display-3 text-success mb-3"><i class="bi bi-check-circle-fill"></i></div>
            <h3 class="fw-bold">Pesanan Berhasil Dibuat!</h3>
            <p class="text-muted">Terima kasih telah berbelanja di KhirShop. Nomor invoice dan detail pesanan Anda:</p>
            
            <div class="bg-light p-3 rounded-3 text-start mb-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Nomor Invoice:</span>
                    <strong class="text-primary"><?= htmlspecialchars($order['invoice']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Nama Pemesan:</span>
                    <strong><?= htmlspecialchars($order['name']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Metode Pembayaran:</span>
                    <strong><?= htmlspecialchars($order['method']) ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="fw-bold">Total Pembayaran:</span>
                    <strong class="text-success fs-5">Rp <?= number_format($order['total'], 0, ',', '.') ?></strong>
                </div>
            </div>

            <div class="d-flex justify-content-center gap-2">
                <a href="/index.php" class="btn btn-primary rounded-pill px-4">Lanjut Belanja</a>
                <a href="/admin/index.php" class="btn btn-outline-secondary rounded-pill px-4">Cek di Dashboard Admin</a>
            </div>
        </div>
    <?php else: ?>

        <!-- Navigasi Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="/index.php" class="text-decoration-none">Products</a></li>
                <li class="breadcrumb-item active" aria-current="page">Shopping Cart</li>
            </ol>
        </nav>

        <h3 class="fw-bold mb-4">Shopping Cart <span class="badge bg-light text-muted fw-normal fs-6"><?= $total_products ?> Items</span></h3>

        <?php if (empty($cart)): ?>
            <div class="card p-5 text-center border-0 shadow-sm rounded-4">
                <div class="fs-1 text-muted mb-3"><i class="bi bi-bag-x"></i></div>
                <h5>Keranjang Belanja Anda Masih Kosong</h5>
                <p class="text-muted">Jelajahi etalase kami untuk menemukan handphone dan aksesori favorit Anda.</p>
                <div>
                    <a href="/index.php" class="btn btn-primary rounded-pill px-4">Mulai Belanja Sekarang</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <!-- Daftar Item Keranjang (Sesuai Mockup Halaman 16) -->
                <div class="col-lg-8">
                    <?php foreach ($cart as $var_id => $item): ?>
                        <div class="cart-item-row d-flex flex-wrap shadow-sm">
                            <div style="width: 90px; height: 90px; background: #f8fafc;" class="rounded-3 d-flex align-items-center justify-content-center me-3 p-1">
                                <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="Thumbnail" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                            </div>

                            <div class="flex-grow-1 me-3">
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($item['product_name']) ?></h6>
                                <div class="badge bg-light text-dark border mb-2"><?= htmlspecialchars($item['variant_info']) ?></div>
                                <div class="text-primary fw-bold">Rp <?= number_format($item['price'], 0, ',', '.') ?></div>
                            </div>

                            <!-- Qty Controller -->
                            <div class="d-flex align-items-center gap-2 me-4 my-2">
                                <form method="POST" action="/cart.php" class="d-inline">
                                    <input type="hidden" name="action" value="update_qty">
                                    <input type="hidden" name="variant_id" value="<?= $var_id ?>">
                                    <input type="hidden" name="qty" value="<?= $item['qty'] - 1 ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 32px; height: 32px;">-</button>
                                </form>
                                <span class="fw-bold px-2"><?= $item['qty'] ?></span>
                                <form method="POST" action="/cart.php" class="d-inline">
                                    <input type="hidden" name="action" value="update_qty">
                                    <input type="hidden" name="variant_id" value="<?= $var_id ?>">
                                    <input type="hidden" name="qty" value="<?= $item['qty'] + 1 ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 32px; height: 32px;">+</button>
                                </form>
                            </div>

                            <!-- Total Per Item & Tombol Hapus -->
                            <div class="text-end ms-auto">
                                <div class="fw-bold text-dark mb-1">
                                    Rp <?= number_format($item['price'] * $item['qty'], 0, ',', '.') ?>
                                </div>
                                <form method="POST" action="/cart.php">
                                    <input type="hidden" name="action" value="remove_item">
                                    <input type="hidden" name="variant_id" value="<?= $var_id ?>">
                                    <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none p-0">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <a href="/index.php" class="text-decoration-none fw-semibold">
                            <i class="bi bi-arrow-left me-1"></i> Continue Shopping
                        </a>
                    </div>
                </div>

                <!-- Order Summary Sidebar (Sesuai Mockup Halaman 16) -->
                <div class="col-lg-4">
                    <div class="cart-summary-box shadow-sm">
                        <h5 class="fw-bold mb-3">Order Summary</h5>

                        <div class="d-flex justify-content-between text-muted mb-2">
                            <span>Total Products:</span>
                            <span class="fw-semibold text-dark"><?= $total_products ?> Units</span>
                        </div>

                        <div class="d-flex justify-content-between text-muted mb-2">
                            <span>Subtotal:</span>
                            <span class="fw-semibold text-dark">Rp <?= number_format($subtotal_price, 0, ',', '.') ?></span>
                        </div>

                        <div class="d-flex justify-content-between text-muted mb-2">
                            <span>Shipping:</span>
                            <span class="text-success fw-bold">Free</span>
                        </div>

                        <div class="d-flex justify-content-between text-muted mb-3">
                            <span>Discount / Promo:</span>
                            <span class="text-dark">Rp 0</span>
                        </div>

                        <!-- Voucher Input -->
                        <div class="input-group mb-3">
                            <input type="text" class="form-control form-control-sm" placeholder="Enter Voucher Code">
                            <button class="btn btn-sm btn-primary" type="button">Apply Voucher</button>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold fs-6">Grand Total:</span>
                            <span class="fs-4 fw-extrabold text-primary">Rp <?= number_format($subtotal_price, 0, ',', '.') ?></span>
                        </div>

                        <!-- Modal / Form Checkout -->
                        <button type="button" class="btn btn-primary w-100 py-2 rounded-pill fw-bold mb-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#checkoutModal">
                            Proceed To Checkout
                        </button>

                        <div class="text-center">
                            <div class="small text-muted mb-2">Payment Methods</div>
                            <div class="d-flex justify-content-center gap-3 fs-3 text-secondary">
                                <i class="bi bi-credit-card-2-front" title="Visa / Master"></i>
                                <i class="bi bi-qr-code-scan" title="QRIS"></i>
                                <i class="bi bi-bank" title="Bank Transfer"></i>
                                <i class="bi bi-wallet2" title="E-Wallet"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<!-- Modal Checkout -->
<div class="modal fade" id="checkoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Konfirmasi Pemesanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/cart.php">
                <div class="modal-body">
                    <input type="hidden" name="action" value="checkout">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Penerima</label>
                        <input type="text" name="customer_name" class="form-control" required value="<?= htmlspecialchars($_SESSION['user']['name'] ?? '') ?>" placeholder="Nama lengkap">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor Telepon / WhatsApp</label>
                        <input type="tel" name="customer_phone" class="form-control" required placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Metode Pembayaran</label>
                        <select name="payment_method" class="form-select">
                            <option value="Bank Transfer (BCA / Mandiri)">Bank Transfer (BCA / Mandiri)</option>
                            <option value="QRIS / E-Wallet (GoPay, OVO, Dana)">QRIS / E-Wallet (GoPay, OVO, Dana)</option>
                            <option value="Kartu Kredit / Debit">Kartu Kredit / Debit</option>
                            <option value="COD (Bayar di Tempat)">Cash on Delivery (COD)</option>
                        </select>
                    </div>
                    <div class="p-3 bg-light rounded-3 text-muted small">
                        Total tagihan Anda adalah <strong>Rp <?= number_format($subtotal_price, 0, ',', '.') ?></strong>. Setelah klik tombol, pesanan akan langsung diproses dan stok produk otomatis berkurang.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Kirim Pesanan Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
