<?php
/**
 * Update database schema for new features
 * Jalankan file ini untuk menambahkan tabel baru
 */

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Terhubung ke database<br>";

    // Tabel prescriptions (Resep)
    $sql = "CREATE TABLE IF NOT EXISTS prescriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_name VARCHAR(255) NOT NULL,
        customer_phone VARCHAR(20),
        doctor_name VARCHAR(255),
        diagnosis TEXT,
        notes TEXT,
        status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id)
    )";
    $conn->exec($sql);
    echo "Tabel 'prescriptions' berhasil dibuat<br>";

    // Tabel prescription_items (Detail resep)
    $sql = "CREATE TABLE IF NOT EXISTS prescription_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prescription_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        dosage TEXT,
        instructions TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    )";
    $conn->exec($sql);
    echo "Tabel 'prescription_items' berhasil dibuat<br>";

    // Tabel transactions (Transaksi penjualan detail)
    $sql = "CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_id INT NOT NULL,
        customer_name VARCHAR(255),
        customer_phone VARCHAR(20),
        total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        paid_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        change_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        payment_method ENUM('cash', 'debit', 'credit', 'transfer', 'e-wallet') DEFAULT 'cash',
        notes TEXT,
        processed_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
        FOREIGN KEY (processed_by) REFERENCES users(id)
    )";
    $conn->exec($sql);
    echo "Tabel 'transactions' berhasil dibuat<br>";

    // Tabel stock_adjustmentsssssss (Adjustment stok)
    $sql = "CREATE TABLE IF NOT EXISTS stock_adjustmentsssssss (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        previous_stock INT NOT NULL,
        new_stock INT NOT NULL,
        adjustment_type ENUM('in', 'out', 'adjustment') NOT NULL,
        quantity INT NOT NULL,
        reason TEXT,
        adjusted_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (adjusted_by) REFERENCES users(id)
    )";
    $conn->exec($sql);
    echo "Tabel 'stock_adjustmentsssssss' berhasil dibuat<br>";

    // Cek dan update sales table untuk menambahkan kolom jika belum ada
    $stmt = $conn->query("SHOW COLUMNS FROM sales LIKE 'customer_name'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE sales ADD COLUMN customer_name VARCHAR(255)");
        echo "Kolom 'customer_name' ditambahkan ke tabel sales<br>";
    }

    $stmt = $conn->query("SHOW COLUMNS FROM sales LIKE 'customer_phone'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE sales ADD COLUMN customer_phone VARCHAR(20)");
        echo "Kolom 'customer_phone' ditambahkan ke tabel sales<br>";
    }

    // Tabel suppliers
    $sql = "CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        company_name VARCHAR(255),
        contact_person VARCHAR(255),
        phone VARCHAR(20),
        email VARCHAR(255),
        address TEXT,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "Tabel 'suppliers' berhasil dibuat<br>";

    // Update products table
    $stmt = $conn->query("SHOW COLUMNS FROM products LIKE 'supplier_id'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE products ADD COLUMN supplier_id INT");
        echo "Kolom 'supplier_id' ditambahkan ke tabel products<br>";
    }

    $stmt = $conn->query("SHOW COLUMNS FROM products LIKE 'expiry_date'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE products ADD COLUMN expiry_date DATE");
        echo "Kolom 'expiry_date' ditambahkan ke tabel products<br>";
    }

    $stmt = $conn->query("SHOW COLUMNS FROM products LIKE 'manufacturer'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE products ADD COLUMN manufacturer VARCHAR(255)");
        echo "Kolom 'manufacturer' ditambahkan ke tabel products<br>";
    }

    // Add foreign key constraint for supplier_id
    $stmt = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                         WHERE TABLE_NAME = 'products' AND CONSTRAINT_NAME = 'fk_supplier'");
    if ($stmt->rowCount() == 0) {
        try {
            $conn->exec("ALTER TABLE products ADD CONSTRAINT fk_supplier
                         FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL");
            echo "Foreign key 'fk_supplier' ditambahkan ke tabel products<br>";
        } catch(PDOException $e) {
            echo "Gagal menambahkan foreign key (mungkin sudah ada): " . $e->getMessage() . "<br>";
        }
    }

    echo "<br><strong>Update database selesai!</strong><br>";
    echo "<a href='login.php'>Klik di sini untuk login</a>";

} catch(PDOException $e) {
    die("Error update database: " . $e->getMessage());
}
?>
