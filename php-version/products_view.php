<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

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

// Handle search
$search = $_GET['search'] ?? '';

// Build query - HANYA produk kategori 'apotek'
$where = ["is_active = 1", "category = 'apotek'"];
$params = [];

if (!empty($search)) {
    $where[] = "(name LIKE :search OR code LIKE :search OR description LIKE :search)";
    $params[':search'] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Fetch products
$sql = "SELECT * FROM products WHERE $whereClause ORDER BY name";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
$totalProducts = count($products);
$lowStockProducts = count(array_filter($products, fn($p) => $p['stock'] < $p['min_stock']));
$avgPrice = $totalProducts > 0 ? array_sum(array_column($products, 'price')) / $totalProducts : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Produk Apotek</title>
    <link rel="stylesheet" href="dashboard.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* PREMIUM APOTEKER PRODUCT PAGE STYLES - GREEN THEME */

        /* Base */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #ecfdf5;
        }

        /* Hero Banner - Green */
        .hero-banner {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 1.5rem;
            padding: 2rem 2rem 1.5rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px -10px rgba(16, 185, 129, 0.3);
        }

        .hero-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero-banner::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: 10%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.08) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-title {
            font-size: 2rem;
            font-weight: 800;
            color: white;
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }

        .hero-subtitle {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1.5rem;
            font-weight: 400;
        }

        .hero-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }

        .hero-stat-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            padding: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .hero-stat-value {
            font-size: 1.75rem;
            font-weight: 800;
            color: white;
            line-height: 1.2;
        }

        .hero-stat-label {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Premium Search Bar - Green */
        .premium-search-bar {
            background: white;
            border-radius: 1.25rem;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            padding: 1.5rem;
            margin-bottom: 2rem;
            position: sticky;
            top: 1rem;
            z-index: 100;
        }

        .search-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            align-items: center;
        }

        .premium-search-input {
            flex: 1;
            padding: 1rem 1.5rem;
            border: 2px solid #a7f3d0;
            border-radius: 0.875rem;
            font-size: 0.9375rem;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #f0fdf4;
        }

        .premium-search-input:focus {
            outline: none;
            border-color: #10b981;
            background: white;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
            transform: translateY(-1px);
        }

        .premium-search-input::placeholder {
            color: #6ee7b7;
            font-weight: 400;
        }

        .premium-btn {
            padding: 1rem 2rem;
            border-radius: 0.875rem;
            font-weight: 700;
            font-size: 0.9375rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            letter-spacing: 0.02em;
        }

        .premium-btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);
        }

        .premium-btn-primary:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
            transform: translateY(-2px);
        }

        .premium-btn-secondary {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #166534;
            border: 2px solid #a7f3d0;
        }

        .premium-btn-secondary:hover {
            background: white;
            border-color: #10b981;
            color: #10b981;
        }

        /* Masonry Grid */
        .masonry-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(20rem, 1fr));
            gap: 1.75rem;
            margin-top: 2rem;
        }

        /* Premium Product Card - Green */
        .premium-card {
            background: white;
            border-radius: 1.25rem;
            overflow: hidden;
            position: relative;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.07);
            border: 1px solid #d1fae5;
        }

        .premium-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px -10px rgba(16, 185, 129, 0.2);
            z-index: 10;
        }

        /* Card Header */
        .premium-card-header {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            padding: 1rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .premium-card-header::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 1.25rem;
            right: 1.25rem;
            height: 1px;
            background: linear-gradient(90deg, transparent 0%, rgba(16, 185, 129, 0.1) 50%, transparent 100%);
        }

        .premium-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.375rem 0.875rem;
            border-radius: 1.5rem;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .premium-badge-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.25);
        }

        .premium-badge-secondary {
            background: linear-gradient(135deg, #a7f3d0 0%, #6ee7b7 100%);
            color: #166534;
        }

        .product-code {
            background: #f0fdf4;
            color: #166534;
            padding: 0.375rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.6875rem;
            font-weight: 600;
            font-family: 'Courier New', monospace;
            letter-spacing: 0.05em;
            border: 1px solid #a7f3d0;
        }

        /* Card Body */
        .premium-card-body {
            padding: 1.5rem;
        }

        .premium-product-name {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 0.5rem;
            line-height: 1.3;
            letter-spacing: -0.01em;
        }

        .premium-product-category {
            display: inline-block;
            padding: 0.375rem 0.75rem;
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #166534;
            border-radius: 0.5rem;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.875rem;
            border: 1px solid #a7f3d0;
        }

        .premium-product-description {
            color: #475569;
            font-size: 0.875rem;
            line-height: 1.6;
            margin-bottom: 1.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Premium Product Details */
        .premium-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.25rem;
            padding: 1rem;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 0.875rem;
            border: 1px solid #a7f3d0;
        }

        .premium-detail {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8125rem;
            color: #166534;
            padding: 0.5rem;
            background: white;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .premium-detail:hover {
            background: #f0fdf4;
            transform: translateX(2px);
            border-color: #a7f3d0;
        }

        .premium-detail-icon {
            width: 1.125rem;
            height: 1.125rem;
            color: #10b981;
        }

        /* Premium Price - Green */
        .premium-price {
            display: flex;
            align-items: baseline;
            gap: 0.375rem;
            margin-bottom: 1.25rem;
        }

        .premium-price-currency {
            font-size: 1.125rem;
            font-weight: 600;
            color: #166534;
        }

        .premium-price-value {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.02em;
        }

        /* Premium Stock Progress */
        .premium-stock-section {
            margin-bottom: 1.25rem;
        }

        .premium-stock-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #166534;
        }

        .premium-stock-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.25rem 0.625rem;
            border-radius: 0.5rem;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .premium-stock-badge.low {
            background: linear-gradient(135deg, #fecaca 0%, #ef4444 100%);
            color: white;
        }

        .premium-stock-badge.ok {
            background: linear-gradient(135deg, #bbf7d0 0%, #10b981 100%);
            color: white;
        }

        .premium-stock-bar {
            width: 100%;
            height: 0.5rem;
            background: #dcfce7;
            border-radius: 0.25rem;
            overflow: hidden;
        }

        .premium-stock-progress {
            height: 100%;
            border-radius: 0.25rem;
            transition: width 0.3s ease;
        }

        .premium-stock-progress.low {
            background: linear-gradient(90deg, #fecaca 0%, #ef4444 100%);
        }

        .premium-stock-progress.medium {
            background: linear-gradient(90deg, #fcd34d 0%, #f59e0b 100%);
        }

        .premium-stock-progress.high {
            background: linear-gradient(90deg, #bbf7d0 0%, #10b981 100%);
        }

        /* Premium Action - Buy Only */
        .premium-actions {
            display: grid;
            grid-template-columns: 1fr;
        }

        .premium-action-btn {
            padding: 0.875rem 1.25rem;
            border: none;
            border-radius: 0.75rem;
            font-size: 0.8125rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            letter-spacing: 0.025em;
            text-decoration: none;
        }

        .premium-action-btn-buy {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.25);
        }

        .premium-action-btn-buy:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state-premium {
            background: white;
            border-radius: 1.5rem;
            padding: 4rem 3rem;
            text-align: center;
            border: 2px dashed #a7f3d0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .empty-state-icon {
            width: 6rem;
            height: 6rem;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            border: 2px solid #a7f3d0;
        }

        .empty-state-icon svg {
            width: 3rem;
            height: 3rem;
            color: #10b981;
        }

        .empty-state-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 1rem;
        }

        .empty-state-description {
            color: #475569;
            font-size: 1rem;
            line-height: 1.6;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .masonry-grid {
                grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr));
                gap: 1.5rem;
            }

            .hero-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .masonry-grid {
                grid-template-columns: 1fr;
                gap: 1.25rem;
            }

            .hero-banner {
                padding: 1.5rem;
            }

            .hero-title {
                font-size: 1.5rem;
            }

            .hero-stats {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .premium-details {
                grid-template-columns: 1fr;
            }

            .premium-price-value {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Include Sidebar Apoteker -->
        <?php include 'sidebar_apoteker.php'; ?>

        <!-- Main Content -->
        <main class="main-content" style="background: #ecfdf5;">
            <!-- Top Header -->
            <header class="top-header" style="background: white; border-bottom: 1px solid #d1fae5;">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu" style="color: #10b981;"></i>
                    </button>
                    <h1 class="page-title" style="color: #1e293b;">Produk Apotek</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info" style="background: #f0fdf4;">
                        <div class="header-avatar apoteker-header-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Apoteker'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div style="flex: 1; padding: 0;">
                <!-- Hero Banner - Green -->
                <div class="hero-banner">
                    <div class="hero-content">
                        <h1 class="hero-title">🏥 Katalog Produk Apotek</h1>
                        <p class="hero-subtitle">Lihat semua produk obat apotek yang tersedia untuk resep dokter</p>

                        <div class="hero-stats">
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalProducts, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Produk</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($lowStockProducts, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Stok Rendah</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">Rp <?php echo number_format($avgPrice, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Rata-rata</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">100%</div>
                                <div class="hero-stat-label">Tersedia</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Premium Search Bar - Green -->
                <div class="premium-search-bar">
                    <form method="GET" class="login-form">
                        <div class="search-row">
                            <input type="text" name="search" class="premium-search-input" placeholder="🔍 Cari nama, kode, atau deskripsi produk..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="premium-btn premium-btn-primary">
                                <i data-lucide="search" style="width: 1.25rem; height: 1.25rem;"></i>
                                <span>Cari</span>
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="products_view.php" class="premium-btn premium-btn-secondary">
                                    <i data-lucide="x" style="width: 1.25rem; height: 1.25rem;"></i>
                                    <span>Reset</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Products Masonry Grid - Green -->
                <?php if (!empty($products)): ?>
                    <div class="masonry-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="premium-card">
                                <div class="premium-card-header">
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <span class="premium-badge premium-badge-primary">
                                            Apotek
                                        </span>
                                        <span class="product-code"><?php echo htmlspecialchars($product['code']); ?></span>
                                    </div>
                                </div>

                                <div class="premium-card-body">
                                    <h3 class="premium-product-name">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </h3>
                                    <span class="premium-product-category">
                                        Obat Resep
                                    </span>

                                    <?php if (!empty($product['description'])): ?>
                                        <p class="premium-product-description">
                                            <?php echo htmlspecialchars($product['description']); ?>
                                        </p>
                                    <?php endif; ?>

                                    <!-- Premium Details Grid -->
                                    <div class="premium-details">
                                        <div class="premium-detail">
                                            <i data-lucide="package" class="premium-detail-icon"></i>
                                            <span>Stok: <strong><?php echo $product['stock']; ?></strong> <?php echo htmlspecialchars($product['unit']); ?></span>
                                        </div>
                                        <div class="premium-detail">
                                            <i data-lucide="calendar" class="premium-detail-icon"></i>
                                            <span>Kadaluarsa: <strong><?php echo !empty($product['expiry_date']) ? date('d/m/Y', strtotime($product['expiry_date'])) : 'N/A'; ?></strong></span>
                                        </div>
                                        <div class="premium-detail">
                                            <i data-lucide="factory" class="premium-detail-icon"></i>
                                            <span><?php echo htmlspecialchars($product['manufacturer'] ?? '-'); ?></span>
                                        </div>
                                        <div class="premium-detail">
                                            <i data-lucide="layers" class="premium-detail-icon"></i>
                                            <span>Min: <strong><?php echo $product['min_stock']; ?></strong></span>
                                        </div>
                                    </div>

                                    <!-- Premium Price - Green -->
                                    <div class="premium-price">
                                        <span class="premium-price-currency">Rp</span>
                                        <span class="premium-price-value"><?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                                    </div>

                                    <!-- Premium Stock Progress -->
                                    <div class="premium-stock-section">
                                        <div class="premium-stock-label">
                                            <span>Ketersediaan</span>
                                            <span class="premium-stock-badge <?php echo $product['stock'] < $product['min_stock'] ? 'low' : 'ok'; ?>">
                                                <?php echo $product['stock'] < $product['min_stock'] ? '⚠️ Rendah' : '✅ Aman'; ?>
                                            </span>
                                        </div>
                                        <div class="premium-stock-bar">
                                            <?php
                                                $percentage = min(100, ($product['stock'] / max(1, $product['min_stock'])) * 100);
                                                $progressClass = 'high';
                                                if ($percentage < 30) $progressClass = 'low';
                                                elseif ($percentage < 70) $progressClass = 'medium';
                                            ?>
                                            <div class="premium-stock-progress <?php echo $progressClass; ?>" style="width: <?php echo $percentage; ?>%;"></div>
                                        </div>
                                    </div>

                                    <!-- Premium Action - Buy Only -->
                                    <div class="premium-actions">
                                        <a href="transactions.php?add=<?php echo $product['id']; ?>" class="premium-action-btn premium-action-btn-buy">
                                            <i data-lucide="shopping-cart" style="width: 1.25rem; height: 1.25rem;"></i>
                                            <span>Tambah ke Transaksi</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="empty-state-premium">
                        <div class="empty-state-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="12" cy="12" r="3"></circle>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                        </div>
                        <h2 class="empty-state-title">Tidak Ada Produk</h2>
                        <p class="empty-state-description">
                            Belum ada produk kategori "apotek" yang tersedia.<br>
                            Silakan hubungi admin untuk menambahkan produk.
                        </p>
                    </div>
                <?php endif; ?>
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

        // Animate stock progress bars on scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const progressBar = entry.target.querySelector('.premium-stock-progress');
                    if (progressBar) {
                        const width = progressBar.style.width;
                        progressBar.style.width = '0%';
                        setTimeout(() => {
                            progressBar.style.width = width;
                        }, 200);
                    }
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.premium-card').forEach(card => {
            observer.observe(card);
        });

        // Re-render Lucide icons
        setTimeout(() => {
            lucide.createIcons();
        }, 100);
    </script>
</body>
</html>
