<?php
/**
 * SETUP DATABASE TERPISAH - STOK (STOCK)
 */

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h2>📦 Setup Database Stok (Stock)</h2>";

    // 1. Cek dan buat tabel stock_adjustmentsssssss
    $sql = "CREATE TABLE IF NOT EXISTS stock_adjustmentsssssss (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        product_name VARCHAR(255) NOT NULL,
        product_code VARCHAR(50),
        old_stock INT NOT NULL,
        new_stock INT NOT NULL,
        adjustment_amount INT NOT NULL,
        adjustment_type ENUM('increase', 'decrease', 'transfer', 'correction', 'return') NOT NULL,
        reason VARCHAR(255),
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (product_id),
        INDEX (adjustment_type),
        INDEX (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->exec($sql);
    echo "✅ Tabel 'stock_adjustmentsssssss' berhasil dibuat/cek<br>";

    // 2. Tambah sample data stock adjustments
    $stmt = $conn->query("SELECT COUNT(*) FROM stock_adjustmentsssssss");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        echo "<br>Menambahkan sample data stok...<br>";

        // Get some products first
        $stmt = $conn->query("SELECT id, name, code, stock, min_stock FROM products WHERE id IN (1, 2, 3, 4, 5)");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sampleAdjustments = [];
        foreach ($products as $product) {
            $sampleAdjustments[] = [
                $product['id'],
                $product['name'],
                $product['code'],
                $product['stock'],
                $product['stock'] + rand(5, 20), // Increase stock
                rand(5, 20),
                'increase',
                'Restok reguler dari supplier',
                1
            ];

            // Add some decreases
            if ($product['id'] % 2 == 0) {
                $sampleAdjustments[] = [
                    $product['id'],
                    $product['name'],
                    $product['code'],
                    $product['stock'] + 15,
                    $product['stock'] + 5,
                    -10,
                    'decrease',
                    'Penjualan reguler',
                    1
                ];
            }
        }

        // Add corrections
        $sampleAdjustments[] = [
            1,
            'Paracetamol 500mg',
            'PAR001',
            10,
            15,
            5,
            'correction',
            'Koreksi stok setelah opname',
            1
        ];

        // Add returns
        $sampleAdjustments[] = [
            2,
            'Amoxicillin 500mg',
            'AMX002',
            5,
            3,
            -2,
            'return',
            'Retur pelanggan karena salah kemasan',
            1
        ];

        $sql = "INSERT INTO stock_adjustmentsssssss (product_id, product_name, product_code, old_stock, new_stock, adjustment_amount, adjustment_type, reason, user_id)
                 VALUES (:product_id, :product_name, :product_code, :old_stock, :new_stock, :adjustment_amount, :adjustment_type, :reason, :user_id)";

        $stmt = $conn->prepare($sql);

        foreach ($sampleAdjustments as $adjustment) {
            $stmt->execute($adjustment);
            echo "✅ Sample stok adjustment ditambahkan: " . $adjustment['adjustment_type'] . " untuk " . $adjustment['product_name'] . "<br>";
        }

        // Update actual product stocks
        $updates = [
            [1, 15],
            [2, 5],
            [3, 20],
            [4, 15],
            [5, 12],
        ];

        $sql = "UPDATE products SET stock = :stock WHERE id = :id";
        $stmt = $conn->prepare($sql);

        foreach ($updates as $update) {
            $stmt->execute($update);
            echo "✅ Stock produk diupdate: ID " . $update[0] . " → " . $update[1] . "<br>";
        }

        echo "<br>✅ Sample data stok berhasil ditambahkan!<br>";
    } else {
        echo "⚠️ Data stok sudah ada (" . $count . " adjustments)<br>";
    }

    echo "<br><strong>Setup database stok selesai!</strong><br>";
    echo "<a href='stock.php'>Lihat Stok</a> | ";
    echo "<a href='dashboard_admin.php'>Dashboard Admin</a> | ";
    echo "<a href='dashboard_apoteker.php'>Dashboard Apoteker</a>";

} catch(PDOException $e) {
    die("Error setup database stok: " . $e->getMessage());
}
?>
