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

// Handle search dan filter
 $search = $_GET['search'] ?? '';
 $type = $_GET['type'] ?? '';
 $role = $_SESSION['user_role'] ?? '';

// Build query
 $where = ["1=1"];
 $params = [];

// Filter berdasarkan role (APOTEKER uppercase)
if ($role === 'APOTEKER') { 
    $where[] = "s.user_id = :user_id";
    $params[':user_id'] = $_SESSION['user_id'];
}

if (!empty($search)) {
    // Join tabel obat untuk mencari nama/kode/keterangan
    $where[] = "(o.nama_obat LIKE :search OR o.kode_obat LIKE :search OR s.keterangan LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($type)) {
    // Mapping URL type ke Database value
    $mappedType = $type;
    if ($type === 'increase') $mappedType = 'IN';
    if ($type === 'decrease') $mappedType = 'OUT';
    
    $where[] = "s.jenis_pengubahan = :type";
    $params[':type'] = $mappedType;
}

 $whereClause = implode(' AND ', $where);

// Fetch stock adjustments (FULL DATABASE FIX)
 $sql = "SELECT s.*, o.nama_obat, o.kode_obat, o.satuan, u.nama as user_name
         FROM stock_adjustments s
         LEFT JOIN obat o ON s.obat_id = o.id
         LEFT JOIN users u ON s.user_id = u.id
         WHERE $whereClause
         ORDER BY s.created_at DESC";
 $stmt = $conn->prepare($sql);
 $stmt->execute($params);
 $adjustments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
 $totalAdjustments = count($adjustments);
 $increases = count(array_filter($adjustments, fn($a) => $a['jenis_pengubahan'] === 'IN'));
 $decreases = count(array_filter($adjustments, fn($a) => $a['jenis_pengubahan'] === 'OUT'));

