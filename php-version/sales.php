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
 $status = $_GET['status'] ?? '';
 $payment_method = $_GET['payment_method'] ?? '';
 $role = $_SESSION['user_role'] ?? '';

// Build query
 $where = ["1=1"];
 $params = [];

// PERBAIKAN LOGIC ROLE:
// SEBELUMNYA: Admin hanya melihat penjualannya sendiri.
// SEKARANG: Admin melihat SEMUA penjualan (1=1).
// Apoteker tetap difilter nanti jika perlu.

// Filter Pencarian (Search)
if (!empty($search)) {
    // Kita pakai kolom Database Asli (Indonesia) di WHERE clause
    $where[] = "(s.no_transaksi LIKE :search OR s.nama_pembeli LIKE :search OR s.no_hp LIKE :search)";
    $params[':search'] = "%$search%";
}

// Filter Status
if (!empty($status)) {
    $where[] = "s.status = :status";
    $params[':status'] = $status;
}

// Filter Pembayaran (Payment Method)
if (!empty($payment_method)) {
    // Mapping value URL (cash) ke Database (TUNAI)
    $mappedPayment = $payment_method;
    if ($payment_method === 'cash') $mappedPayment = 'TUNAI';
    if ($payment_method === 'debit') $mappedPayment = 'DEBIT';
    if ($payment_method === 'transfer') $mappedPayment = 'TRANSFER';
    if ($payment_method === 'ewallet') $mappedPayment = 'E-WALLET';

    $where[] = "s.metode_pembayaran = :payment_method";
    $params[':payment_method'] = $mappedPayment;
}

 $whereClause = implode(' AND ', $where);

// Fetch sales (PERBAIKAN UTAMA: SQL ALIASING)
// Kita mengganti nama kolom DB (Indo) menjadi nama HTML (Inggris)
 $sql = "SELECT 
            s.*,
            s.no_transaksi AS invoice_number,      -- DB: no_transaksi -> HTML: invoice_number
            s.nama_pembeli AS customer_name,
            s.no_hp AS customer_phone,
            s.alamat AS customer_address,
            s.total_harga AS final_total,
            s.metode_pembayaran AS payment_method,
            s.status,
            s.created_at,
            u.nama AS user_name
         FROM sales s
         LEFT JOIN users u ON s.user_id = u.id
         WHERE $whereClause
         ORDER BY s.created_at DESC";
 $stmt = $conn->prepare($sql);
 $stmt->execute($params);
 $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
