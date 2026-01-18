<?php
/**
 * File ini untuk setup database awal
 * Jalankan file ini sekali untuk membuat database dan tabel
 */

// Koneksi ke MySQL tanpa database
$host = 'localhost';
$username = 'root';
$password = '';

// Cek apakah parameter 'verbose' diset untuk menampilkan pesan
$verbose = isset($_GET['verbose']) && $_GET['verbose'] === 'true';

try {
    // Koneksi ke MySQL
    $conn = new PDO("mysql:host=$host", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($verbose) echo "Terhubung ke MySQL<br>";

    // Membuat database apotik_db jika belum ada
    $sql = "CREATE DATABASE IF NOT EXISTS apotik_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    $conn->exec($sql);
    if ($verbose) echo "Database 'apotik_db' berhasil dibuat atau sudah ada<br>";

    // Koneksi ke database apotik_db
    $conn = new PDO("mysql:host=$host;dbname=apotik_db", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Membuat tabel users
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL UNIQUE,
        name VARCHAR(255),
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'apoteker') DEFAULT 'admin',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    if ($verbose) echo "Tabel 'users' berhasil dibuat atau sudah ada<br>";

    // Membuat tabel products
    $sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        code VARCHAR(50) NOT NULL UNIQUE,
        description TEXT,
        price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        stock INT NOT NULL DEFAULT 0,
        min_stock INT NOT NULL DEFAULT 10,
        unit VARCHAR(50) NOT NULL,
        category VARCHAR(100),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    if ($verbose) echo "Tabel 'products' berhasil dibuat atau sudah ada<br>";

    // Membuat tabel sales
    $sql = "CREATE TABLE IF NOT EXISTS sales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        discount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        final_total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        status ENUM('completed', 'cancelled') DEFAULT 'completed',
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )";
    $conn->exec($sql);
    if ($verbose) echo "Tabel 'sales' berhasil dibuat atau sudah ada<br>";

    // Membuat tabel sale_items
    $sql = "CREATE TABLE IF NOT EXISTS sale_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sale_id) REFERENCES sales(id),
        FOREIGN KEY (product_id) REFERENCES products(id)
    )";
    $conn->exec($sql);
    if ($verbose) echo "Tabel 'sale_items' berhasil dibuat atau sudah ada<br>";

    // Cek apakah sudah ada user admin, jika belum buat
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = 'admin@apotik.com'");
    $stmt->execute();
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        // Buat user admin dengan password: admin123
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (email, name, password, role, is_active)
                VALUES ('admin@apotik.com', 'Admin Apotik', :password, 'admin', 1)";

        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->execute();

        if ($verbose) echo "User admin berhasil dibuat (Email: admin@apotik.com, Password: admin123)<br>";
    } else {
        if ($verbose) echo "User admin sudah ada<br>";
    }

    // Cek apakah sudah ada user apoteker, jika belum buat
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = 'apoteker@apotik.com'");
    $stmt->execute();
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        // Buat user apoteker dengan password: apotek123
        $hashedPassword = password_hash('apotek123', PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (email, name, password, role, is_active)
                VALUES ('apoteker@apotik.com', 'Apoteker Utama', :password, 'apoteker', 1)";

        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->execute();

        if ($verbose) echo "User apoteker berhasil dibuat (Email: apoteker@apotik.com, Password: apotek123)<br>";
    } else {
        if ($verbose) echo "User apoteker sudah ada<br>";
    }

    // Insert sample products jika belum ada
    $stmt = $conn->prepare("SELECT COUNT(*) FROM products");
    $stmt->execute();
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        $sampleProducts = [
            ['Paracetamol 500mg', 'PAR001', 'Obat pereda nyeri dan demam', 15000, 100, 'box'],
            ['Amoxicillin 250mg', 'AMX002', 'Antibiotik untuk infeksi bakteri', 25000, 50, 'box'],
            ['Vitamin C 1000mg', 'VIT001', 'Suplemen vitamin C', 35000, 80, 'botol'],
            ['Ibuprofen 400mg', 'IBU001', 'Obat anti-inflamasi', 20000, 45, 'box'],
            ['Antasida', 'ANT001', 'Obat maag dan asam lambung', 12000, 30, 'botol'],
        ];

        $sql = "INSERT INTO products (name, code, description, price, stock, min_stock, unit)
                VALUES (:name, :code, :description, :price, :stock, :min_stock, :unit)";

        $stmt = $conn->prepare($sql);

        foreach ($sampleProducts as $product) {
            $stmt->execute([
                ':name' => $product[0],
                ':code' => $product[1],
                ':description' => $product[2],
                ':price' => $product[3],
                ':stock' => $product[4],
                ':min_stock' => 10,
                ':unit' => $product[5]
            ]);
        }

        if ($verbose) echo "Sample produk berhasil ditambahkan<br>";
    } else {
        if ($verbose) echo "Produk sudah ada<br>";
    }

    if ($verbose) {
        echo "<br><strong>Setup database selesai!</strong><br>";
        echo "<a href='login.php'>Klik di sini untuk login</a>";
    } else {
        // Redirect langsung ke login jika bukan mode verbose
        header("Location: login.php");
        exit;
    }

} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>
