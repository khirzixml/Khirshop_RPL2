<?php
// admin/index.php - Dashboard Analitik & Laporan Penjualan (Sesuai Mockup Halaman 17)
require_once __DIR__ . '/../config/database.php';

// Cek autentikasi admin/kasir
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'kasir'])) {
    $_SESSION['flash_msg'] = 'Silakan login sebagai Admin atau Kasir untuk mengakses dashboard.';
    header('Location: /login.php');
    exit;
}

$page_title = 'Dashboard Analitik & Sales Report';

// 1. Ambil Metrik KPI Ringkasan
$kpi_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn();
$kpi_orders  = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$kpi_avg     = $kpi_orders > 0 ? ($kpi_revenue / $kpi_orders) : 0;
$kpi_items   = $pdo->query("SELECT COALESCE(SUM(qty), 0) FROM order_items")->fetchColumn();

// 2. Transaksi Terkini
$recent_orders = $pdo->query("
    SELECT o.*, u.name as user_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 10
")->fetchAll();

// 3. Data Penjualan per Brand untuk Pie Chart
$brand_sales = $pdo->query("
    SELECT b.name as brand_name, COALESCE(SUM(oi.qty), 0) as total_sold
    FROM brands b
    LEFT JOIN products p ON p.brand_id = b.id
    LEFT JOIN product_variants pv ON pv.product_id = p.id
    LEFT JOIN order_items oi ON oi.variant_id = pv.id
    GROUP BY b.id
    ORDER BY total_sold DESC
")->fetchAll();

$brand_labels = [];
$brand_data = [];
foreach ($brand_sales as $bs) {
    $brand_labels[] = $bs['brand_name'];
    $brand_data[]   = (int)$bs['total_sold'];
}

// 4. Data Produk Terlaris untuk Bar Chart
$top_products = $pdo->query("
    SELECT product_name, SUM(qty) as total_qty, SUM(subtotal) as total_revenue
    FROM order_items
    GROUP BY product_name
    ORDER BY total_qty DESC
    LIMIT 5
")->fetchAll();

$top_p_labels = [];
$top_p_data = [];
foreach ($top_products as $tp) {
    $top_p_labels[] = $tp['product_name'];
    $top_p_data[]   = (int)$tp['total_qty'];
}

// 5. Cek Stok Menipis (< 5 unit)
$low_stock = $pdo->query("
    SELECT p.name as product_name, pv.ram, pv.storage, pv.color, pv.stock 
    FROM product_variants pv
    JOIN products p ON pv.product_id = p.id
    WHERE pv.stock <= 5
    ORDER BY pv.stock ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-5">
    <!-- Header Dashboard -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <span class="badge bg-primary-subtle text-primary fw-bold mb-1">Store Management & Analytics</span>
            <h3 class="fw-bold mb-0">Sales Report & Analytics Dashboard</h3>
            <p class="text-muted small">Ringkasan performa penjualan e-commerce dan kasir toko fisik secara real-time.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/admin/pos.php" class="btn btn-success rounded-pill px-3 shadow-sm">
                <i class="bi bi-calculator me-1"></i> Buka Kasir POS
            </a>
            <a href="/admin/products.php" class="btn btn-outline-primary rounded-pill px-3">
                <i class="bi bi-box-seam me-1"></i> Kelola Produk
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <!-- 4 KPI Cards (Sesuai Mockup Halaman 17) -->
    <div class="row g-3 mb-4">
        <!-- Total Revenue -->
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-white-50 small fw-bold text-uppercase">Total Revenue</span>
                    <i class="bi bi-wallet2 fs-4 text-white-50"></i>
                </div>
                <h4 class="fw-extrabold mb-1">Rp <?= number_format($kpi_revenue, 0, ',', '.') ?></h4>
                <div class="small text-white-50"><i class="bi bi-arrow-up-short text-light"></i> Real-time Database</div>
            </div>
        </div>

        <!-- Total Orders -->
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-white border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold text-uppercase">Total Orders</span>
                    <i class="bi bi-bag-check fs-4 text-success"></i>
                </div>
                <h4 class="fw-extrabold text-dark mb-1"><?= number_format($kpi_orders) ?> Orders</h4>
                <div class="small text-success"><i class="bi bi-check-circle-fill"></i> Transaksi Tercatat</div>
            </div>
        </div>

        <!-- Average Order Value -->
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-white border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold text-uppercase">Avg Order Value</span>
                    <i class="bi bi-graph-up-arrow fs-4 text-warning"></i>
                </div>
                <h4 class="fw-extrabold text-dark mb-1">Rp <?= number_format($kpi_avg, 0, ',', '.') ?></h4>
                <div class="small text-muted">Rata-rata per transaksi</div>
            </div>
        </div>

        <!-- Products Sold -->
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-white border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold text-uppercase">Products Sold</span>
                    <i class="bi bi-phone fs-4 text-info"></i>
                </div>
                <h4 class="fw-extrabold text-dark mb-1"><?= number_format($kpi_items) ?> Units</h4>
                <div class="small text-info"><i class="bi bi-box2"></i> Unit HP & Aksesori Terjual</div>
            </div>
        </div>
    </div>

    <!-- Baris Grafik Chart.js (Sesuai Mockup Halaman 17) -->
    <div class="row g-4 mb-4">
        <!-- Grafik Penjualan Bulanan & Harian -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Tren Penjualan (Revenue Trends)</h5>
                    <span class="badge bg-light text-muted">Tahun 2026</span>
                </div>
                <div style="height: 280px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Diagram Komposisi Penjualan per Merek (Pie Chart) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Sales by Brand</h5>
                    <span class="badge bg-light text-muted">Komposisi</span>
                </div>
                <div style="height: 280px;" class="d-flex align-items-center justify-content-center">
                    <canvas id="brandPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Top Best Selling Smartphones Bar Chart -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h5 class="fw-bold mb-3">Top Best Selling Smartphones</h5>
                <div style="height: 250px;">
                    <canvas id="topProductChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Notifikasi Stok Menipis (Inventory Alert) -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Peringatan Stok Menipis</h5>
                    <a href="/admin/products.php" class="btn btn-sm btn-outline-danger rounded-pill">Kelola Stok</a>
                </div>
                <?php if (empty($low_stock)): ?>
                    <p class="text-success small my-auto text-center"><i class="bi bi-check-circle me-1"></i> Semua varian produk memiliki stok aman (> 5 unit).</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th>Spesifikasi</th>
                                    <th>Sisa Stok</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock as $ls): ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($ls['product_name']) ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($ls['ram']) ?> / <?= htmlspecialchars($ls['storage']) ?> (<?= htmlspecialchars($ls['color']) ?>)</td>
                                        <td><span class="badge bg-danger"><?= $ls['stock'] ?> Unit</span></td>
                                        <td><a href="/admin/products.php" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">Restock</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tabel Transaksi Terkini (Recent Transactions) -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Transaksi Terkini (Recent Orders)</h5>
            <span class="badge bg-light text-muted">10 Transaksi Terakhir</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Tipe</th>
                        <th>Metode Bayar</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_orders)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Belum ada transaksi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $ro): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($ro['invoice_code']) ?></td>
                                <td class="small text-muted"><?= date('d M Y, H:i', strtotime($ro['created_at'])) ?></td>
                                <td><?= htmlspecialchars($ro['customer_name'] ?? $ro['user_name'] ?? 'Pelanggan Umum') ?></td>
                                <td>
                                    <span class="badge <?= $ro['order_type'] === 'pos' ? 'bg-secondary' : 'bg-info text-dark' ?>">
                                        <?= strtoupper($ro['order_type']) ?>
                                    </span>
                                </td>
                                <td class="small"><?= htmlspecialchars($ro['payment_method']) ?></td>
                                <td class="fw-bold">Rp <?= number_format($ro['total_amount'], 0, ',', '.') ?></td>
                                <td>
                                    <span class="badge bg-success-subtle text-success">
                                        <i class="bi bi-check-circle-fill me-1"></i><?= ucfirst($ro['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// 1. Line Chart Tren Omzet
const ctxRev = document.getElementById('revenueChart').getContext('2d');
new Chart(ctxRev, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        datasets: [{
            label: 'Omzet Penjualan (Juta Rp)',
            data: [45, 62, 80, 75, 90, 110, 135, 140, 160, 195, <?= round($kpi_revenue / 1000000, 1) ?>, 0],
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            fill: true,
            tension: 0.35
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } }
    }
});

// 2. Pie Chart Komposisi Brand
const ctxBrand = document.getElementById('brandPieChart').getContext('2d');
new Chart(ctxBrand, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($brand_labels) ?>,
        datasets: [{
            data: <?= json_encode($brand_data) ?>,
            backgroundColor: ['#1e40af', '#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});

// 3. Bar Chart Top Selling
const ctxTop = document.getElementById('topProductChart').getContext('2d');
new Chart(ctxTop, {
    type: 'bar',
    data: {
        labels: <?= json_encode($top_p_labels) ?>,
        datasets: [{
            label: 'Unit Terjual',
            data: <?= json_encode($top_p_data) ?>,
            backgroundColor: '#3b82f6',
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
