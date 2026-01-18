<?php
session_start();

// Cek apakah user sudah login DAN role admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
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

// Handle actions
$status = $_GET['status'] ?? '';

// Fetch prescriptions
if (!empty($status)) {
    $stmt = $conn->prepare("SELECT p.*, u.name as created_by_name
                          FROM prescriptions p
                          LEFT JOIN users u ON p.created_by = u.id
                          WHERE p.status = :status
                          ORDER BY p.created_at DESC");
    $stmt->bindParam(':status', $status);
    $stmt->execute();
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->query("SELECT p.*, u.name as created_by_name
                          FROM prescriptions p
                          LEFT JOIN users u ON p.created_by = u.id
                          ORDER BY p.created_at DESC");
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Data Resep</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Include Sidebar Admin -->
        <?php include 'sidebar_admin.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i data-lucide="menu"></i>
                    </button>
                    <h1 class="page-title">Data Resep</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info">
                        <div class="header-avatar admin-header-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Status Filter -->
                <div class="card" style="margin-bottom: 1.5rem;">
                    <div class="card-body" style="padding: 1rem;">
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                            <a href="prescriptions_admin.php" class="btn <?php echo empty($status) ? 'btn-primary' : 'btn-outline'; ?>">
                                Semua
                            </a>
                            <a href="?status=pending" class="btn <?php echo $status === 'pending' ? 'btn-primary' : 'btn-outline'; ?>">
                                Pending
                            </a>
                            <a href="?status=processing" class="btn <?php echo $status === 'processing' ? 'btn-primary' : 'btn-outline'; ?>">
                                Processing
                            </a>
                            <a href="?status=completed" class="btn <?php echo $status === 'completed' ? 'btn-primary' : 'btn-outline'; ?>">
                                Completed
                            </a>
                            <a href="?status=cancelled" class="btn <?php echo $status === 'cancelled' ? 'btn-primary' : 'btn-outline'; ?>">
                                Cancelled
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Prescriptions Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Resep</h3>
                        <p class="card-description">Semua resep yang terdaftar</p>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr style="background: #f0f9ff; border-bottom: 2px solid #dbeafe;">
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">ID</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Pasien</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Dokter</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Diagnosa</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Status</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Oleh</th>
                                        <th style="padding: 1rem; text-align: center; font-weight: 600; color: #1e40af;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $prescription): ?>
                                        <tr style="border-bottom: 1px solid #e5e7eb;">
                                            <td style="padding: 1rem; font-weight: 500; color: #1e293b;">
                                                #<?php echo $prescription['id']; ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($prescription['customer_name']); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($prescription['doctor_name'] ?? '-'); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569; max-width: 20rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?php echo htmlspecialchars($prescription['diagnosis'] ?? '-'); ?>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <span class="badge <?php
                                                    $statusClass = '';
                                                    switch($prescription['status']) {
                                                        case 'pending': $statusClass = 'badge-warning'; break;
                                                        case 'processing': $statusClass = 'badge-info'; break;
                                                        case 'completed': $statusClass = 'badge-success'; break;
                                                        case 'cancelled': $statusClass = 'badge-danger'; break;
                                                    }
                                                    echo $statusClass;
                                                ?>">
                                                    <?php echo ucfirst($prescription['status']); ?>
                                                </span>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($prescription['created_by_name']); ?>
                                            </td>
                                            <td style="padding: 1rem; text-align: center;">
                                                <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                                    <a href="#" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                                        <i data-lucide="eye" style="width: 0.875rem; height: 0.875rem;"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        lucide.createIcons();
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('sidebar-open');
            });
        }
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
