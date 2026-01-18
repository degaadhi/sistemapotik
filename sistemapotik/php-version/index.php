<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Koneksi ke database
$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Ambil data statistik
try {
    // Total produk
    $stmt = $conn->query("SELECT COUNT(*) FROM products WHERE is_active = 1");
    $totalProducts = $stmt->fetchColumn();

    // Stok rendah
    $stmt = $conn->query("SELECT COUNT(*) FROM products WHERE stock < min_stock AND is_active = 1");
    $lowStockCount = $stmt->fetchColumn();

    // Penjualan hari ini
    $stmt = $conn->query("SELECT COALESCE(SUM(final_total), 0) FROM sales
                         WHERE DATE(created_at) = CURDATE() AND status = 'completed'");
    $salesToday = $stmt->fetchColumn();

    // Total pelanggan (total transaksi unik)
    $stmt = $conn->query("SELECT COUNT(DISTINCT user_id) FROM sales");
    $totalCustomers = $stmt->fetchColumn();

    // Produk stok rendah untuk alert
    $stmt = $conn->query("SELECT name, stock, unit, min_stock FROM products
                         WHERE stock < min_stock AND is_active = 1
                         ORDER BY stock ASC LIMIT 5");
    $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Transaksi terbaru
    $stmt = $conn->query("SELECT s.id, s.final_total, s.created_at, u.name as user_name
                         FROM sales s
                         JOIN users u ON s.user_id = u.id
                         ORDER BY s.created_at DESC LIMIT 5");
    $recentSales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Produk terlaris
    $stmt = $conn->query("SELECT p.name, SUM(si.quantity) as total_sold, SUM(si.subtotal) as total_revenue
                         FROM products p
                         JOIN sale_items si ON p.id = si.product_id
                         JOIN sales s ON si.sale_id = s.id
                         WHERE s.status = 'completed'
                         GROUP BY p.id, p.name
                         ORDER BY total_sold DESC LIMIT 5");
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    // Jika ada error, set default values
    $totalProducts = 0;
    $lowStockCount = 0;
    $salesToday = 0;
    $totalCustomers = 0;
    $lowStockProducts = [];
    $recentSales = [];
    $topProducts = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Dashboard</title>
    <link rel="stylesheet" href="dashboard.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon">
                    <i data-lucide="pill"></i>
                </div>
                <div>
                    <h2 class="app-name">Sistem Apotik</h2>
                    <p class="version">v1.0.0</p>
                </div>
            </div>

            <div class="user-info">
                <div class="avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)); ?>
                </div>
                <div class="user-details">
                    <p class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></p>
                    <p class="user-email"><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></p>
                </div>
                <span class="role-badge <?php echo $_SESSION['user_role'] === 'admin' ? 'admin' : 'apoteker'; ?>">
                    <?php echo ucfirst($_SESSION['user_role'] ?? 'User'); ?>
                </span>
            </div>

            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item active">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard</span>
                    <i data-lucide="chevron-right" class="arrow"></i>
                </a>
                <a href="products.php" class="nav-item">
                    <i data-lucide="pill"></i>
                    <span>Produk Obat</span>
                </a>
                <a href="sales.php" class="nav-item">
                    <i data-lucide="shopping-cart"></i>
                    <span>Penjualan</span>
                </a>
                <a href="stock.php" class="nav-item">
                    <i data-lucide="package"></i>
                    <span>Stok</span>
                </a>
                <a href="reports.php" class="nav-item">
                    <i data-lucide="bar-chart-3"></i>
                    <span>Laporan</span>
                </a>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <a href="users.php" class="nav-item">
                    <i data-lucide="users"></i>
                    <span>Pengguna</span>
                </a>
                <a href="settings.php" class="nav-item">
                    <i data-lucide="settings"></i>
                    <span>Pengaturan</span>
                </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">
                    <i data-lucide="log-out"></i>
                    Keluar
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu"></i>
                    </button>
                    <h1 class="page-title">Dashboard</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info">
                        <div class="header-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <h3 class="stat-title">Total Produk</h3>
                            <div class="stat-icon icon-blue">
                                <i data-lucide="pill"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo number_format($totalProducts, 0, ',', '.'); ?></div>
                        <div class="stat-description">obat tersedia</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3 class="stat-title">Stok Rendah</h3>
                            <div class="stat-icon icon-orange">
                                <i data-lucide="alert-circle"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo number_format($lowStockCount, 0, ',', '.'); ?></div>
                        <div class="stat-description">perlu restock</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3 class="stat-title">Penjualan Hari Ini</h3>
                            <div class="stat-icon icon-green">
                                <i data-lucide="shopping-cart"></i>
                            </div>
                        </div>
                        <div class="stat-value">Rp <?php echo number_format($salesToday, 0, ',', '.'); ?></div>
                        <div class="stat-description">transaksi berhasil</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3 class="stat-title">Total Pelanggan</h3>
                            <div class="stat-icon icon-purple">
                                <i data-lucide="users"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo number_format($totalCustomers, 0, ',', '.'); ?></div>
                        <div class="stat-description">user aktif</div>
                    </div>
                </div>

                <!-- Content Grid -->
                <div class="content-grid">
                    <!-- Recent Sales -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Transaksi Terbaru</h3>
                            <p class="card-description">Penjualan yang baru saja dilakukan</p>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentSales)): ?>
                                <div class="list-items">
                                    <?php foreach ($recentSales as $sale): ?>
                                        <div class="list-item">
                                            <div class="item-dot item-green"></div>
                                            <div class="item-content">
                                                <p class="item-title">Transaksi #<?php echo $sale['id']; ?></p>
                                                <p class="item-subtitle">oleh <?php echo htmlspecialchars($sale['user_name']); ?></p>
                                            </div>
                                            <div class="item-amount">Rp <?php echo number_format($sale['final_total'], 0, ',', '.'); ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="empty-state">Belum ada transaksi</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Low Stock Alert -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i data-lucide="alert-circle" class="alert-icon"></i>
                                Peringatan Stok Rendah
                            </h3>
                            <p class="card-description">Produk yang perlu segera di-restock</p>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($lowStockProducts)): ?>
                                <div class="list-items">
                                    <?php foreach ($lowStockProducts as $product): ?>
                                        <div class="list-item list-warning">
                                            <div class="item-content">
                                                <p class="item-title"><?php echo htmlspecialchars($product['name']); ?></p>
                                                <p class="item-subtitle">
                                                    Stok: <?php echo $product['stock']; ?> <?php echo $product['unit']; ?>
                                                    (Min: <?php echo $product['min_stock']; ?> <?php echo $product['unit']; ?>)
                                                </p>
                                            </div>
                                            <span class="badge badge-urgent">Urgent</span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="empty-state">Semua stok aman</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Top Products -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Produk Terlaris</h3>
                        <p class="card-description">Produk dengan penjualan tertinggi</p>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($topProducts)): ?>
                            <div class="product-list">
                                <?php foreach ($topProducts as $index => $product): ?>
                                    <div class="product-item">
                                        <div class="product-rank"><?php echo $index + 1; ?></div>
                                        <div class="product-content">
                                            <p class="product-name"><?php echo htmlspecialchars($product['name']); ?></p>
                                            <p class="product-sold"><?php echo $product['total_sold']; ?> terjual</p>
                                        </div>
                                        <div class="product-revenue">
                                            Rp <?php echo number_format($product['total_revenue'], 0, ',', '.'); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="empty-state">Belum ada data penjualan</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('sidebar-open');
            });
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                    sidebar.classList.remove('sidebar-open');
                }
            }
        });
    </script>
</body>
</html>
