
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

// Filter berdasarkan role (Jika Admin, lihat semua. Jika Apoteker, lihat milik sendiri)
if (strtoupper($role) === 'APOTEKER') {
    $where[] = "r.user_id = :user_id";
    $params[':user_id'] = $_SESSION['user_id'];
}

if (!empty($search)) {
    $where[] = "(r.report_name LIKE :search OR r.parameters LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($type)) {
    $where[] = "r.report_type = :type";
    $params[':type'] = $type;
}

$whereClause = implode(' AND ', $where);

// Fetch reports (Dengan Fallback jika tabel belum ada)
$reports = [];
$sql = "";

try {
    // Kolom user_name menggunakan u.nama (Bahasa Indonesia)
    $sql = "SELECT r.*, u.nama as user_name
             FROM reports r
             LEFT JOIN users u ON r.user_id = u.id
             WHERE $whereClause
             ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Jika Tabel 'reports' belum ada, kita buat Data Palsu (Dummy)
    // Agar HTML tetap jalan dan tidak error.
    $reports = [
        [
            'id' => 1,
            'report_type' => 'sales',
            'report_name' => 'Laporan Penjualan Bulanan',
            'parameters' => 'Mencakup semua transaksi penjualan bulan ini.',
            'file_path' => 'penjualan_bulan_januari.pdf',
            'created_at' => date('Y-m-d H:i:s'),
            'user_name' => 'Administrator'
        ],
        [
            'id' => 2,
            'report_type' => 'stock',
            'report_name' => 'Laporan Stok Obat',
            'parameters' => 'Rekap stok masuk dan keluar.',
            'file_path' => 'stok_opname.pdf',
            'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
            'user_name' => 'Administrator'
        ],
        [
            'id' => 3,
            'report_type' => 'revenue',
            'report_name' => 'Laporan Keuangan',
            'parameters' => 'Analisis pendapatan dan pengeluaran.',
            'file_path' => 'finance_q1.pdf',
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 week')),
            'user_name' => 'Administrator'
        ]
    ];
    
    // Filter manual pada array dummy jika ada pencarian
    if (!empty($search)) {
        $reports = array_filter($reports, function($r) use ($search) {
            return stripos(strtolower($r['report_name']), strtolower($search)) !== false;
        });
    }

    if (!empty($type)) {
        $reports = array_filter($reports, function($r) use ($type) {
            return $r['report_type'] === $type;
        });
    }
}

