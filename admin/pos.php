<?php
// admin/pos.php - Antarmuka Kasir Point of Sale (POS) Toko Fisik KhirShop
require_once __DIR__ . '/../config/database.php';

// Cek autentikasi
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'kasir'])) {
    header('Location: /login.php');
    exit;
}

$page_title = 'Kasir Point of Sale (POS)';
$success_order = null;
$error_pos = '';

// Proses Transaksi Kasir
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_pos') {
    $items_json = $_POST['items_json'] ?? '[]';
    $items      = json_decode($items_json, true);
    $paid       = (float)str_replace(['.', ','], '', $_POST['paid_amount'] ?? 0);
    $method     = trim($_POST['payment_method'] ?? 'Cash');
    $cust_name  = trim($_POST['customer_name'] ?? 'Pelanggan Toko (Walk-in)');

    if (empty($items)) {
        $error_pos = 'Keranjang transaksi kasir masih kosong. Silakan pilih produk terlebih dahulu.';
    } else {
        $total = 0;
        foreach ($items as $it) {
            $total += ($it['price'] * $it['qty']);
        }

        if ($paid < $total) {
            $error_pos = 'Nominal pembayaran kurang dari total tagihan! (Total: Rp ' . number_format($total, 0, ',', '.') . ', Bayar: Rp ' . number_format($paid, 0, ',', '.') . ')';
        } else {
            $change = $paid - $total;
            $invoice_code = 'POS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
            $cashier_id   = $_SESSION['user']['id'];

            // Simpan ke Orders
            $stmt = $pdo->prepare("
                INSERT INTO orders (invoice_code, cashier_id, order_type, customer_name, total_amount, paid_amount, change_amount, payment_method, status)
                VALUES (?, ?, 'pos', ?, ?, ?, ?, ?, 'completed')
            ");
            $stmt->execute([$invoice_code, $cashier_id, $cust_name, $total, $paid, $change, $method]);
            $order_id = $pdo->lastInsertId();

            // Simpan Order Items & Kurangi Stok
            $iStmt = $pdo->prepare("INSERT INTO order_items (order_id, variant_id, product_name, variant_info, qty, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $sStmt = $pdo->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ?");

            foreach ($items as $it) {
                $subtotal = $it['price'] * $it['qty'];
                $iStmt->execute([$order_id, $it['variant_id'], $it['name'], $it['info'], $it['qty'], $it['price'], $subtotal]);
                $sStmt->execute([$it['qty'], $it['variant_id']]);
            }

            $success_order = [
                'invoice' => $invoice_code,
                'date'    => date('d/m/Y H:i'),
                'cashier' => $_SESSION['user']['name'],
                'customer'=> $cust_name,
                'total'   => $total,
                'paid'    => $paid,
                'change'  => $change,
                'method'  => $method,
                'items'   => $items
            ];
        }
    }
}

