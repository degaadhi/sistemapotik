<?php
session_start();

// Cek apakah user sudah login DAN role apoteker
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'APOTEKER') {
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

// Fetch Stats
 $totalProducts = $conn->query("SELECT COUNT(*) FROM obat WHERE aktif = 1")->fetchColumn();
// PERBAIKAN: user_id di stock_adjustments
 $totalStockAdjustments = $conn->query("SELECT COUNT(*) FROM stock_adjustments WHERE user_id = " . $_SESSION['user_id'])->fetchColumn();
// PERBAIKAN: user_id di transaksi
 $totalSales = $conn->query("SELECT COUNT(*) FROM transaksi WHERE user_id = " . $_SESSION['user_id'])->fetchColumn();
// PERBAIKAN: apoteker_id di resep (BUKAN user_id)
 $totalPrescriptions = $conn->query("SELECT COUNT(*) FROM resep WHERE apoteker_id = " . $_SESSION['user_id'])->fetchColumn();

// Fetch Today's Sales
 $stmt = $conn->query("SELECT t.*, u.nama as user_name 
                           FROM transaksi t 
                           LEFT JOIN users u ON t.user_id = u.id 
                           WHERE t.user_id = " . $_SESSION['user_id'] . " 
                           AND DATE(t.created_at) = CURDATE() 
                           ORDER BY t.created_at DESC 
                           LIMIT 8");
 $todaySales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Pending Prescriptions (PERBAIKAN PENTING)
// Ganti r.user_id MENJADI r.apoteker_id
 $stmt = $conn->query("SELECT r.id, r.pasien_nama, r.status, r.created_at 
                           FROM resep r 
                           WHERE r.apoteker_id = " . $_SESSION['user_id'] . " 
                           AND r.status = 'PENDING' 
                           ORDER BY r.created_at DESC 
                           LIMIT 8");
 $pendingPrescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Low Stock Products
 $stmt = $conn->query("SELECT id, kode_obat, nama_obat, satuan, stok, stok_minimum, harga_jual 
                           FROM obat 
                           WHERE stok < stok_minimum AND aktif = 1 
                           LIMIT 8");
 $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Dashboard Apoteker</title>
    <link rel="stylesheet" href="dashboard.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* DASHBOARD APOTEKER - GRID LAYOUT STYLE */

        /* Base Override for this page */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f8fafc;
        }

        /* Main Dashboard Grid Container */
        .dashboard-grid-container {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 1.5rem;
            padding: 0;
        }

        /* Full Width Stats */
        .full-stats-section {
            grid-column: span 12;
            margin-bottom: 1rem;
        }

        /* Section Title */
        .section-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0;
            border-bottom: 2px solid #e2e8f0;
        }

        .section-title h2 {
            font-size: 1.125rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }

        .section-title-icon {
            width: 1.25rem;
            height: 1.25rem;
            color: #10b981;
        }

        /* Stats Grid - 4 Columns Wide */
        .stats-grid-apoteker {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            width: 100%;
        }

        /* Content Card Grid - Masonry */
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        /* Dashboard Card - Compact & Horizontal Focus */
        .dash-card {
            background: white;
            border-radius: 1rem;
            padding: 1.25rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .dash-card:hover {
            box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.15);
            transform: translateY(-4px);
            border-color: #10b981;
        }

        .dash-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.25rem;
        }

        .dash-card-title {
            font-size: 0.9375rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dash-card-subtitle {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
            margin: 0;
        }

        .dash-card-body {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .dash-card-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e293b;
            line-height: 1;
            white-space: nowrap;
        }

        .dash-card-trend {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.25rem 0.625rem;
            border-radius: 0.375rem;
            white-space: nowrap;
        }

        .trend-up {
            background: #d1fae5;
            color: #047857;
        }

        .dash-card-action {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.625rem;
            background: linear-gradient(135deg, #d1fae5 0%, #6ee7b7 100%);
            color: #065f46;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            border: 1px solid #a7f3d0;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .dash-card-action:hover {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            transform: scale(1.1);
        }

        /* Product Card Mini */
        .product-card-mini {
            background: white;
            border-radius: 0.875rem;
            padding: 1rem;
            box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .product-card-mini:hover {
            box-shadow: 0 8px 16px -4px rgba(16, 185, 129, 0.15);
            transform: translateY(-2px);
            border-color: #10b981;
        }

        .product-name-mini {
            font-size: 0.875rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .product-stock-mini {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .stock-badge-low {
            background: #fee2e2;
            color: #dc2626;
            padding: 0.125rem 0.5rem;
            border-radius: 0.25rem;
            font-weight: 700;
        }

        .product-price-mini {
            font-size: 1.125rem;
            font-weight: 800;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Action Card Big */
        .action-card-big {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1rem;
            min-height: 160px;
            box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            text-decoration: none;
        }

        .action-card-big::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .action-card-big:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 15px 35px -5px rgba(16, 185, 129, 0.4);
        }

        .action-card-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: white;
            margin: 0;
            z-index: 1;
            position: relative;
        }

        .action-card-subtitle {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.8);
            margin: 0;
            z-index: 1;
            position: relative;
        }

        .action-card-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.625rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
            z-index: 1;
            position: relative;
        }

        .action-card-btn:hover {
            background: white;
            color: #10b981;
        }

        .action-card-icon {
            position: absolute;
            bottom: 1rem;
            right: 1rem;
            width: 3rem;
            height: 3rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
        }

        .action-card-icon svg {
            width: 1.5rem;
            height: 1.5rem;
            color: rgba(255, 255, 255, 0.4);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid-apoteker {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .dashboard-grid-container {
                display: flex;
                flex-direction: column;
            }
            .content-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .stats-grid-apoteker {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid-apoteker {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Include Sidebar Apoteker -->
        <?php include 'sidebar_apoteker.php'; ?>

        <!-- Main Content -->
        <main class="main-content" style="background: #f8fafc;">
            <!-- Top Header -->
            <header class="top-header" style="background: white; border-bottom: 1px solid #d1fae5;">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu" style="color: #10b981;"></i>
                    </button>
                    <h1 class="page-title" style="color: #1e293b;">Dashboard Apoteker</h1>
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
            <div class="dashboard-content" style="padding: 1.5rem; margin-top: 1rem; border-radius: 1rem; background: transparent; box-shadow: none;">
                <div class="dashboard-grid-container">

                    <!-- SECTION 1: STATISTICS (Full Width) -->
                    <div class="full-stats-section">
                        <div class="section-title">
                            <i data-lucide="bar-chart-3" class="section-title-icon"></i>
                            <h2>Statistik Utama</h2>
                        </div>
                        <div class="stats-grid-apoteker">
                            <div class="stat-card">
                                <div class="stat-header">
                                    <div class="stat-icon icon-blue">
                                        <i data-lucide="pill"></i>
                                    </div>
                                    <span class="stat-badge">Obat</span>
                                </div>
                                <div class="stat-value"><?php echo number_format($totalProducts, 0, ',', '.'); ?></div>
                                <div class="stat-description">Total produk aktif</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-header">
                                    <div class="stat-icon icon-green">
                                        <i data-lucide="package"></i>
                                    </div>
                                    <span class="stat-badge">Stok</span>
                                </div>
                                <div class="stat-value"><?php echo number_format($totalStockAdjustments, 0, ',', '.'); ?></div>
                                <div class="stat-description">Total adjustment stok</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-header">
                                    <div class="stat-icon icon-green">
                                        <i data-lucide="shopping-cart"></i>
                                    </div>
                                    <span class="stat-badge">Penjualan</span>
                                </div>
                                <div class="stat-value"><?php echo number_format($totalSales, 0, ',', '.'); ?></div>
                                <div class="stat-description">Total transaksi</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-header">
                                    <div class="stat-icon icon-purple">
                                        <i data-lucide="file-text"></i>
                                    </div>
                                    <span class="stat-badge">Resep</span>
                                </div>
                                <div class="stat-value"><?php echo number_format($totalPrescriptions, 0, ',', '.'); ?></div>
                                <div class="stat-description">Total resep</div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: TRANSAKSI HARI INI (Wide) -->
                    <div class="full-stats-section">
                        <div class="section-title">
                            <i data-lucide="trending-up" class="section-title-icon"></i>
                            <h2>Transaksi Hari Ini</h2>
                        </div>
                        <div class="content-grid">
                            <?php if (!empty($todaySales)): ?>
                                <?php foreach ($todaySales as $sale): ?>
                                    <div class="dash-card">
                                        <div class="dash-card-header">
                                            <span class="dash-card-title"><?php echo htmlspecialchars($sale['no_transaksi']); ?></span>
                                            <span class="dash-card-subtitle"><?php echo date('H:i', strtotime($sale['created_at'])); ?></span>
                                        </div>
                                        <div class="dash-card-body">
                                            <span class="dash-card-value">Rp <?php echo number_format($sale['total'], 0, ',', '.'); ?></span>
                                            <span class="dash-card-trend trend-up">Sukses</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="dash-card" style="justify-content: center; align-items: center; padding: 2rem;">
                                    <span class="dash-card-subtitle">Belum ada transaksi hari ini</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- SECTION 3: RESEP PENDING (Wide) -->
                    <div class="full-stats-section">
                        <div class="section-title">
                            <i data-lucide="file-text" class="section-title-icon"></i>
                            <h2>Resep Pending</h2>
                        </div>
                        <div class="content-grid">
                            <?php if (!empty($pendingPrescriptions)): ?>
                                <?php foreach ($pendingPrescriptions as $prescription): ?>
                                    <div class="dash-card">
                                        <div class="dash-card-header">
                                            <span class="dash-card-title">#<?php echo $prescription['id']; ?></span>
                                            <span class="dash-card-subtitle"><?php echo htmlspecialchars($prescription['pasien_nama']); ?></span>
                                        </div>
                                        <div class="dash-card-body">
                                            <div class="dash-card-action" onclick="window.location.href='resep_apoteker.php'">
                                                Proses
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="dash-card" style="justify-content: center; align-items: center; padding: 2rem;">
                                    <span class="dash-card-subtitle">Tidak ada resep pending</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- SECTION 4: STOK RENDAH (Wide) -->
                    <div class="full-stats-section">
                        <div class="section-title">
                            <i data-lucide="package-search" class="section-title-icon"></i>
                            <h2>Stok Rendah</h2>
                        </div>
                        <div class="content-grid">
                            <?php if (!empty($lowStockProducts)): ?>
                                <?php foreach ($lowStockProducts as $product): ?>
                                    <div class="product-card-mini">
                                        <span class="product-name-mini"><?php echo htmlspecialchars($product['nama_obat']); ?></span>
                                        <div class="product-stock-mini">
                                            <span class="dash-card-subtitle">Sisa: <?php echo $product['stok']; ?> <?php echo $product['satuan']; ?></span>
                                            <span class="stock-badge-low">!</span>
                                        </div>
                                        <div class="product-price-mini">Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="product-card-mini" style="justify-content: center; align-items: center; padding: 2rem;">
                                    <span class="dash-card-subtitle">Semua stok aman</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- SECTION 5: AKSI CEPAT (Big Cards) -->
                    <div class="full-stats-section">
                        <div class="section-title">
                            <i data-lucide="zap" class="section-title-icon"></i>
                            <h2>Aksi Cepat</h2>
                        </div>
                        <div class="content-grid" style="grid-template-columns: repeat(auto-fit, minmax(20rem, 1fr));">
                            <!-- Create Transaction Action -->
                            <a href="transaksi.php" class="action-card-big">
                                <div>
                                    <h3 class="action-card-title">Buat Transaksi</h3>
                                    <p class="action-card-subtitle">Lakukan transaksi baru sekarang</p>
                                </div>
                                <div class="action-card-btn">
                                    Transaksi
                                </div>
                                <div class="action-card-icon">
                                    <i data-lucide="shopping-cart"></i>
                                </div>
                            </a>

                            <!-- Search Product Action -->
                            <a href="obat.php" class="action-card-big" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.3);">
                                <div>
                                    <h3 class="action-card-title">Cari Obat</h3>
                                    <p class="action-card-subtitle">Cari dan ambil stok obat</p>
                                </div>
                                <div class="action-card-btn" style="background: rgba(255, 255, 255, 0.2); border-color: rgba(255, 255, 255, 0.3);">
                                    Cari
                                </div>
                                <div class="action-card-icon">
                                    <i data-lucide="search"></i>
                                </div>
                            </a>

                            <!-- View Stock Action -->
                            <a href="stock.php" class="action-card-big" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); box-shadow: 0 10px 25px -5px rgba(245, 158, 11, 0.3);">
                                <div>
                                    <h3 class="action-card-title">Lihat Stok</h3>
                                    <p class="action-card-subtitle">Cek history adjustment stok</p>
                                </div>
                                <div class="action-card-btn" style="background: rgba(255, 255, 255, 0.2); border-color: rgba(255, 255, 255, 0.3);">
                                    Stok
                                </div>
                                <div class="action-card-icon">
                                    <i data-lucide="package"></i>
                                </div>
                            </a>

                            <!-- View Sales Action -->
                            <a href="transaksi.php" class="action-card-big" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); box-shadow: 0 10px 25px -5px rgba(139, 92, 246, 0.3);">
                                <div>
                                    <h3 class="action-card-title">Riwayat Transaksi</h3>
                                    <p class="action-card-subtitle">Lihat semua transaksi sebelumnya</p>
                                </div>
                                <div class="action-card-btn" style="background: rgba(255, 255, 255, 0.2); border-color: rgba(255, 255, 255, 0.3);">
                                    Lihat
                                </div>
                                <div class="action-card-icon">
                                    <i data-lucide="history"></i>
                                </div>
                            </a>
                        </div>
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
                if (window.innerWidth > 1024) {
                    toggleSidebar();
                } else {
                    sidebar.classList.toggle('sidebar-open');
                }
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

        // Efek perpindahan sidebar (toggle)
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
                sidebar.classList.toggle('expanded');
            }
        }

        // Re-render Lucide icons
        setTimeout(() => {
            lucide.createIcons();
        }, 100);
    </script>
</body>
</html>