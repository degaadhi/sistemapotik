<?php
session_start();

// Cek apakah user sudah login DAN role admin (Case Insensitive Check)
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
 $role = $_GET['role'] ?? '';

// Build query
 $where = ["aktif = 1"]; // PERBAIKAN 1: aktif (bukan is_active)
 $params = [];

if (!empty($search)) {
    $where[] = "(nama LIKE :search OR email LIKE :search)"; // PERBAIKAN 2: nama (bukan name)
    $params[':search'] = "%$search%";
}

if (!empty($role)) {
    $where[] = "role = :role";
    $params[':role'] = strtoupper($role); // PERBAIKAN 3: Uppercase untuk match DB
}

 $whereClause = implode(' AND ', $where);

// Fetch users
 $sql = "SELECT * FROM users WHERE $whereClause ORDER BY created_at DESC";
 $stmt = $conn->prepare($sql);
 $stmt->execute($params);
 $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
 $totalUsers = count($users);
// PERBAIKAN 4 & 5: Role Uppercase sesuai DB
 $totalAdmin = count(array_filter($users, fn($u) => $u['role'] === 'ADMIN'));
 $totalApoteker = count(array_filter($users, fn($u) => $u['role'] === 'APOTEKER'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Pengguna</title>
    <link rel="stylesheet" href="dashboard.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* PREMIUM USERS PAGE STYLES */

        /* Base */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f8fafc;
        }

        /* Hero Banner */
        .hero-banner {
            background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
            border-radius: 1.5rem;
            padding: 2rem 2rem 1.5rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px -10px rgba(139, 92, 246, 0.3);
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

        /* Premium Search Bar */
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
            border: 2px solid #e5e7eb;
            border-radius: 0.875rem;
            font-size: 0.9375rem;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #f8fafc;
        }

        .premium-search-input:focus {
            outline: none;
            border-color: #8b5cf6;
            background: white;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1), 0 4px 12px rgba(139, 92, 246, 0.1);
            transform: translateY(-1px);
        }

        .premium-search-input::placeholder {
            color: #9ca3af;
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
            background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(139, 92, 246, 0.3);
        }

        .premium-btn-primary:hover {
            background: linear-gradient(135deg, #7c3aed 0%, #8b5cf6 100%);
            box-shadow: 0 8px 24px rgba(139, 92, 246, 0.4);
            transform: translateY(-2px);
        }

        .premium-btn-secondary {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            color: #475569;
            border: 2px solid #cbd5e1;
        }

        .premium-btn-secondary:hover {
            background: white;
            border-color: #8b5cf6;
        }

        /* Role Filters */
        .role-filters {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .role-filter {
            padding: 0.625rem 1.25rem;
            background: #f8fafc;
            color: #475569;
            border: 2px solid #e2e8f0;
            border-radius: 2rem;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            letter-spacing: 0.025em;
        }

        .role-filter:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }

        .role-filter.active {
            background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
            color: white;
            border-color: #8b5cf6;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
        }

        /* Masonry Grid */
        .masonry-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(22rem, 1fr));
            gap: 1.75rem;
            margin-top: 2rem;
        }

        /* Premium User Card */
        .premium-card {
            background: white;
            border-radius: 1.25rem;
            overflow: hidden;
            position: relative;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.07);
            border: 1px solid #f1f5f9;
        }

        .premium-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px -10px rgba(139, 92, 246, 0.2);
            z-index: 10;
        }

        /* Card Header */
        .premium-card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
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
            background: linear-gradient(90deg, transparent 0%, rgba(139, 92, 246, 0.1) 50%, transparent 100%);
        }

        .user-avatar-card {
            width: 3.5rem;
            height: 3.5rem;
            background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.25);
            text-transform: uppercase;
        }

        .user-avatar-card.admin {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.25);
        }

        .user-avatar-card.apoteker {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
        }

        /* Card Body */
        .premium-card-body {
            padding: 1.5rem;
        }

        .premium-user-name {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 0.5rem;
            line-height: 1.3;
            letter-spacing: -0.01em;
        }

        .user-role-badge {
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

        .user-role-badge.admin {
            background: linear-gradient(135deg, #fef2f2 0%, #fecaca 100%);
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .user-role-badge.apoteker {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .premium-user-details {
            color: #64748b;
            font-size: 0.875rem;
            line-height: 1.6;
            margin-bottom: 1.25rem;
        }

        /* Premium User Info Grid */
        .premium-user-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.25rem;
            padding: 1rem;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 0.875rem;
            border: 1px solid #e2e8f0;
        }

        .premium-user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8125rem;
            color: #475569;
            padding: 0.5rem;
            background: white;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
        }

        .premium-user-info:hover {
            background: #f8fafc;
            transform: translateX(2px);
        }

        .premium-user-info-icon {
            width: 1.125rem;
            height: 1.125rem;
            color: #8b5cf6;
        }

        /* Premium Actions */
        .premium-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }

        .premium-action-btn {
            padding: 0.875rem 1.25rem;
            border: none;
            border-radius: 0.75rem;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            letter-spacing: 0.025em;
        }

        .premium-action-btn-primary {
            background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(139, 92, 246, 0.25);
        }

        .premium-action-btn-primary:hover {
            background: linear-gradient(135deg, #7c3aed 0%, #8b5cf6 100%);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.35);
            transform: translateY(-2px);
        }

        .premium-action-btn-secondary {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            color: #475569;
            border: 2px solid #cbd5e1;
        }

        .premium-action-btn-secondary:hover {
            background: white;
            border-color: #8b5cf6;
        }

        .premium-action-btn-danger {
            background: linear-gradient(135deg, #fef2f2 0%, #fecaca 100%);
            color: #dc2626;
            border: 2px solid #fecaca;
        }

        .premium-action-btn-danger:hover {
            background: #fee2e2;
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.25);
        }

        .premium-action-btn-icon {
            width: 1.125rem;
            height: 1.125rem;
        }

        /* Empty State */
        .empty-state-premium {
            background: white;
            border-radius: 1.5rem;
            padding: 4rem 3rem;
            text-align: center;
            border: 2px dashed #e5e7eb;
        }

        .empty-state-icon {
            width: 6rem;
            height: 6rem;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            border: 2px solid #e5e7eb;
        }

        .empty-state-icon svg {
            width: 3rem;
            height: 3rem;
            color: #9ca3af;
        }

        .empty-state-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 1rem;
        }

        .empty-state-description {
            color: #64748b;
            font-size: 1rem;
            line-height: 1.6;
        }

        /* Floating Add Button */
        .floating-add-btn {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 4rem;
            height: 4rem;
            border-radius: 50%;
            background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
            color: white;
            border: none;
            cursor: pointer;
            box-shadow: 0 8px 24px rgba(139, 92, 246, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            text-decoration: none;
        }

        .floating-add-btn:hover {
            transform: scale(1.1) translateY(-4px);
            box-shadow: 0 12px 32px rgba(139, 92, 246, 0.5);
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

            .premium-user-info-grid {
                grid-template-columns: 1fr;
            }

            .premium-actions {
                grid-template-columns: 1fr;
            }
        }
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
                        <i data-lucide="menu" style="color: #8b5cf6;"></i>
                    </button>
                    <h1 class="page-title" style="color: #1e293b;">Pengguna</h1>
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
                        <h1 class="hero-title">👥 Manajemen Pengguna</h1>
                        <p class="hero-subtitle">Kelola semua akun admin dan apoteker</p>

                        <div class="hero-stats">
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalUsers, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Pengguna</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalAdmin, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Admin</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalApoteker, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Apoteker</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">100%</div>
                                <div class="hero-stat-label">Aktif</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Premium Search Bar -->
                <div class="premium-search-bar">
                    <form method="GET" class="login-form">
                        <div class="search-row">
                            <input type="text" name="search" class="premium-search-input" placeholder="🔍 Cari nama atau email pengguna..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="premium-btn premium-btn-primary">
                                <i data-lucide="search" style="width: 1.25rem; height: 1.25rem;"></i>
                                <span>Cari</span>
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="users.php" class="premium-btn premium-btn-secondary">
                                    <i data-lucide="x" style="width: 1.25rem; height: 1.25rem;"></i>
                                    <span>Reset</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Role Filters -->
                        <div class="role-filters">
                            <a href="users.php" class="role-filter <?php echo empty($role) ? 'active' : ''; ?>">
                                Semua
                            </a>
                            <!-- PERBAIKAN 6: Link Uppercase agar match DB -->
                            <a href="?role=ADMIN" class="role-filter <?php echo $role === 'ADMIN' ? 'active' : ''; ?>">
                                Admin
                            </a>
                            <a href="?role=APOTEKER" class="role-filter <?php echo $role === 'APOTEKER' ? 'active' : ''; ?>">
                                Apoteker
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Users Grid -->
                <?php if (!empty($users)): ?>
                    <div class="masonry-grid">
                        <?php foreach ($users as $user): ?>
                            <div class="premium-card">
                                <div class="premium-card-header">
                                    <div style="display: flex; align-items: center; gap: 1rem;">
                                        <div class="user-avatar-card <?php echo $user['role']; ?>">
                                            <!-- PERBAIKAN 7: nama (bukan name) -->
                                            <?php echo strtoupper(substr($user['nama'], 0, 2)); ?>
                                        </div>
                                        <span class="user-role-badge <?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="premium-card-body">
                                    <!-- PERBAIKAN 8: nama (bukan name) -->
                                    <h3 class="premium-user-name">
                                        <?php echo htmlspecialchars($user['nama']); ?>
                                    </h3>

                                    <p class="premium-user-details">
                                        <!-- PERBAIKAN 9: nama (bukan name) -->
                                        <strong>Nama:</strong> <?php echo htmlspecialchars($user['nama']); ?><br>
                                        <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?><br>
                                        <strong>Terdaftar:</strong> <?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?>
                                    </p>

                                    <!-- Premium User Info Grid -->
                                    <div class="premium-user-info-grid">
                                        <div class="premium-user-info">
                                            <i data-lucide="shield" class="premium-user-info-icon"></i>
                                            <span><strong>Role:</strong> <?php echo ucfirst($user['role']); ?></span>
                                        </div>
                                        <div class="premium-user-info">
                                            <i data-lucide="activity" class="premium-user-info-icon"></i>
                                            <span><strong>Status:</strong> Aktif</span>
                                        </div>
                                    </div>

                                    <!-- Premium Actions -->
                                    <div class="premium-actions">
                                        <a href="?action=edit&id=<?php echo $user['id']; ?>" class="premium-action-btn premium-action-btn-primary">
                                            <i data-lucide="edit-2" class="premium-action-btn-icon"></i>
                                            <span>Edit</span>
                                        </a>
                                        <form method="POST" style="display: contents;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="premium-action-btn premium-action-btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">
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
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0-7.75"></path>
                            </svg>
                        </div>
                        <h2 class="empty-state-title">Tidak Ada Pengguna</h2>
                        <p class="empty-state-description">
                            Belum ada pengguna yang terdaftar.<br>
                            Silakan tambah pengguna baru.
                        </p>
                        <a href="?action=add" class="premium-btn premium-btn-primary" style="margin-top: 1rem; display: inline-block;">
                            <i data-lucide="user-plus" style="width: 1.25rem; height: 1.25rem;"></i>
                            <span>Tambah Pengguna Pertama</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Floating Add Button -->
            <a href="?action=add" class="floating-add-btn" title="Tambah Pengguna Baru">
                <i data-lucide="user-plus" style="width: 2rem; height: 2rem;"></i>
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