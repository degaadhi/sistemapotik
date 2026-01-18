<?php
/**
 * SETUP DATABASE TERPISAH - PENGATURAN (SETTINGS)
 */

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h2>⚙️ Setup Database Pengaturan (Settings)</h2>";

    // 1. Cek dan buat tabel app_settings
    $sql = "CREATE TABLE IF NOT EXISTS app_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        setting_category ENUM('general', 'store', 'notifications', 'security', 'display', 'payment') NOT NULL DEFAULT 'general',
        setting_type ENUM('text', 'number', 'boolean', 'json', 'file') NOT NULL DEFAULT 'text',
        display_name VARCHAR(255) NOT NULL,
        description TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        updated_by INT,
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
        INDEX (setting_key),
        INDEX (setting_category)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->exec($sql);
    echo "✅ Tabel 'app_settings' berhasil dibuat/cek<br>";

    // 2. Tambah sample data settings
    $stmt = $conn->query("SELECT COUNT(*) FROM app_settings");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        echo "<br>Menambahkan sample data pengaturan...<br>";

        // Sample settings
        $sampleSettings = [
            [
                'app_name',
                'Apotik Sehat',
                'general',
                'text',
                'Nama Aplikasi',
                'Nama aplikasi yang ditampilkan di judul halaman'
            ],
            [
                'store_name',
                'Apotek Kimia Farma',
                'store',
                'text',
                'Nama Toko',
                'Nama toko apotik'
            ],
            [
                'store_address',
                'Jl. Merdeka No. 123',
                'store',
                'text',
                'Alamat Toko',
                'Alamat lengkap toko'
            ],
            [
                'store_phone',
                '021-1234567',
                'store',
                'text',
                'No. Telepon',
                'Nomor telepon toko'
            ],
            [
                'currency',
                'IDR',
                'general',
                'text',
                'Mata Uang',
                'Mata uang yang digunakan untuk transaksi'
            ],
            [
                'tax_rate',
                '11',
                'general',
                'number',
                'Pajak (%)',
                'Persentase pajak transaksi'
            ],
            [
                'receipt_footer',
                'Terima kasih atas kepercayaan Anda',
                'general',
                'text',
                'Footer Struk',
                'Teks yang ditampilkan di bagian bawah struk'
            ],
            [
                'low_stock_notification',
                'true',
                'notifications',
                'boolean',
                'Notifikasi Stok Rendah',
                'Aktifkan notifikasi otomatis saat stok produk di bawah batas minimum'
            ],
            [
                'low_stock_threshold',
                '10',
                'notifications',
                'number',
                'Batas Stok Rendah',
                'Batas stok untuk memicu notifikasi'
            ],
            [
                'expiring_soon_notification',
                'true',
                'notifications',
                'boolean',
                'Notifikasi Produk Kadaluarsa',
                'Aktifkan notifikasi untuk produk yang akan kadaluarsa dalam 30 hari'
            ],
            [
                'session_timeout',
                '30',
                'security',
                'number',
                'Waktu Session (Menit)',
                'Durasi sesi sebelum logout otomatis (dalam menit)'
            ],
            [
                'auto_logout',
                'true',
                'security',
                'boolean',
                'Auto Logout',
                'Aktifkan logout otomatis setelah sesi habis'
            ],
            [
                'theme',
                'light',
                'display',
                'text',
                'Tema Tampilan',
                'Pilihan tema untuk dashboard (light/dark)'
            ],
            [
                'primary_color',
                '#3b82f6',
                'display',
                'text',
                'Warna Utama',
                'Warna utama untuk tampilan aplikasi'
            ],
            [
                'enable_cash_payment',
                'true',
                'payment',
                'boolean',
                'Pembayaran Tunai',
                'Aktifkan metode pembayaran tunai'
            ],
            [
                'enable_debit_payment',
                'true',
                'payment',
                'boolean',
                'Pembayaran Debit',
                'Aktifkan metode pembayaran debit'
            ],
            [
                'enable_transfer_payment',
                'true',
                'payment',
                'boolean',
                'Pembayaran Transfer',
                'Aktifkan metode pembayaran transfer'
            ],
            [
                'enable_ewallet_payment',
                'true',
                'payment',
                'boolean',
                'Pembayaran E-Wallet',
                'Aktifkan metode pembayaran e-wallet (GoPay, OVO, dll)'
            ],
        ];

        $sql = "INSERT INTO app_settings (setting_key, setting_value, setting_category, setting_type, display_name, description)
                 VALUES (:setting_key, :setting_value, :setting_category, :setting_type, :display_name, :description)";

        $stmt = $conn->prepare($sql);

        foreach ($sampleSettings as $setting) {
            $stmt->execute($setting);
            echo "✅ Sample pengaturan ditambahkan: " . $setting['display_name'] . "<br>";
        }

        echo "<br>✅ Sample data pengaturan berhasil ditambahkan!<br>";
    } else {
        echo "⚠️ Data pengaturan sudah ada (" . $count . " settings)<br>";
    }

    echo "<br><strong>Setup database pengaturan selesai!</strong><br>";
    echo "<a href='settings.php'>Lihat Pengaturan</a> | ";
    echo "<a href='dashboard_admin.php'>Dashboard Admin</a>";

} catch(PDOException $e) {
    die("Error setup database pengaturan: " . $e->getMessage());
}
?>