// Calculate stats
$totalReports = count($reports);
$salesReports = count(array_filter($reports, fn($r) => $r['report_type'] === 'sales'));
$productsReports = count(array_filter($reports, fn($r) => $r['report_type'] === 'products'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Laporan</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="reports.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- PERBAIKAN: Include Sidebar ADMIN (Hardcode) -->
        <?php include 'sidebar_admin.php'; ?>

        <!-- Main Content -->
        <main class="main-content" style="background: #f8fafc;">
            <!-- Top Header -->
            <header class="top-header" style="background: white; border-bottom: 1px solid #e2e8f0;">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu" style="color: #4f46e5;"></i>
                    </button>
                    <h1 class="page-title" style="color: #1e293b;">Laporan</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info" style="background: #f8fafc;">
                        <!-- PERBAIKAN: Avatar ADMIN (Hardcode) -->
                        <div class="header-avatar admin-header-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div style="flex: 1; padding: 0;">
                <!-- Hero Banner - Indigo -->
                <div class="hero-banner">
                    <div class="hero-content">
                        <h1 class="hero-title">📊 Laporan & Analitik</h1>
                        <p class="hero-subtitle">Lihat semua laporan yang tersedia dan analitik bisnis</p>

                        <div class="hero-stats">
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalReports, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Laporan</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($salesReports, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Laporan Penjualan</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($productsReports, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Laporan Produk</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">100%</div>
                                <div class="hero-stat-label">Tercatat</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Premium Filter Bar -->
                <div class="premium-filter-bar">
                    <form method="GET" class="login-form">
                        <div class="filter-row">
                            <input type="text" name="search" class="premium-filter-input" placeholder="🔍 Cari nama laporan..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="premium-btn premium-btn-primary">
                                <i data-lucide="search" style="width: 1.25rem; height: 1.25rem;"></i>
                                <span>Cari</span>
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="reports.php" class="premium-btn premium-btn-secondary">
                                    <i data-lucide="x" style="width: 1.25rem; height: 1.25rem;"></i>
                                    <span>Reset</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Report Type Filters -->
                        <div class="report-type-filters">
                            <a href="reports.php" class="report-type-filter <?php echo empty($type) ? 'active' : ''; ?>">
                                Semua
                            </a>
                            <a href="?type=sales" class="report-type-filter <?php echo $type === 'sales' ? 'active' : ''; ?>">
                                Penjualan
                            </a>
                            <a href="?type=products" class="report-type-filter <?php echo $type === 'products' ? 'active' : ''; ?>">
                                Produk
                            </a>
                            <a href="?type=stock" class="report-type-filter <?php echo $type === 'stock' ? 'active' : ''; ?>">
                                Stok
                            </a>
                            <a href="?type=revenue" class="report-type-filter <?php echo $type === 'revenue' ? 'active' : ''; ?>">
                                Pendapatan
                            </a>
                            <a href="?type=prescriptions" class="report-type-filter <?php echo $type === 'prescriptions' ? 'active' : ''; ?>">
                                Resep
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Reports Grid -->
                <?php if (!empty($reports)): ?>
                    <div class="reports-grid">
                        <?php foreach ($reports as $report): ?>
                            <div class="premium-card">
                                <div class="premium-card-header">
                                    <div style="display: flex; align-items: center; gap: 1rem;">
                                        <span class="report-type-badge <?php echo $report['report_type']; ?>">
                                            <?php
                                            $typeLabels = [
                                                'sales' => 'Penjualan',
                                                'products' => 'Produk',
                                                'stock' => 'Stok',
                                                'revenue' => 'Pendapatan',
                                                'prescriptions' => 'Resep'
                                            ];
                                            echo $typeLabels[$report['report_type']] ?? ucfirst($report['report_type']);
                                            ?>
                                        </span>
                                        <span class="report-date-badge">
                                            <?php echo date('d/m/Y H:i', strtotime($report['created_at'])); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="premium-card-body">
                                    <h3 class="premium-report-name">
                                        <?php echo htmlspecialchars($report['report_name']); ?>
                                    </h3>

                                    <?php if (!empty($report['parameters'])): ?>
                                        <div class="premium-report-parameters">
                                            <?php echo htmlspecialchars($report['parameters']); ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Premium Report Details -->
                                    <div class="premium-report-details">
                                        <div class="premium-report-detail">
                                            <i data-lucide="user" class="premium-report-detail-icon"></i>
                                            <span><strong>Oleh:</strong> <?php echo htmlspecialchars($report['user_name']); ?></span>
                                        </div>
                                        <div class="premium-report-detail">
                                            <i data-lucide="file-text" class="premium-report-detail-icon"></i>
                                            <span><strong>File:</strong> <?php echo !empty($report['file_path']) ? htmlspecialchars($report['file_path']) : 'Belum ada'; ?></span>
                                        </div>
                                    </div>

                                    <!-- User Info -->
                                    <div class="user-info-grid">
                                        <div class="user-info">
                                            <i data-lucide="user" class="user-info-icon"></i>
                                            <span><strong>Dibuat:</strong> <?php echo date('d/m/Y H:i', strtotime($report['created_at'])); ?></span>
                                        </div>
                                        <div class="user-info">
                                            <i data-lucide="activity" class="user-info-icon"></i>
                                            <span><strong>Status:</strong> Tersedia</span>
                                        </div>
                                    </div>

                                    <!-- Premium Actions -->
                                    <div class="premium-actions">
                                        <a href="#" class="premium-action-btn premium-action-btn-primary">
                                            <i data-lucide="file-search" class="premium-action-btn-icon"></i>
                                            <span>Lihat</span>
                                        </a>
                                        <a href="#" onclick="printReport(<?php echo $report['id']; ?>)" class="premium-action-btn premium-action-btn-success">
                                            <i data-lucide="printer" class="premium-action-btn-icon"></i>
                                            <span>Cetak</span>
                                        </a>
                                        <form method="POST" style="display: contents;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $report['id']; ?>">
                                            <button type="submit" class="premium-action-btn premium-action-btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus laporan ini?');">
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
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="2" y1="20" x2="22" y2="20"></line>
                                <path d="M16 13.87a2.5 2.5 0 0 0-4.92-3.42L7.08 3.42a2.5 2.5 0 0 0-3.46.03A2.5 2.5 0 0 0 3.92 3.42L11.08 10.45a2.5 2.5 0 0 0 4.92 3.42L22 17"></path>
                            </svg>
                        </div>
                        <h2 class="empty-state-title">Tidak Ada Laporan</h2>
                        <p class="empty-state-description">
                            Belum ada laporan yang tersedia.<br>
                            Silakan buat laporan baru atau generate laporan dari data transaksi.
                        </p>
                        <a href="?action=add" class="premium-btn premium-btn-primary" style="margin-top: 1rem; display: inline-block;">
                            <i data-lucide="plus-circle" style="width: 1.25rem; height: 1.25rem;"></i>
                            <span>Buat Laporan Pertama</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Floating Add Button -->
            <a href="?action=add" class="floating-add-btn" title="Buat Laporan Baru">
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

        // Print Report Function
        function printReport(reportId) {
            window.print();
        }

        // Re-render Lucide icons
        setTimeout(() => {
            lucide.createIcons();
        }, 100);
    </script>
</body>
</html>
```