// Calculate average amount safely
 $amounts = array_column($adjustments, 'jumlah_pengubahan');
 $avgAmount = count($amounts) > 0 ? abs(array_sum($amounts)) / count($amounts) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Manajemen Stok</title>
    <!-- Load CSS External (Agar Sama Persis dengan Produk) -->
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="stock.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- PERBAIKAN: Include Sidebar Admin (Sama dengan Produk) -->
        <!-- Ini membuat sidebar otomatis punya urutan & style yang sama persis -->
         <?php include 'sidebar_apoteker.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu"></i>
                    </button>
                    <h1 class="page-title">Manajemen Stok</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info">
                        <div class="header-avatar <?php echo $_SESSION['user_role'] === 'ADMIN' ? 'admin-header-avatar' : 'apoteker-header-avatar'; ?>">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div style="flex: 1; padding: 0;">
                <!-- Hero Banner (Menggunakan Class Sama dengan Produk) -->
                <!-- Warna background di-set jadi ORANGE di sini agar beda, tapi struktur sama -->
                <div class="hero-banner" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <div class="hero-content">
                        <h1 class="hero-title">📦 Manajemen Stok</h1>
                        <p class="hero-subtitle">Lihat semua perubahan stok obat yang tercatat</p>
                        
                        <div class="hero-stats">
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalAdjustments, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Adjustment</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($increases, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Penambahan</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($decreases, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Pengurangan</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($avgAmount, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Rata-rata</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Premium Search Bar (Menggunakan Class Sama dengan Produk) -->
                <div class="premium-search-bar">
                    <form method="GET" class="login-form">
                        <div class="search-row">
                            <input type="text" name="search" class="premium-search-input" placeholder="🔍 Cari nama obat, kode, atau alasan..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="premium-btn premium-btn-primary">
                                <i data-lucide="search"></i>
                                <span>Cari</span>
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="stock.php" class="premium-btn premium-btn-secondary">
                                    <i data-lucide="x"></i>
                                    <span>Reset</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Type Filters (Sesuaikan dengan Logic Stok) -->
                        <div class="type-filters">
                            <a href="stock.php" class="type-filter <?php echo empty($type) ? 'active' : ''; ?>">
                                Semua
                            </a>
                            <a href="?type=increase" class="type-filter <?php echo $type === 'increase' ? 'active' : ''; ?>">
                                Penambahan
                            </a>
                            <a href="?type=decrease" class="type-filter <?php echo $type === 'decrease' ? 'active' : ''; ?>">
                                Pengurangan
                            </a>
                            <a href="?type=correction" class="type-filter <?php echo $type === 'correction' ? 'active' : ''; ?>">
                                Koreksi
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Stock Grid (Menggunakan Class Sama dengan Produk: Masonry Grid) -->
                <?php if (!empty($adjustments)): ?>
                    <div class="masonry-grid">
                        <?php foreach ($adjustments as $adj): ?>
                            <div class="premium-card">
                                <div class="premium-card-header">
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <span class="type-badge <?php echo $adj['jenis_pengubahan']; ?>">
                                            <?php
                                            $typeLabels = [
                                                'IN' => 'Penambahan',
                                                'OUT' => 'Pengurangan',
                                                'ADJUSTMENT' => 'Koreksi'
                                            ];
                                            echo $typeLabels[$adj['jenis_pengubahan']] ?? ucfirst($adj['jenis_pengubahan']);
                                            ?>
                                        </span>
                                        <span class="product-code">
                                            <?php echo htmlspecialchars($adj['kode_obat']); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="premium-card-body">
                                    <h3 class="premium-product-name">
                                        <?php echo htmlspecialchars($adj['nama_obat']); ?>
                                    </h3>

                                    <?php if (!empty($adj['keterangan'])): ?>
                                        <p class="premium-product-description">
                                            <?php echo htmlspecialchars($adj['keterangan']); ?>
                                        </p>
                                    <?php endif; ?>

                                    <!-- Premium Details (Untuk Stok Awal & Akhir) -->
                                    <div class="premium-details">
                                        <div class="premium-detail">
                                            <i data-lucide="package" class="premium-detail-icon"></i>
                                            <span>Stok Awal: <strong><?php echo $adj['stok_sebelum']; ?></strong> <?php echo $adj['satuan']; ?></span>
                                        </div>
                                        <div class="premium-detail">
                                            <i data-lucide="calendar" class="premium-detail-icon"></i>
                                            <span>Stok Akhir: <strong><?php echo $adj['stok_sesudah']; ?></strong> <?php echo $adj['satuan']; ?></span>
                                        </div>
                                    </div>

                                    <!-- Premium Price (Dipakai untuk Jumlah Pengubahan) -->
                                    <div class="premium-price">
                                        <span class="premium-price-currency">±</span>
                                        <span class="premium-price-value">
                                            <?php echo number_format(abs($adj['jumlah_pengubahan']), 0, ',', '.'); ?>
                                        </span>
                                    </div>

                                    <!-- User & Date Info -->
                                    <div class="premium-details" style="margin-top: 1rem;"> <!-- Reuse premium details class -->
                                        <div class="premium-detail">
                                            <i data-lucide="user" class="premium-detail-icon"></i>
                                            <span><strong>Oleh:</strong> <?php echo htmlspecialchars($adj['user_name']); ?></span>
                                        </div>
                                        <div class="premium-detail">
                                            <i data-lucide="calendar" class="premium-detail-icon"></i>
                                            <span><?php echo date('d/m/Y H:i', strtotime($adj['created_at'])); ?></span>
                                        </div>
                                    </div>

                                    <!-- Premium Actions -->
                                    <div class="premium-actions">
                                        <a href="#" class="premium-action-btn premium-action-btn-primary">
                                            <i data-lucide="eye" class="premium-action-btn-icon"></i>
                                            <span>Lihat Detail</span>
                                        </a>
                                        <a href="#" class="premium-action-btn premium-action-btn-secondary">
                                            <i data-lucide="edit-2" class="premium-action-btn-icon"></i>
                                            <span>Edit</span>
                                        </a>
                                        <form method="POST" style="display: contents;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $adj['id']; ?>">
                                            <button type="submit" class="premium-action-btn premium-action-btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus adjustment stok ini?');">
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
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                <line x1="12" y1="22.08" x2="12.01" y2="17"></line>
                            </svg>
                        </div>
                        <h2 class="empty-state-title">Tidak Ada Adjustment Stok</h2>
                        <p class="empty-state-description">
                            Belum ada adjustment stok yang tercatat.<br>
                            Silakan tambah adjustment stok baru atau tunggu transaksi.
                        </p>
                        <a href="?action=add" class="premium-btn premium-btn-primary" style="margin-top: 1rem; display: inline-block;">
                            <i data-lucide="plus-circle"></i>
                            <span>Tambah Adjustment Stok</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Floating Add Button -->
            <a href="?action=add" class="floating-add-btn" title="Tambah Adjustment Stok">
                <i data-lucide="plus"></i>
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

        // Animate stock progress bars on scroll (Opsional, jika dashboard.css punya logic ini)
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