// Ambil Seluruh Varian Produk untuk Item POS
$products = $pdo->query("
    SELECT 
        pv.id AS variant_id,
        p.name AS product_name,
        p.image_url,
        b.name AS brand_name,
        pv.ram,
        pv.storage,
        pv.color,
        pv.price_sell,
        pv.stock
    FROM product_variants pv
    JOIN products p ON pv.product_id = p.id
    JOIN brands b ON p.brand_id = b.id
    WHERE pv.stock > 0
    ORDER BY p.name ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <span class="badge bg-success-subtle text-success fw-bold">Point of Sale Terminal</span>
            <h4 class="fw-bold mb-0">Kasir Penjualan Toko Handphone</h4>
        </div>
        <div>
            <span class="text-muted small me-2"><i class="bi bi-person-badge"></i> Kasir: <strong><?= htmlspecialchars($_SESSION['user']['name']) ?></strong></span>
            <a href="/admin/index.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Dashboard</a>
        </div>
    </div>

    <?php if ($error_pos): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2"></i> <?= htmlspecialchars($error_pos) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Modal Cetak Struk Struk Kasir jika Berhasil -->
    <?php if ($success_order): ?>
        <div class="modal fade show d-block" style="background: rgba(0,0,0,0.6);" tabindex="-1">
            <div class="modal-dialog modal-sm modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 p-3 shadow-lg">
                    <!-- Format Struk Belanja Kasir -->
                    <div id="receiptContent" class="text-center font-monospace" style="font-size: 0.85rem;">
                        <h5 class="fw-bold mb-0">KHIRSHOP</h5>
                        <div class="small">Toko Handphone & Aksesori</div>
                        <div class="small text-muted mb-2">Jl. Raya Politeknik Purbaya, Tegal</div>
                        <div class="border-top border-bottom py-1 my-2 text-start">
                            <div>No: <strong><?= $success_order['invoice'] ?></strong></div>
                            <div>Tgl: <?= $success_order['date'] ?></div>
                            <div>Kasir: <?= htmlspecialchars($success_order['cashier']) ?></div>
                            <div>Plg: <?= htmlspecialchars($success_order['customer']) ?></div>
                        </div>
                        <table class="w-100 text-start my-2">
                            <?php foreach ($success_order['items'] as $it): ?>
                                <tr>
                                    <td colspan="2" class="fw-bold"><?= htmlspecialchars($it['name']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted"><?= $it['qty'] ?> x <?= number_format($it['price'], 0, ',', '.') ?></td>
                                    <td class="text-end fw-bold"><?= number_format($it['qty'] * $it['price'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                        <div class="border-top pt-2 text-start">
                            <div class="d-flex justify-content-between">
                                <span>TOTAL:</span>
                                <strong class="fs-6">Rp <?= number_format($success_order['total'], 0, ',', '.') ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>BAYAR (<?= $success_order['method'] ?>):</span>
                                <span>Rp <?= number_format($success_order['paid'], 0, ',', '.') ?></span>
                            </div>
                            <div class="d-flex justify-content-between text-success fw-bold">
                                <span>KEMBALI:</span>
                                <span>Rp <?= number_format($success_order['change'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                        <div class="small text-muted mt-3">
                            *** TERIMA KASIH ***<br>
                            Barang bergaransi resmi 1 tahun.
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button onclick="window.print()" class="btn btn-primary w-100 rounded-pill"><i class="bi bi-printer"></i> Cetak Struk</button>
                        <a href="/admin/pos.php" class="btn btn-outline-secondary w-100 rounded-pill">Transaksi Baru</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Pilih Produk HP & Aksesori -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="posSearch" class="form-control border-start-0" placeholder="Ketik nama model handphone / brand / spesifikasi..." onkeyup="filterPOS()">
                </div>
            </div>

            <div class="row row-cols-1 row-cols-md-2 g-3" id="posProductGrid" style="max-height: 650px; overflow-y: auto;">
                <?php foreach ($products as $p): ?>
                    <div class="col pos-item" data-keywords="<?= strtolower($p['product_name'] . ' ' . $p['brand_name'] . ' ' . $p['ram'] . ' ' . $p['storage'] . ' ' . $p['color']) ?>">
                        <div class="card h-100 border rounded-4 p-2 product-card" style="cursor: pointer;" onclick="addItemToPOS(<?= $p['variant_id'] ?>, '<?= addslashes($p['product_name']) ?>', '<?= addslashes($p['ram'] . '/' . $p['storage'] . ' - ' . $p['color']) ?>', <?= $p['price_sell'] ?>, <?= $p['stock'] ?>)">
                            <div class="d-flex gap-2 align-items-center">
                                <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="Thumb" class="rounded-3" style="width: 60px; height: 60px; object-fit: contain; background: #f8fafc;">
                                <div class="flex-grow-1">
                                    <div class="fw-bold small text-truncate" style="max-width: 170px;"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <div class="badge bg-light text-dark border" style="font-size: 0.7rem;"><?= htmlspecialchars($p['ram']) ?>/<?= htmlspecialchars($p['storage']) ?></div>
                                    <div class="text-primary fw-bold small mt-1">Rp <?= number_format($p['price_sell'], 0, ',', '.') ?></div>
                                </div>
                                <span class="badge bg-success-subtle text-success small">Stok: <?= $p['stock'] ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Kolom Kanan: Keranjang Kasir & Hitung Pembayaran -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 90px;">
                <h5 class="fw-bold mb-3"><i class="bi bi-cart3 text-primary me-2"></i>Daftar Belanja Kasir</h5>
                
                <div id="posCartList" class="mb-3" style="max-height: 240px; overflow-y: auto;">
                    <div class="text-center text-muted py-4 small" id="emptyCartText">
                        Belum ada item dipilih. Klik salah satu handphone di samping.
                    </div>
                </div>

                <div class="border-top pt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Tagihan:</span>
                        <strong class="fs-4 text-primary" id="dispTotal">Rp 0</strong>
                    </div>

                    <form method="POST" action="/admin/pos.php" id="posForm" onsubmit="return validateCheckout()">
                        <input type="hidden" name="action" value="process_pos">
                        <input type="hidden" name="items_json" id="itemsJson" value="[]">

                        <div class="mb-2">
                            <label class="form-label small fw-bold mb-1">Nama Pembeli (Opsional)</label>
                            <input type="text" name="customer_name" class="form-control form-control-sm" placeholder="Pelanggan Toko (Walk-in)">
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-bold mb-1">Metode Bayar</label>
                                <select name="payment_method" class="form-select form-select-sm">
                                    <option value="Cash">Cash (Tunai)</option>
                                    <option value="QRIS">QRIS</option>
                                    <option value="Debit Card">Debit / EDC</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold mb-1">Uang Diterima (Rp)</label>
                                <input type="number" name="paid_amount" id="inputPaid" class="form-control form-control-sm" placeholder="0" oninput="calcChange()">
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-2 rounded-3">
                            <span class="small fw-bold text-muted">Kembalian:</span>
                            <strong class="text-success fs-5" id="dispChange">Rp 0</strong>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Transaksi & Cetak Struk
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let cart = {};

function addItemToPOS(variantId, name, info, price, maxStock) {
    if (cart[variantId]) {
        if (cart[variantId].qty < maxStock) {
            cart[variantId].qty++;
        } else {
            alert('Stok fisik sudah mencapai batas maksimum (' + maxStock + ' unit)!');
        }
    } else {
        cart[variantId] = { variant_id: variantId, name: name, info: info, price: price, qty: 1, stock: maxStock };
    }
    renderPOSCart();
}

function updatePOSQty(variantId, delta) {
    if (cart[variantId]) {
        cart[variantId].qty += delta;
        if (cart[variantId].qty <= 0) {
            delete cart[variantId];
        } else if (cart[variantId].qty > cart[variantId].stock) {
            alert('Maksimal stok tercapai!');
            cart[variantId].qty = cart[variantId].stock;
        }
    }
    renderPOSCart();
}

function removePOSItem(variantId) {
    delete cart[variantId];
    renderPOSCart();
}

function renderPOSCart() {
    const list = document.getElementById('posCartList');
    const emptyText = document.getElementById('emptyCartText');
    const items = Object.values(cart);
    
    if (items.length === 0) {
        list.innerHTML = '<div class="text-center text-muted py-4 small" id="emptyCartText">Belum ada item dipilih. Klik salah satu handphone di samping.</div>';
        document.getElementById('dispTotal').innerText = 'Rp 0';
        document.getElementById('itemsJson').value = '[]';
        calcChange();
        return;
    }

    let html = '';
    let grandTotal = 0;

    items.forEach(it => {
        const sub = it.price * it.qty;
        grandTotal += sub;
        html += `
            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                <div style="max-width: 200px;">
                    <div class="fw-bold small text-truncate">${it.name}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">${it.info}</div>
                    <div class="text-primary fw-semibold" style="font-size: 0.8rem;">Rp ${sub.toLocaleString('id-ID')}</div>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="updatePOSQty(${it.variant_id}, -1)">-</button>
                    <span class="small fw-bold px-1">${it.qty}</span>
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="updatePOSQty(${it.variant_id}, 1)">+</button>
                    <button type="button" class="btn btn-xs btn-link text-danger ms-1" onclick="removePOSItem(${it.variant_id})"><i class="bi bi-trash"></i></button>
                </div>
            </div>
        `;
    });

    list.innerHTML = html;
    document.getElementById('dispTotal').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
    document.getElementById('itemsJson').value = JSON.stringify(items);
    calcChange();
}

function calcChange() {
    const items = Object.values(cart);
    let grandTotal = 0;
    items.forEach(it => grandTotal += (it.price * it.qty));

    const paid = parseFloat(document.getElementById('inputPaid').value) || 0;
    const change = paid - grandTotal;
    const dispChange = document.getElementById('dispChange');

    if (change >= 0) {
        dispChange.innerText = 'Rp ' + change.toLocaleString('id-ID');
        dispChange.className = 'text-success fs-5';
    } else {
        dispChange.innerText = 'Kurang Rp ' + Math.abs(change).toLocaleString('id-ID');
        dispChange.className = 'text-danger fs-5';
    }
}

function validateCheckout() {
    const items = Object.values(cart);
    if (items.length === 0) {
        alert('Keranjang kasir masih kosong!');
        return false;
    }
    let grandTotal = 0;
    items.forEach(it => grandTotal += (it.price * it.qty));

    const paid = parseFloat(document.getElementById('inputPaid').value) || 0;
    if (paid < grandTotal) {
        alert('Uang pembayaran kurang!');
        return false;
    }
    return true;
}

function filterPOS() {
    const q = document.getElementById('posSearch').value.toLowerCase();
    const cards = document.querySelectorAll('.pos-item');
    cards.forEach(c => {
        const kw = c.getAttribute('data-keywords');
        c.style.display = kw.includes(q) ? 'block' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
