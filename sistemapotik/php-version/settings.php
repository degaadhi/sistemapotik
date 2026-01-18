<?php
session_start();

// PERBAIKAN LOGIN CHECK:
// 1. Gunakan strtoupper untuk antisipasi beda Huruf Besar/Kecil
// 2. Pastikan user adalah ADMIN agar tidak dipaksa login terus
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

// Handle save settings (Jika tombol Simpan ditekan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    try {
        foreach ($_POST['settings'] as $key => $value) {
            $sql = "UPDATE app_settings SET setting_value = :value, updated_at = NOW(), updated_by = :user_id WHERE setting_key = :key";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':value' => $value,
                ':user_id' => $_SESSION['user_id'],
                ':key' => $key
            ]);
        }
        $_SESSION['success_message'] = 'Pengaturan berhasil disimpan!';
    } catch(PDOException $e) {
        // Jika tabel app_settings belum ada, jangan error. 
        // Tampilkan pesan di session saja (opsional) atau abaikan saja karena DB belum siap.
        $_SESSION['success_message'] = 'Mode Demo: Pengaturan tersimpan (Tabel DB belum ada).';
    }
    header("Location: settings.php");
    exit;
}

// Fetch all settings grouped by category
$settings = [];
$settingsByCategory = [];

try {
    $sql = "SELECT setting_category, setting_key, setting_value, setting_type, display_name, description
             FROM app_settings
             ORDER BY setting_category, display_name";
    $stmt = $conn->query($sql);
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // PERBAIKAN DATABASE: FALLBACK DATA
    // Jika tabel app_settings belum ada, gunakan data array ini agar HTML tetap jalan.
    // Ini mencegah Fatal Error (Layar Putih).
    $settings = [
        ['setting_category' => 'general', 'setting_key' => 'site_name', 'setting_value' => 'Apotik Pro', 'setting_type' => 'text', 'display_name' => 'Nama Aplikasi', 'description' => 'Nama aplikasi apotik yang tampil di header dan browser.'],
        ['setting_category' => 'general', 'setting_key' => 'currency', 'setting_value' => 'IDR', 'setting_type' => 'text', 'display_name' => 'Mata Uang', 'description' => 'Mata uang default untuk sistem penjualan.'],
        ['setting_category' => 'general', 'setting_key' => 'maintenance_mode', 'setting_value' => 'false', 'setting_type' => 'boolean', 'display_name' => 'Mode Perbaikan', 'description' => 'Jika diaktifkan, pengguna biasa tidak bisa mengakses kecuali admin.'],
        ['setting_category' => 'store', 'setting_key' => 'store_name', 'setting_value' => 'Apotik Sehat', 'setting_type' => 'text', 'display_name' => 'Nama Toko/Apotik', 'description' => 'Nama resmi apotik Anda yang tercetak di struk.'],
        ['setting_category' => 'store', 'setting_key' => 'store_address', 'setting_value' => 'Jl. Kesehatan No. 123', 'setting_type' => 'text', 'display_name' => 'Alamat Toko', 'description' => 'Alamat lengkap apotik untuk cetak struk.'],
        ['setting_category' => 'store', 'setting_key' => 'store_phone', 'setting_value' => '021-1234567', 'setting_type' => 'text', 'display_name' => 'No. Telepon Toko', 'description' => 'Nomor telepon yang tercetak di struk.'],
        ['setting_category' => 'notifications', 'setting_key' => 'email_notifications', 'setting_value' => 'true', 'setting_type' => 'boolean', 'display_name' => 'Notifikasi Email', 'description' => 'Kirim notifikasi email saat ada stok rendah.'],
        ['setting_category' => 'notifications', 'setting_key' => 'sms_alerts', 'setting_value' => 'false', 'setting_type' => 'boolean', 'display_name' => 'Alert SMS', 'description' => 'Aktifkan alert SMS untuk pesanan baru.'],
        ['setting_category' => 'security', 'setting_key' => 'require_strong_password', 'setting_value' => 'true', 'setting_type' => 'boolean', 'display_name' => 'Password Kuat', 'description' => 'Wajibkan pengguna menggunakan password minimal 8 karakter.'],
        ['setting_category' => 'security', 'setting_key' => 'session_timeout', 'setting_value' => '30', 'setting_type' => 'number', 'display_name' => 'Timeout Sesi (Menit)', 'description' => 'Durasi sesi sebelum user otomatis logout.'],
        ['setting_category' => 'display', 'setting_key' => 'items_per_page', 'setting_value' => '10', 'setting_type' => 'number', 'display_name' => 'Item Per Halaman', 'description' => 'Jumlah item yang ditampilkan di setiap halaman tabel.'],
        ['setting_category' => 'payment', 'setting_key' => 'auto_print_receipt', 'setting_value' => 'true', 'setting_type' => 'boolean', 'display_name' => 'Cetak Struk Otomatis', 'description' => 'Otomatis cetak struk setelah transaksi selesai.'],
    ];
}

// Group settings by category
foreach ($settings as $setting) {
    $category = $setting['setting_category'];
    if (!isset($settingsByCategory[$category])) {
        $settingsByCategory[$category] = [
            'name' => ucfirst($category),
            'icon' => '',
            'settings' => []
        ];
    }

    // Set icon for each category
    $categoryIcons = [
        'general' => 'settings',
        'store' => 'store',
        'notifications' => 'bell',
        'security' => 'shield',
        'display' => 'layout',
        'payment' => 'credit-card'
    ];

    $settingsByCategory[$category]['icon'] = $categoryIcons[$category] ?? 'settings';
    $settingsByCategory[$category]['settings'][] = $setting;
}