// Karena kita pakai AS di SQL, Array PHP akan memiliki key: 'final_total', 'invoice_number', dst.
 $totalSales = count($sales);
 $totalRevenue = $totalSales > 0 ? array_sum(array_column($sales, 'final_total')) : 0;
 $avgTransaction = $totalSales > 0 ? $totalRevenue / $totalSales : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Penjualan</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="sales.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- PERBAIKAN SIDEBAR: PAKSA MEMAKAI SIDEBAR ADMIN -->
        <!-- Saya hapus logika If/Else agar Admin tampil selamanya -->
        <?php include 'sidebar_admin.php'; ?>

        <!-- Main Content -->
        <main class="main-content" style="background: #f8fafc;">
            <!-- Top Header -->
            <header class="top-header" style="background: white; border-bottom: 1px solid #d1fae5;">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu" style="color: #10b981;"></i>
                    </button>
                    <h1 class="page-title" style="color: #1e293b;">Penjualan</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info" style="background: #f0fdf4;">
                        <!-- Paksa Avatar Admin -->
                        <div class="header-avatar admin-header-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div style="flex: 1; padding: 0;">
                <!-- Hero Banner - Green -->
                <div class="hero-banner">
                    <div class="hero-content">
                        <h1 class="hero-title">🛒 Riwayat Penjualan</h1>
                        <p class="hero-subtitle">Lihat semua transaksi penjualan yang tercatat</p>

                        <div class="hero-stats">
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalSales, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Transaksi</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">Rp <?php echo number_format($totalRevenue, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Pendapatan</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">Rp <?php echo number_format($avgTransaction, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Rata-rata Transaksi</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">100%</div>
                                <div class="hero-stat-label">Tercatat</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Premium Search Bar -->
                <div class="premium-search-bar">
                    <form method="GET" class="login-form">
                        <div class="search-row">
                            <input type="text" name="search" class="premium-search-input" placeholder="🔍 Cari invoice, pelanggan, atau no. HP..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="premium-btn premium-btn-primary">
                                <i data-lucide="search" style="width: 1.25rem; height: 1.25rem;"></i>
                                <span>Cari</span>
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="sales.php" class="premium-btn premium-btn-secondary">
                                    <i data-lucide="x" style="width: 1.25rem; height: 1.25rem;"></i>
                                    <span>Reset</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Filters -->
                        <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                            <!-- Status Filters -->
                            <div class="status-filters">
                                <a href="sales.php" class="status-filter <?php echo empty($status) ? 'active' : ''; ?>">
                                    Semua
                                </a>
                                <a href="?status=pending" class="status-filter <?php echo $status === 'pending' ? 'active' : ''; ?>">
                                    Pending
                                </a>
                                <a href="?status=processing" class="status-filter <?php echo $status === 'processing' ? 'active' : ''; ?>">
                                    Processing
                                </a>
                                <a href="?status=completed" class="status-filter <?php echo $status === 'completed' ? 'active' : ''; ?>">
                                    Selesai
                                </a>
                                <a href="?status=cancelled" class="status-filter <?php echo $status === 'cancelled' ? 'active' : ''; ?>">
                                    Batal
                                </a>
                            </div>

                            <!-- Payment Method Filters -->
                            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
                                <a href="?payment_method=cash" class="status-filter <?php echo $payment_method === 'cash' ? 'active' : ''; ?>">
                                    Tunai
                                </a>
                                <a href="?payment_method=debit" class="status-filter <?php echo $payment_method === 'debit' ? 'active' : ''; ?>">
                                    Debit
                                </a>
                                <a href="?payment_method=transfer" class="status-filter <?php echo $payment_method === 'transfer' ? 'active' : ''; ?>">
                                    Transfer
                                </a>
                                <a href="?payment_method=ewallet" class="status-filter <?php echo $payment_method === 'ewallet' ? 'active' : ''; ?>">
                                    E-Wallet
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Sales Grid -->
                <?php if (!empty($sales)): ?>
                    <div class="sales-grid">
                        <?php foreach ($sales as $sale): ?>
                            <div class="premium-card">
                                <div class="premium-card-header">
                                    <div style="display: flex; align-items: center; gap: 1rem;">
                                        <span class="invoice-badge">
                                            <?php echo htmlspecialchars($sale['invoice_number']); ?>
                                        </span>
                                        <span class="date-badge">
                                            <?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="premium-card-body">
                                    <h3 class="customer-name">
                                        <?php echo htmlspecialchars($sale['customer_name']); ?>
                                    </h3>

                                    <!-- Customer Contact -->
                                    <div class="customer-contact">
                                        <i data-lucide="phone" style="width: 1.125rem; height: 1.125rem;"></i>
                                        <span><?php echo htmlspecialchars($sale['customer_phone'] ?? '-'); ?></span>
                                    </div>
                                    <?php if (!empty($sale['customer_address'])): ?>
                                        <div class="customer-contact">
                                            <i data-lucide="map-pin" style="width: 1.125rem; height: 1.125rem;"></i>
                                            <span><?php echo htmlspecialchars(substr($sale['customer_address'], 0, 50)); ?>...</span>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Premium Amount -->
                                    <div class="premium-amount">
                                        <span class="premium-amount-currency">Rp</span>
                                        <span class="premium-amount-value"><?php echo number_format($sale['final_total'], 0, ',', '.'); ?></span>
                                    </div>

                                    <!-- Payment & Status Badges -->
                                    <div class="payment-status-badges">
                                        <span class="payment-badge <?php echo $sale['payment_method']; ?>">
                                            <?php
                                            $paymentLabels = [
                                                'TUNAI' => 'Tunai',
                                                'DEBIT' => 'Debit',
                                                'TRANSFER' => 'Transfer',
                                                'E-WALLET' => 'E-Wallet'
                                            ];
                                            echo $paymentLabels[$sale['payment_method']] ?? ucfirst($sale['payment_method']);
                                            ?>
                                        </span>
                                        <span class="status-badge <?php echo $sale['status']; ?>">
                                            <?php echo ucfirst($sale['status']); ?>
                                        </span>
                                    </div>

                                    <!-- Premium Actions -->
                                    <div class="premium-actions">
                                        <a href="#" class="premium-action-btn premium-action-btn-primary">
                                            <i data-lucide="eye" class="premium-action-btn-icon"></i>
                                            <span>Lihat Detail</span>
                                        </a>
                                        <?php if ($sale['status'] === 'pending' || $sale['status'] === 'processing'): ?>
                                            <form method="POST" style="display: contents;">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="id" value="<?php echo $sale['id']; ?>">
                                                <button type="submit" class="premium-action-btn premium-action-btn-danger" onclick="return confirm('Apakah Anda yakin ingin membatalkan penjualan ini?');">
                                                    <i data-lucide="x-circle" class="premium-action-btn-icon"></i>
                                                    <span>Batal</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="#" onclick="printSale(<?php echo $sale['id']; ?>)" class="premium-action-btn premium-action-btn-secondary">
                                            <i data-lucide="printer" class="premium-action-btn-icon"></i>
                                            <span>Cetak</span>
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
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                <path d="M1 1h22"></path>
                            </svg>
                        </div>
                        <h2 class="empty-state-title">Tidak Ada Penjualan</h2>
                        <p class="empty-state-description">
                            Belum ada transaksi penjualan yang tercatat.<br>
                            Silakan buat transaksi baru atau tunggu pelanggan.
                        </p>
                        <a href="transactions.php" class="premium-btn premium-btn-primary" style="margin-top: 1rem; display: inline-block;">
                            <i data-lucide="shopping-cart" style="width: 1.25rem; height: 1.25rem;"></i>
                            <span>Buat Transaksi Baru</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Floating Add Button -->
            <a href="transactions.php" class="floating-add-btn" title="Buat Transaksi Baru">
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

        // Print Sale Function
        function printSale(saleId) {
            window.print();
        }

        // Re-render Lucide icons
        setTimeout(() => {
            lucide.createIcons();
        }, 100);
    </script>
</body>
</html>