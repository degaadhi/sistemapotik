<?php
session_start();

// Cek apakah user sudah login DAN role admin (FIX CASE-SENSITIVE)
if (!isset($_SESSION['user_id']) || strtoupper($_SESSION['user_role']) !== 'ADMIN') {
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

// Handle search dan filter
 $search = $_GET['search'] ?? '';
 $category = $_GET['category'] ?? '';
 $status = $_GET['status'] ?? 'all';

// Build query
 $where = ["aktif = 1"]; // PERBAIKAN 1: aktif (bukan is_active)
 $params = [];

if (!empty($search)) {
    // PERBAIKAN 2: Kolom nama_obat, kode_obat, deskripsi (bukan name, code, description)
    $where[] = "(nama_obat LIKE :search OR kode_obat LIKE :search OR deskripsi LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($category)) {
    // PERBAIKAN 3: Kolom nama_kategori di table joined (bukan category)
    $where[] = "kategori_obat.nama_kategori = :category";
    $params[':category'] = $category;
}

if ($status === 'low') {
    // PERBAIKAN 4: Kolom stok, stok_minimum (bukan stock, min_stock)
    $where[] = "stok < stok_minimum";
}

 $whereClause = implode(' AND ', $where);

// Fetch products
// PERBAIKAN 5: Tabel obat, JOIN kategori_obat, kolom nama_obat
 $sql = "SELECT obat.*, kategori_obat.nama_kategori 
        FROM obat 
        LEFT JOIN kategori_obat ON obat.kategori_id = kategori_obat.id 
        WHERE $whereClause 
        ORDER BY obat.nama_obat";
 $stmt = $conn->prepare($sql);
 $stmt->execute($params);
 $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch semua kategori unik
// PERBAIKAN 6: Tabel kategori_obat (bukan obat)
 $stmt = $conn->query("SELECT DISTINCT id, nama_kategori FROM kategori_obat WHERE nama_kategori IS NOT NULL AND nama_kategori != '' ORDER BY nama_kategori");
 $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
 $totalProducts = count($products);
 $totalCategories = count($categories);
 $lowStockProducts = count(array_filter($products, fn($p) => $p['stok'] < $p['stok_minimum']));

// Calculate average price safely
// PERBAIKAN 7: Kolom harga_jual (bukan price)
 $prices = array_column($products, 'harga_jual');
 $avgPrice = count($prices) > 0 ? array_sum($prices) / count($prices) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Produk Obat</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="products.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* (CSS TIDAK DIUBAH) */
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Include Sidebar Admin -->
        <?php include 'sidebar_admin.php'; ?>

        <!-- Main Content -->
        <main class="main-content" style="background: #f8fafc;">
            <!-- Top Header -->
            <header class="top-header" style="background: white; border-bottom: 1px solid #e2e8f0;">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu" style="color: #4f46e5;"></i>
                    </button>
                    <h1 class="page-title" style="color: #1e293b;">Produk Obat</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info" style="background: #f8fafc;">
                        <div class="header-avatar admin-header-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div style="flex: 1; padding: 0;">
                <!-- Hero Banner -->
                <div class="hero-banner">
                    <div class="hero-content">
                        <h1 class="hero-title">🏥 Katalog Produk Obat</h1>
                        <p class="hero-subtitle">Kelola semua produk obat yang tersedia di apotik Anda</p>

                        <div class="hero-stats">
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalProducts, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Produk</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalCategories, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Kategori</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($lowStockProducts, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Stok Rendah</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">Rp <?php echo number_format($avgPrice, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Rata-rata</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Premium Search Bar -->
                <div class="premium-search-bar">
                    <form method="GET" class="login-form">
                        <div class="search-row">
                            <input type="text" name="search" class="premium-search-input" placeholder="🔍 Cari nama, kode, atau deskripsi..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="premium-btn premium-btn-primary">
                                <i data-lucide="search" style="width: 1.25rem; height: 1.25rem;"></i>
                                <span>Cari</span>
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="products.php" class="premium-btn premium-btn-secondary">
                                    <i data-lucide="x" style="width: 1.25rem; height: 1.25rem;"></i>
                                    <span>Reset</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Category Filters -->
                        <div class="category-filters">
                            <a href="products.php" class="category-filter <?php echo empty($category) ? 'active' : ''; ?>">
                                Semua
                            </a>
                            <?php foreach ($categories as $cat): ?>
                                <a href="?category=<?php echo urlencode($cat['nama_kategori']); ?>" class="category-filter <?php echo $category === $cat['nama_kategori'] ? 'active' : ''; ?>">
                                    <?php echo htmlspecialchars($cat['nama_kategori']); ?>
                                </a>
                            <?php endforeach; ?>
                            <a href="?status=low" class="category-filter status-filter-warning <?php echo $status === 'low' ? 'active' : ''; ?>">
                                <i data-lucide="alert-triangle" style="width: 1rem; height: 1rem; display: inline; vertical-align: middle;"></i>
                                Stok Rendah
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Products Masonry Grid -->
                <?php if (!empty($products)): ?>
                    <div class="masonry-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="premium-card">
                                <div class="premium-card-header">
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <span class="premium-badge <?php echo empty($product['nama_kategori']) ? 'premium-badge-primary' : 'premium-badge-secondary'; ?>">
                                            <?php echo empty($product['nama_kategori']) ? 'Umum' : htmlspecialchars($product['nama_kategori']); ?>
                                        </span>
                                        <span class="product-code"><?php echo htmlspecialchars($product['kode_obat']); ?></span>
                                    </div>
                                </div>

                                <div class="premium-card-body">
                                    <h3 class="premium-product-name">
                                        <?php echo htmlspecialchars($product['nama_obat']); ?>
                                    </h3>

                                    <?php if (!empty($product['deskripsi'])): ?>
                                        <p class="premium-product-description">
                                            <?php echo htmlspecialchars($product['deskripsi']); ?>
                                        </p>
                                    <?php endif; ?>

                                    <!-- Premium Details Grid -->
                                    <div class="premium-details">
                                        <div class="premium-detail">
                                            <i data-lucide="package" class="premium-detail-icon"></i>
                                            <span>Stok: <strong><?php echo $product['stok']; ?></strong> <?php echo htmlspecialchars($product['satuan']); ?></span>
                                        </div>
                                        <div class="premium-detail">
                                            <i data-lucide="calendar" class="premium-detail-icon"></i>
                                            <span>Kadaluarsa: <strong><?php echo !empty($product['tanggal_kadaluarsa']) ? date('d/m/Y', strtotime($product['tanggal_kadaluarsa'])) : 'N/A'; ?></strong></span>
                                        </div>
                                    </div>

                                    <!-- Premium Price -->
                                    <div class="premium-price">
                                        <span class="premium-price-currency">Rp</span>
                                        <span class="premium-price-value"><?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></span>
                                    </div>

                                    <!-- Premium Stock Progress -->
                                    <div class="premium-stock-section">
                                        <div class="premium-stock-label">
                                            <span>Ketersediaan Stok</span>
                                            <span class="premium-stock-badge <?php echo $product['stok'] < $product['stok_minimum'] ? 'low' : 'ok'; ?>">
                                                <?php echo $product['stok'] < $product['stok_minimum'] ? '⚠️ Rendah' : '✅ Aman'; ?>
                                            </span>
                                        </div>
                                        <div class="premium-stock-bar">
                                            <?php
                                                $percentage = 0;
                                                if ($product['stok_minimum'] > 0) {
                                                    $percentage = min(100, ($product['stok'] / $product['stok_minimum']) * 100);
                                                }
                                                $progressClass = 'high';
                                                if ($percentage < 30) $progressClass = 'low';
                                                elseif ($percentage < 70) $progressClass = 'medium';
                                            ?>
                                            <div class="premium-stock-progress <?php echo $progressClass; ?>" style="width: <?php echo $percentage; ?>%;"></div>
                                        </div>
                                    </div>

                                    <!-- Premium Actions -->
                                    <div class="premium-actions">
                                        <a href="?action=edit&id=<?php echo $product['id']; ?>" class="premium-action-btn premium-action-btn-primary">
                                            <i data-lucide="edit-2" class="premium-action-btn-icon"></i>
                                            <span>Edit Produk</span>
                                        </a>
                                        <form method="POST" style="display: contents;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="premium-action-btn premium-action-btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">
                                                <i data-lucide="trash-2" class="premium-action-btn-icon"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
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
                            Belum ada produk obat yang sesuai dengan pencarian atau filter Anda.<br>
                            Silakan ubah filter atau tambah produk baru.
                        </p>
                        <a href="?action=add" class="premium-btn premium-btn-primary" style="margin-top: 1rem; display: inline-block;">
                            <i data-lucide="plus-circle" style="width: 1.25rem; height: 1.25rem;"></i>
                            <span>Tambah Produk Pertama</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Floating Add Button -->
            <a href="?action=add" class="floating-add-btn" title="Tambah Produk Baru">
                <i data-lucide="plus" style="width: 2rem; height: 2rem;"></i>
            </a>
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