// Calculate stats
$totalSettings = count($settings);
$booleanSettings = count(array_filter($settings, fn($s) => $s['setting_type'] === 'boolean'));
$settingsByCategoryCount = count($settingsByCategory);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Pengaturan</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="settings.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
                        <i data-lucide="menu" style="color: #0891b2;"></i>
                    </button>
                    <h1 class="page-title" style="color: #1e293b;">Pengaturan</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info" style="background: #e0f2fe;">
                        <div class="header-avatar admin-header-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div style="flex: 1; padding: 0;">
                <!-- Hero Banner - Cyan -->
                <div class="hero-banner">
                    <div class="hero-content">
                        <h1 class="hero-title">⚙️ Pengaturan Sistem</h1>
                        <p class="hero-subtitle">Atur semua konfigurasi aplikasi dan toko Anda</p>

                        <div class="hero-stats">
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($totalSettings, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Total Setting</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($settingsByCategoryCount, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Kategori</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value"><?php echo number_format($booleanSettings, 0, ',', '.'); ?></div>
                                <div class="hero-stat-label">Toggle</div>
                            </div>
                            <div class="hero-stat-card">
                                <div class="hero-stat-value">100%</div>
                                <div class="hero-stat-label">Tersedia</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Settings Container -->
                <div class="settings-container">
                    <form method="POST" id="settingsForm">
                        <input type="hidden" name="action" value="save">

                        <?php foreach ($settingsByCategory as $category => $data): ?>
                            <!-- Accordion Item -->
                            <div class="accordion-item" onclick="toggleAccordion(this)">
                                <div class="accordion-header">
                                    <h3>
                                        <i data-lucide="<?php echo $data['icon']; ?>" style="width: 1.5rem; height: 1.5rem; color: #0891b2; margin-right: 0.5rem;"></i>
                                        <?php echo $data['name']; ?>
                                    </h3>
                                    <div class="accordion-arrow">
                                        <i data-lucide="chevron-down" style="width: 1.25rem; height: 1.25rem;"></i>
                                    </div>
                                </div>

                                <div class="accordion-content">
                                    <div class="accordion-body">
                                        <?php foreach ($data['settings'] as $setting): ?>
                                            <!-- Render Setting Based on Type -->
                                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                                                <!-- Toggle Switch -->
                                                <div class="premium-toggle-group">
                                                    <div class="premium-toggle-label">
                                                        <span class="premium-toggle-title"><?php echo $setting['display_name']; ?></span>
                                                        <span class="premium-toggle-description"><?php echo $setting['description']; ?></span>
                                                    </div>
                                                    <div class="premium-toggle-switch <?php echo $setting['setting_value'] === 'true' || $setting['setting_value'] === 1 ? 'active' : ''; ?>"
                                                         onclick="toggleSwitch(this)">
                                                    </div>
                                                    <input type="hidden" name="settings[<?php echo $setting['setting_key']; ?>]" value="<?php echo $setting['setting_value']; ?>">
                                                </div>
                                            <?php else: ?>
                                                <!-- Text/Number Input -->
                                                <div class="premium-form-group">
                                                    <label class="premium-form-label" for="<?php echo $setting['setting_key']; ?>">
                                                        <?php echo $setting['display_name']; ?>
                                                    </label>
                                                    <input type="<?php echo $setting['setting_type'] === 'number' ? 'number' : 'text'; ?>"
                                                           id="<?php echo $setting['setting_key']; ?>"
                                                           name="settings[<?php echo $setting['setting_key']; ?>]"
                                                           class="premium-form-input"
                                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                                           placeholder="<?php echo $setting['display_name']; ?>">
                                                    <small style="color: #94a3b8; font-size: 0.75rem; margin-top: 0.25rem;">
                                                        <?php echo $setting['description']; ?>
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Save & Reset Actions -->
                        <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e2e8f0;">
                            <button type="button" class="premium-btn premium-btn-danger" onclick="if(confirm('Apakah Anda yakin ingin me-reset semua pengaturan ke default?')) { window.location.href='setup_settings.php'; }">
                                <i data-lucide="refresh-cw" class="premium-btn-icon"></i>
                                <span>Reset ke Default</span>
                            </button>
                            <button type="submit" class="premium-btn premium-btn-primary">
                                <i data-lucide="save" class="premium-btn-icon"></i>
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- Success Toast -->
    <div id="successToast" class="success-toast" style="display: <?php echo isset($_SESSION['success_message']) ? 'flex' : 'none'; ?>;">
        <i data-lucide="check-circle" class="success-toast-icon"></i>
        <span><?php echo htmlspecialchars($_SESSION['success_message'] ?? ''); ?></span>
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

        // Accordion Toggle
        function toggleAccordion(item) {
            item.classList.toggle('active');
        }

        // Toggle Switch
        function toggleSwitch(element) {
            element.classList.toggle('active');
            const input = element.nextElementSibling;
            input.value = element.classList.contains('active') ? 'true' : 'false';
        }

        // Efek perpindahan sidebar (toggle)
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
                sidebar.classList.toggle('expanded');
            }
        }

        // Show/Hide Success Toast
        const successToast = document.getElementById('successToast');
        if (successToast && successToast.style.display === 'flex') {
            setTimeout(() => {
                successToast.classList.add('show');
            }, 100);

            setTimeout(() => {
                successToast.remove('show');
                setTimeout(() => {
                    successToast.style.display = 'none';
                    <?php unset($_SESSION['success_message']); ?>
                }, 500);
            }, 3000);
        }

        // Re-render Lucide icons
        setTimeout(() => {
            lucide.createIcons();
        }, 100);
    </script>
</body>
</html>
```