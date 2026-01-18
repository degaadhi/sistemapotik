<?php
/**
 * SETUP DATABASE TERPISAH - LAPORAN (REPORTS)
 */

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h2>📊 Setup Database Laporan (Reports)</h2>";

    // 1. Cek dan buat tabel reports
    $sql = "CREATE TABLE IF NOT EXISTS reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_name VARCHAR(255) NOT NULL,
        report_type ENUM('sales', 'products', 'stock', 'revenue', 'prescriptions') NOT NULL,
        parameters TEXT,
        file_path VARCHAR(255),
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (report_type),
        INDEX (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->exec($sql);
    echo "✅ Tabel 'reports' berhasil dibuat/cek<br>";

    // 2. Tambah sample data reports
    $stmt = $conn->query("SELECT COUNT(*) FROM reports");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        echo "<br>Menambahkan sample data laporan...<br>";

        // Sample reports
        $sampleReports = [
            [
                'Laporan Penjualan Harian',
                'sales',
                '{\"date\": \"2024-01-15\", \"period\": \"daily\"}',
                '',
                1
            ],
            [
                'Laporan Penjualan Bulanan',
                'sales',
                '{\"month\": \"2024-01\", \"period\": \"monthly\"}',
                '',
                1
            ],
            [
                'Laporan Produk Terlaris',
                'products',
                '{\"period\": \"month\", \"top\": 10}',
                '',
                1
            ],
            [
                'Laporan Stok Masuk',
                'stock',
                '{\"period\": \"week\", \"type\": \"in\"}',
                '',
                1
            ],
            [
                'Laporan Stok Keluar',
                'stock',
                '{\"period\": \"week\", \"type\": \"out\"}',
                '',
                1
            ],
            [
                'Laporan Pendapatan Bulanan',
                'revenue',
                '{\"month\": \"2024-01\"}',
                '',
                1
            ],
            [
                'Laporan Resep Selesai',
                'prescriptions',
                '{\"period\": \"week\", \"status\": \"completed\"}',
                '',
                1
            ],
            [
                'Laporan Resep Pending',
                'prescriptions',
                '{\"period\": \"week\", \"status\": \"pending\"}',
                '',
                1
            ],
            [
                'Laporan Penjualan per Pelanggan',
                'sales',
                '{\"period\": \"month\", \"group_by\": \"customer\"}',
                '',
                1
            ],
            [
                'Laporan Penjualan per Metode Pembayaran',
                'sales',
                '{\"period\": \"month\", \"group_by\": \"payment_method\"}',
                '',
                1
            ],
        ];

        $sql = "INSERT INTO reports (report_name, report_type, parameters, file_path, user_id)
                 VALUES (:report_name, :report_type, :parameters, :file_path, :user_id)";

        $stmt = $conn->prepare($sql);

        foreach ($sampleReports as $report) {
            $stmt->execute($report);
            echo "✅ Sample laporan ditambahkan: " . $report['report_name'] . "<br>";
        }

        echo "<br>✅ Sample data laporan berhasil ditambahkan!<br>";
    } else {
        echo "⚠️ Data laporan sudah ada (" . $count . " reports)<br>";
    }

    echo "<br><strong>Setup database laporan selesai!</strong><br>";
    echo "<a href='reports.php'>Lihat Laporan</a> | ";
    echo "<a href='dashboard_admin.php'>Dashboard Admin</a>";

} catch(PDOException $e) {
    die("Error setup database laporan: " . $e->getMessage());
}
?>
