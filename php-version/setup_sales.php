<?php
/**
 * SETUP DATABASE TERPISAH - PENJUALAN (SALES)
 */

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h2>🚀 Setup Database Penjualan (Sales)</h2>";

    // 1. Cek dan buat tabel sales
    $sql = "CREATE TABLE IF NOT EXISTS sales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_number VARCHAR(50) NOT NULL UNIQUE,
        customer_name VARCHAR(100) NOT NULL,
        customer_phone VARCHAR(20),
        customer_address TEXT,
        user_id INT NOT NULL,
        subtotal DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        tax DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        discount DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        final_total DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        paid_amount DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        change_amount DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        payment_method ENUM('cash', 'debit', 'transfer', 'ewallet', 'credit') NOT NULL DEFAULT 'cash',
        payment_status ENUM('paid', 'partial', 'unpaid') NOT NULL DEFAULT 'paid',
        status ENUM('pending', 'processing', 'completed', 'cancelled', 'refunded') NOT NULL DEFAULT 'completed',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (invoice_number),
        INDEX (status),
        INDEX (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->exec($sql);
    echo "✅ Tabel 'sales' berhasil dibuat/cek<br>";

    // 2. Cek dan buat tabel sale_items
    $sql = "CREATE TABLE IF NOT EXISTS sale_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_id INT NOT NULL,
        product_id INT NOT NULL,
        product_name VARCHAR(255) NOT NULL,
        product_code VARCHAR(50),
        quantity INT NOT NULL,
        unit VARCHAR(20) NOT NULL,
        unit_price DECIMAL(15, 2) NOT NULL,
        discount DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        subtotal DECIMAL(15, 2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        INDEX (sale_id),
        INDEX (product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->exec($sql);
    echo "✅ Tabel 'sale_items' berhasil dibuat/cek<br>";

    // 3. Tambah sample data sales
    $stmt = $conn->query("SELECT COUNT(*) FROM sales");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        echo "<br>Menambahkan sample data penjualan...<br>";

        // Sample sales
        $sampleSales = [
            [
                'INV-2024-0001',
                'Budi Santoso',
                '081234567890',
                'Jl. Merdeka No. 123, Jakarta',
                1,
                150000,
                16500,
                0,
                166500,
                200000,
                33500,
                'cash',
                'paid',
                'completed',
                'Pelanggan setia, sering beli obat demam.'
            ],
            [
                'INV-2024-0002',
                'Siti Rahayu',
                '081234567891',
                'Jl. Sudirman No. 45, Bandung',
                1,
                75000,
                8250,
                0,
                83250,
                100000,
                16750,
                'debit',
                'paid',
                'completed',
                'Pembelian rutin setiap bulan.'
            ],
            [
                'INV-2024-0003',
                'Ahmad Wijaya',
                '081234567892',
                'Jl. Gatot Subroto No. 78, Surabaya',
                1,
                200000,
                22000,
                0,
                222000,
                222000,
                0,
                'transfer',
                'paid',
                'completed',
                'Pembayaran via transfer bank.'
            ],
            [
                'INV-2024-0004',
                'Dewi Lestari',
                '081234567893',
                'Jl. Pahlawan No. 12, Medan',
                1,
                50000,
                5500,
                5000,
                50500,
                50500,
                0,
                'ewallet',
                'paid',
                'completed',
                'Pembayaran menggunakan GoPay.'
            ],
            [
                'INV-2024-0005',
                'Rudi Hermawan',
                '081234567894',
                'Jl. Diponegoro No. 56, Yogyakarta',
                1,
                300000,
                33000,
                0,
                333000,
                350000,
                17000,
                'cash',
                'paid',
                'completed',
                'Pelanggan VIP, pembayaran cash.'
            ],
        ];

        $sql = "INSERT INTO sales (invoice_number, customer_name, customer_phone, customer_address, user_id, subtotal, tax, discount, final_total, paid_amount, change_amount, payment_method, payment_status, status, notes)
                 VALUES (:invoice_number, :customer_name, :customer_phone, :customer_address, :user_id, :subtotal, :tax, :discount, :final_total, :paid_amount, :change_amount, :payment_method, :payment_status, :status, :notes)";

        $stmt = $conn->prepare($sql);

        foreach ($sampleSales as $sale) {
            $stmt->execute($sale);
            echo "✅ Sample penjualan ditambahkan: " . $sale['invoice_number'] . "<br>";
        }

        // Sample sale items
        $sampleSaleItems = [
            // Sale 1
            [
                1,
                1,
                'Paracetamol 500mg',
                'PAR001',
                10,
                'box',
                15000,
                0,
                150000
            ],
            [
                1,
                2,
                'Amoxicillin 500mg',
                'AMX002',
                5,
                'botol',
                30000,
                0,
                150000
            ],
            // Sale 2
            [
                2,
                1,
                'Ibuprofen 400mg',
                'IBU002',
                5,
                'box',
                15000,
                0,
                75000
            ],
            [
                2,
                2,
                'Vitamin C 1000mg',
                'VIT001',
                10,
                'strip',
                7500,
                0,
                75000
            ],
            // Sale 3
            [
                3,
                1,
                'Omeprazole 20mg',
                'OME002',
                10,
                'botol',
                20000,
                0,
                200000
            ],
            // Sale 4
            [
                4,
                1,
                'Cetirizine 10mg',
                'CET002',
                10,
                'strip',
                5000,
                0,
                50000
            ],
            // Sale 5
            [
                5,
                1,
                'Metformin 500mg',
                'MET002',
                10,
                'botol',
                25000,
                0,
                250000
            ],
            [
                5,
                2,
                'Amlodipine 5mg',
                'AML002',
                2,
                'botol',
                25000,
                0,
                50000
            ],
        ];

        $sql = "INSERT INTO sale_items (sale_id, product_id, product_name, product_code, quantity, unit, unit_price, discount, subtotal)
                 VALUES (:sale_id, :product_id, :product_name, :product_code, :quantity, :unit, :unit_price, :discount, :subtotal)";

        $stmt = $conn->prepare($sql);

        foreach ($sampleSaleItems as $item) {
            $stmt->execute($item);
            echo "✅ Sale item ditambahkan: " . $item['product_name'] . "<br>";
        }

        echo "<br>✅ Sample data penjualan berhasil ditambahkan!<br>";
    } else {
        echo "⚠️ Data penjualan sudah ada (" . $count . " sales)<br>";
    }

    echo "<br><strong>Setup database penjualan selesai!</strong><br>";
    echo "<a href='sales.php'>Lihat Penjualan</a> | ";
    echo "<a href='dashboard_admin.php'>Dashboard Admin</a>";

} catch(PDOException $e) {
    die("Error setup database penjualan: " . $e->getMessage());
}
?>
