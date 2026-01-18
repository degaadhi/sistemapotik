<?php
/**
 * HEALTH CHECK SISTEM APOTIK
 * Script ini akan mengecek semua komponen sistem Anda
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cek Kesehatan Sistem</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: #f3f4f6;
            color: #1f2937;
            padding: 2rem;
            line-height: 1.6;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            color: #1e3a8a;
            border-bottom: 3px solid #1e3a8a;
            padding-bottom: 0.5rem;
            margin-bottom: 2rem;
        }
        .section {
            background: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .section h2 {
            color: #374151;
            margin-top: 0;
            font-size: 1.25rem;
        }
        .status-success { color: #059669; font-weight: bold; }
        .status-fail { color: #dc2626; font-weight: bold; }
        .status-warning { color: #d97706; font-weight: bold; }
        ul { list-style: none; padding: 0; margin: 0; }
        li { margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem; }
        .icon-success::before { content: "✅"; }
        .icon-fail::before { content: "❌"; }
        .icon-warning::before { content: "⚠️"; }
        .code {
            background: #f1f5f9;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-family: monospace;
            font-size: 0.875rem;
            color: #4b5563;
        }
        .btn {
            display: inline-block;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.375rem;
            font-weight: bold;
            margin-top: 1rem;
        }
        .btn:hover { background: #2563eb; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏥 Cek Kesehatan Sistem Apotik</h1>

        <?php
        // 1. Cek Koneksi Database
        echo '<div class="section">';
        echo '<h2>1. Koneksi Database</h2>';
        echo '<ul>';
        try {
            $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            echo '<li class="status-success icon-success">Terhubung ke database: <span class="code">' . $dbname . '</span></li>';
        } catch(PDOException $e) {
            echo '<li class="status-fail icon-fail">Gagal terhubung: <span class="code">' . $e->getMessage() . '</span></li>';
            echo '<li class="status-warning icon-warning">Solusi: Pastikan MySQL/MariaDB berjalan. Cek user/password di file.</li>';
            echo '</ul></div>';
            // Stop if DB fails
            echo '</div>';
            exit;
        }
        echo '</ul></div>';

        // 2. Cek Tabel-Tabel Penting
        echo '<div class="section">';
        echo '<h2>2. Tabel Database</h2>';
        echo '<ul>';
        $tables_to_check = [
            'users' => 'User (Admin/Apoteker)',
            'products' => 'Produk Obat',
            'sales' => 'Penjualan',
            'sale_items' => 'Item Penjualan',
            'stock_adjustmentsssssss' => 'Adjustment Stok',
            'app_settings' => 'Pengaturan',
            'reports' => 'Laporan'
        ];

        $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);

        foreach ($tables_to_check as $table => $label) {
            try {
                $stmt = $conn->query("SELECT 1 FROM $table LIMIT 1");
                echo '<li class="status-success icon-success">Tabel <span class="code">' . $table . '</span> ada (' . $label . ')</li>';
            } catch(PDOException $e) {
                echo '<li class="status-fail icon-fail">Tabel <span class="code">' . $table . '</span> TIDAK ADA (' . $label . ')</li>';
                echo '<li class="status-warning icon-warning">Solusi: Jalankan file <span class="code">setup_' . $table . '.php</span> atau <span class="code">update_database.php</span></li>';
            }
        }
        echo '</ul></div>';

        // 3. Cek Admin User
        echo '<div class="section">';
        echo '<h2>3. User Admin</h2>';
        echo '<ul>';
        try {
            $stmt = $conn->query("SELECT id, name, email, role FROM users WHERE role = 'admin' LIMIT 1");
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($admin) {
                echo '<li class="status-success icon-success">User Admin ada: <span class="code">' . htmlspecialchars($admin['name']) . ' (' . $admin['email'] . ')</span></li>';
            } else {
                echo '<li class="status-fail icon-fail">User Admin TIDAK ADA</li>';
                echo '<li class="status-warning icon-warning">Solusi: Jalankan file <span class="code">setup.php</span> untuk membuat user admin default.</li>';
            }
        } catch(PDOException $e) {
            echo '<li class="status-fail icon-fail">Gagal cek user admin</li>';
        }
        echo '</ul></div>';

        // 4. Cek File Front-End
        echo '<div class="section">';
        echo '<h2>4. File Front-End</h2>';
        echo '<ul>';
        $files_to_check = [
            'login.php' => 'Login Page',
            'logout.php' => 'Logout Page',
            'dashboard.php' => 'Dashboard Redirect',
            'dashboard_admin.php' => 'Dashboard Admin',
            'dashboard_apoteker.php' => 'Dashboard Apoteker',
            'sidebar_admin.php' => 'Sidebar Admin',
            'sidebar_apoteker.php' => 'Sidebar Apoteker',
            'dashboard.css' => 'Main CSS',
            'products.php' => 'Produk Page',
            'products.css' => 'Produk CSS',
            'sales.php' => 'Penjualan Page',
            'sales.css' => 'Penjualan CSS',
            'stock.php' => 'Stok Page',
            'stock.css' => 'Stok CSS',
            'settings.php' => 'Pengaturan Page',
            'settings.css' => 'Pengaturan CSS',
            'reports.php' => 'Laporan Page',
            'reports.css' => 'Laporan CSS',
        ];

        foreach ($files_to_check as $file => $label) {
            if (file_exists($file)) {
                echo '<li class="status-success icon-success">File <span class="code">' . $file . '</span> ada (' . $label . ')</li>';
            } else {
                echo '<li class="status-fail icon-fail">File <span class="code">' . $file . '</span> TIDAK ADA (' . $label . ')</li>';
            }
        }
        echo '</ul></div>';

        // 5. Rekomendasi Perbaikan
        echo '<div class="section">';
        echo '<h2>📋 Rekomendasi Perbaikan Cepat</h2>';
        echo '<ul>';
        echo '<li class="icon-warning">Jika ada tabel yang TIDAK ADA: Jalankan file setup yang sesuai (misal: setup_products.php).</li>';
        echo '<li class="icon-warning">Jika file TIDAK ADA: Copy ulang file yang saya berikan ke folder server Anda.</li>';
        echo '<li class="icon-warning">Jika style/Kurang sesuai: Clear cache browser (Ctrl + Shift + R).</li>';
        echo '<li class="icon-warning">Jika sidebar tidak muncul: Cek file sidebar_admin.php atau sidebar_apoteker.php ada atau tidak.</li>';
        echo '</ul></div>';
        ?>

        <a href="login.php" class="btn">Ke Halaman Login</a>
    </div>
</body>
</html>
