<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    $sess_dir = __DIR__ . '/../sessions';
    if (!is_dir($sess_dir)) { @mkdir($sess_dir, 0777, true); }
    if (is_dir($sess_dir) && is_writable($sess_dir)) { session_save_path($sess_dir); }
    session_start();
}

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['qty'];
    }
}

$current_user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' - KhirShop' : 'KhirShop - Smart Mobile Store & POS' ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-khir sticky-top py-3">
    <div class="container">
        <a class="brand-logo" href="/index.php">
            <i class="bi bi-phone-flip text-primary fs-3"></i>
            <span>Khir<span class="text-primary">Shop</span></span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <!-- Search bar -->
            <form class="d-flex mx-auto col-lg-5 my-2 my-lg-0" action="/index.php" method="GET">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input class="form-control bg-light border-start-0" type="search" name="q" placeholder="Cari iPhone, Samsung, RAM, ROM..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                </div>
            </form>

            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item">
                    <a class="nav-link fw-semibold" href="/index.php"><i class="bi bi-grid me-1"></i> Katalog</a>
                </li>
                
                <!-- Keranjang Belanja -->
                <li class="nav-item">
                    <a class="nav-link position-relative px-3" href="/cart.php">
                        <i class="bi bi-bag fs-5"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="position-absolute top-1 start-100 translate-middle badge rounded-pill bg-primary">
                                <?= $cart_count ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <!-- User Dropdown / Login -->
                <?php if ($current_user): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; font-weight: 700;">
                                <?= strtoupper(substr($current_user['name'], 0, 1)) ?>
                            </div>
                            <span class="fw-semibold"><?= htmlspecialchars(explode(' ', $current_user['name'])[0]) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li><h6 class="dropdown-header">Role: <span class="badge bg-secondary"><?= strtoupper($current_user['role']) ?></span></h6></li>
                            <?php if (in_array($current_user['role'], ['admin', 'kasir'])): ?>
                                <li><a class="dropdown-item" href="/admin/index.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard Analitik</a></li>
                                <li><a class="dropdown-item" href="/admin/pos.php"><i class="bi bi-calculator me-2"></i>Kasir POS Toko</a></li>
                                <li><a class="dropdown-item" href="/admin/products.php"><i class="bi bi-box-seam me-2"></i>Kelola Produk & Stok</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item text-danger" href="/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-primary px-3 rounded-pill fw-semibold" href="/login.php">Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary px-3 rounded-pill fw-semibold" href="/register.php">Daftar</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="py-4">
