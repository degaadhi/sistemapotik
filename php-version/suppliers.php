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

// Handle actions (add, edit, delete)
$action = $_GET['action'] ?? 'list';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add' || $action === 'edit') {
        $name = $_POST['name'] ?? '';
        $company_name = $_POST['company_name'] ?? '';
        $contact_person = $_POST['contact_person'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $email = $_POST['email'] ?? '';
        $address = $_POST['address'] ?? '';

        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO suppliers (name, company_name, contact_person, phone, email, address)
                                      VALUES (:name, :company_name, :contact_person, :phone, :email, :address)");
            $stmt->execute([
                ':name' => $name,
                ':company_name' => $company_name,
                ':contact_person' => $contact_person,
                ':phone' => $phone,
                ':email' => $email,
                ':address' => $address
            ]);
            $message = "Supplier berhasil ditambahkan!";
        } elseif ($action === 'edit') {
            $id = $_POST['id'];
            $stmt = $conn->prepare("UPDATE suppliers SET name=:name, company_name=:company_name, contact_person=:contact_person, phone=:phone, email=:email, address=:address WHERE id=:id");
            $stmt->execute([
                ':name' => $name,
                ':company_name' => $company_name,
                ':contact_person' => $contact_person,
                ':phone' => $phone,
                ':email' => $email,
                ':address' => $address,
                ':id' => $id
            ]);
            $message = "Supplier berhasil diperbarui!";
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $conn->prepare("UPDATE suppliers SET is_active = 0 WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $message = "Supplier berhasil dinonaktifkan!";
    }
}

// Fetch semua supplier
$stmt = $conn->query("SELECT * FROM suppliers ORDER BY created_at DESC");
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Data Supplier</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i data-lucide="pill"></i></div>
                <div>
                    <h2 class="app-name">Sistem Apotik</h2>
                    <p class="version">v1.0.0 - Admin</p>
                </div>
            </div>

            <div class="user-info">
                <div class="avatar admin-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                </div>
                <div class="user-details">
                    <p class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></p>
                    <p class="user-email"><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></p>
                </div>
                <span class="role-badge admin-badge">Admin</span>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard_admin.php" class="nav-item">
                    <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
                </a>
                <a href="products.php" class="nav-item">
                    <i data-lucide="pill"></i><span>Data Obat</span>
                </a>
                <a href="suppliers.php" class="nav-item active">
                    <i data-lucide="truck"></i><span>Data Supplier</span><i data-lucide="chevron-right" class="arrow"></i>
                </a>
                <a href="users.php" class="nav-item">
                    <i data-lucide="users"></i><span>Data Pengguna</span>
                </a>
                <a href="stock.php" class="nav-item">
                    <i data-lucide="package"></i><span>Manajemen Stok</span>
                </a>
                <a href="sales.php" class="nav-item">
                    <i data-lucide="shopping-cart"></i><span>Penjualan</span>
                </a>
                <a href="reports.php" class="nav-item">
                    <i data-lucide="bar-chart-3"></i><span>Laporan</span>
                </a>
                <a href="prescriptions_admin.php" class="nav-item">
                    <i data-lucide="file-text"></i><span>Data Resep</span>
                </a>
                <a href="settings.php" class="nav-item">
                    <i data-lucide="settings"></i><span>Pengaturan</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn"><i data-lucide="log-out"></i>Keluar</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn"><i data-lucide="menu"></i></button>
                    <h1 class="page-title">Data Supplier</h1>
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

            <div class="dashboard-content">
                <?php if ($message): ?>
                    <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 0.75rem 1rem; border-radius: 0.375rem; margin-bottom: 1rem;">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Actions -->
                <div class="card" style="margin-bottom: 1.5rem;">
                    <div class="card-body" style="padding: 1rem;">
                        <a href="?action=add" class="btn btn-primary">
                            <i data-lucide="plus-circle"></i>
                            <span>Tambah Supplier Baru</span>
                        </a>
                        <a href="dashboard_admin.php" class="btn btn-outline" style="margin-left: 0.5rem;">
                            <i data-lucide="arrow-left"></i>
                            <span>Kembali ke Dashboard</span>
                        </a>
                    </div>
                </div>

                <!-- suppliers Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Supplier</h3>
                        <p class="card-description">Kelola semua supplier yang terdaftar</p>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr style="background: #f0f9ff; border-bottom: 2px solid #dbeafe;">
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Nama</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Perusahaan</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Kontak</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Telepon</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Email</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Status</th>
                                        <th style="padding: 1rem; text-align: center; font-weight: 600; color: #1e40af;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($suppliers as $supplier): ?>
                                        <tr style="border-bottom: 1px solid #e5e7eb;">
                                            <td style="padding: 1rem; font-weight: 500; color: #1e293b;">
                                                <?php echo htmlspecialchars($supplier['name']); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($supplier['company_name'] ?? '-'); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($supplier['contact_person'] ?? '-'); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($supplier['phone'] ?? '-'); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($supplier['email'] ?? '-'); ?>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <span class="badge <?php echo $supplier['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                    <?php echo $supplier['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                                </span>
                                            </td>
                                            <td style="padding: 1rem; text-align: center;">
                                                <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                                    <a href="?action=edit&id=<?php echo $supplier['id']; ?>" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                                        <i data-lucide="edit-2" style="width: 0.875rem; height: 0.875rem;"></i>
                                                    </a>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $supplier['id']; ?>">
                                                        <button type="submit" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; color: #dc2626; border-color: #fca5a5;" onclick="return confirm('Yakin ingin menonaktifkan supplier ini?');">
                                                            <i data-lucide="trash-2" style="width: 0.875rem; height: 0.875rem;"></i>
                                                        </button>
                                                    </form>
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
