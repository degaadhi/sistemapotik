<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-icon"><i data-lucide="pill"></i></div>
        <div>
            <h2 class="app-name">Sistem Apotik</h2>
            <p class="version">v1.0.0 - Admin</p>
        </div>
    </div>

    <div class="user-info">
        <div class="avatar admin-avatar" id="sidebarAvatar">AD</div>
        <div class="user-details">
            <p class="user-name" id="sidebarUserName">Admin Name</p>
            <p class="user-email" id="sidebarUserEmail">admin@apotik.com</p>
        </div>
        <span class="role-badge admin-badge">Admin</span>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard_admin.php" class="nav-item" data-page="dashboard_admin.php">
            <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
        </a>
        <a href="products.php" class="nav-item" data-page="products.php">
            <i data-lucide="pill"></i><span>Produk Obat</span>
        </a>
        <a href="users.php" class="nav-item" data-page="users.php">
            <i data-lucide="users"></i><span>Pengguna</span>
        </a>
        <a href="stock.php" class="nav-item" data-page="stock.php">
            <i data-lucide="package"></i><span>Stok</span>
        </a>
        <a href="sales.php" class="nav-item" data-page="sales.php">
            <i data-lucide="shopping-cart"></i><span>Penjualan</span>
        </a>
        <a href="reports.php" class="nav-item" data-page="reports.php">
            <i data-lucide="bar-chart-3"></i><span>Laporan</span>
        </a>
        <!-- <a href="prescriptions_admin.php" class="nav-item" data-page="prescriptions_admin.php">
            <i data-lucide="file-text"></i><span>Resep</span>
        </a> -->
        <a href="settings.php" class="nav-item" data-page="settings.php">
            <i data-lucide="settings"></i><span>Pengaturan</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <form method="POST" action="logout.php" style="display: contents;">
            <button type="submit" class="logout-btn" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                <i data-lucide="log-out"></i>
                Keluar
            </button>
        </form>
    </div>

    <!-- Sidebar Toggle Button -->
    <button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
        <i data-lucide="menu" style="width: 1.25rem; height: 1.25rem;"></i>
    </button>
</aside>

<script>
    // Set data user dari PHP ke sidebar
    const userName = "<?php echo isset($_SESSION['user_name']) ? addslashes($_SESSION['user_name']) : 'Admin'; ?>";
    const userEmail = "<?php echo isset($_SESSION['user_email']) ? addslashes($_SESSION['user_email']) : ''; ?>";

    // Update user info di sidebar
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarAvatar = document.getElementById('sidebarAvatar');
        const sidebarUserName = document.getElementById('sidebarUserName');
        const sidebarUserEmail = document.getElementById('sidebarUserEmail');

        if (sidebarAvatar) {
            sidebarAvatar.textContent = userName.substring(0, 2).toUpperCase();
        }

        if (sidebarUserName) {
            sidebarUserName.textContent = userName;
        }

        if (sidebarUserEmail) {
            sidebarUserEmail.textContent = userEmail;
        }

        // Active state untuk halaman saat ini
        const currentPage = window.location.pathname.split('/').pop();
        const navItems = document.querySelectorAll('.nav-item');

        navItems.forEach(item => {
            const itemPage = item.getAttribute('data-page');
            if (itemPage === currentPage) {
                item.classList.add('active');
            }
        });
    });

    // Efek perpindahan sidebar
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('collapsed');
        sidebar.classList.toggle('expanded');
    }

    // Auto-hide sidebar toggle saat sidebar terbuka
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');

        if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
            sidebar.classList.add('collapsed');
            sidebar.classList.remove('expanded');
        }
    });
</script>
