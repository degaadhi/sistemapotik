<?php
/**
 * Update database untuk menambahkan sample produk kategori apotek
 */

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Terhubung ke database<br>";

    // Cek apakah sudah ada sample produk apotek
    $stmt = $conn->query("SELECT COUNT(*) FROM products WHERE category = 'apotek'");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        echo "Menambahkan sample produk kategori 'apotek'...<br>";

        $apotekProducts = [
            ['Amoxicillin 500mg', 'AMX002', 'Antibiotik untuk infeksi bakteri', 25000, 50, 'botol', 'apotek', '2026-12-31', 'Novell'],
            ['Paracetamol 500mg', 'PAR002', 'Obat pereda nyeri dan demam', 15000, 100, 'box', 'apotek', '2025-12-31', 'Bintang Toedjoe'],
            ['Ibuprofen 400mg', 'IBU002', 'Obat anti-inflamasi', 20000, 45, 'box', 'apotek', '2026-06-30', 'Kalbefarma'],
            ['Omeprazole 20mg', 'OME002', 'Obat untuk asam lambung', 35000, 30, 'botol', 'apotek', '2025-10-31', 'OTC'],
            ['Cetirizine 10mg', 'CET002', 'Antihistamin untuk alergi', 18000, 60, 'strip', 'apotek', '2024-09-30', 'Generik'],
            ['Metformin 500mg', 'MET002', 'Obat diabetes tipe 2', 25000, 40, 'botol', 'apotek', '2025-03-31', 'Kimia Farma'],
            ['Amlodipine 5mg', 'AML002', 'Obat untuk tekanan darah tinggi', 30000, 35, 'botol', 'apotek', '2024-12-31', 'Hexpharm'],
            ['Simvastatin 20mg', 'SIM002', 'Obat penurun kolesterol', 45000, 25, 'botol', 'apotek', '2023-08-31', 'Pfizer'],
            ['Ciprofloxacin 500mg', 'CIP002', 'Antibiotik fluoroquinolone', 35000, 30, 'strip', 'apotek', '2025-05-31', 'Bayer'],
            ['Diazepam 5mg', 'DIA002', 'Sedatif ringan dan ansiolitik', 20000, 20, 'strip', 'apotek', '2024-02-28', 'Generik'],
        ];

        $sql = "INSERT INTO products (name, code, description, price, stock, min_stock, unit, category, expiry_date, manufacturer)
                 VALUES (:name, :code, :description, :price, :stock, :min_stock, :unit, :category, :expiry_date, :manufacturer)";

        $stmt = $conn->prepare($sql);

        foreach ($apotekProducts as $product) {
            $stmt->execute([
                ':name' => $product[0],
                ':code' => $product[1],
                ':description' => $product[2],
                ':price' => $product[3],
                ':stock' => $product[4],
                ':min_stock' => 10,
                ':unit' => $product[5],
                ':category' => $product[6],
                ':expiry_date' => $product[7],
                ':manufacturer' => $product[8]
            ]);
            echo "Produk ditambahkan: " . $product[0] . "<br>";
        }

        echo "<br>✅ Sample produk apotek berhasil ditambahkan!<br>";
    } else {
        echo "⚠️ Produk kategori 'apotek' sudah ada (" . $count . " produk)<br>";
    }

    // Update sample produk yang sudah ada (ubah kategori menjadi 'umum')
    $stmt = $conn->query("SELECT COUNT(*) FROM products WHERE category IS NULL OR category = ''");
    $nullCategoryCount = $stmt->fetchColumn();

    if ($nullCategoryCount > 0) {
        $conn->exec("UPDATE products SET category = 'umum' WHERE category IS NULL OR category = ''");
        echo "✅ Kategori produk NULL di-set ke 'umum'<br>";
    }

    // Cek dan update produk original (Paracetamol 500mg, dll) ke kategori yang sesuai
    $updates = [
        'PAR001' => 'umum',  // Paracetamol
        'VIT001' => 'suplemen', // Vitamin C
        'IBU001' => 'umum',  // Ibuprofen
        'ANT001' => 'umum',  // Antasida
    ];

    foreach ($updates as $code => $category) {
        $stmt = $conn->prepare("UPDATE products SET category = :category WHERE code = :code");
        $stmt->execute([
            ':category' => $category,
            ':code' => $code
        ]);
        echo "✅ Produk $code kategori di-set ke '$category'<br>";
    }

    // Tambah supplier sample
    $stmt = $conn->query("SELECT COUNT(*) FROM suppliers");
    $supplierCount = $stmt->fetchColumn();

    if ($supplierCount == 0) {
        echo "<br>Menambahkan sample supplier...<br>";

        $suppliers = [
            ['PT Kalbe Farma Tbk', 'Jl. Jend. Sudirman Kav 44-46', 'Budi Santoso', '021-1234567', 'info@kalbefarma.com'],
            ['PT Kimia Farma Tbk', 'Jl. Rungkut Industri No. 1', 'Siti Rahayu', '021-7654321', 'sales@kimiafarma.com'],
            ['PT Tempo Scan Pacific', 'Jl. MH Thamrin No. 53', 'Ahmad Wijaya', '021-9876543', 'order@tempo.co.id'],
            ['PT Dexa Medica', 'Jl. Industri Selatan No. 21', 'Dewi Lestari', '021-1112222', 'cs@dexa.co.id'],
        ];

        $sql = "INSERT INTO suppliers (name, address, contact_person, phone, email)
                 VALUES (:name, :address, :contact_person, :phone, :email)";

        $stmt = $conn->prepare($sql);

        foreach ($suppliers as $supplier) {
            $stmt->execute([
                ':name' => $supplier[0],
                ':address' => $supplier[1],
                ':contact_person' => $supplier[2],
                ':phone' => $supplier[3],
                ':email' => $supplier[4]
            ]);
            echo "Supplier ditambahkan: " . $supplier[0] . "<br>";
        }

        echo "<br>✅ Sample supplier berhasil ditambahkan!<br>";
    } else {
        echo "⚠️ Supplier sudah ada (" . $supplierCount . " supplier)<br>";
    }

    // Update produk apotek untuk menghubungkan ke supplier (opsional)
    $stmt = $conn->query("SELECT id FROM suppliers ORDER BY id LIMIT 1");
    $supplierId = $stmt->fetchColumn();

    if ($supplierId) {
        $conn->exec("UPDATE products SET supplier_id = $supplierId WHERE category = 'apotek'");
        echo "✅ Produk kategori 'apotek' dihubungkan ke supplier ID $supplierId<br>";
    }

    echo "<br><strong>Update database selesai!</strong><br>";
    echo "<a href='products_view.php'>Lihat Produk Apotek</a> | ";
    echo "<a href='login.php'>Login</a>";

} catch(PDOException $e) {
    die("Error update database: " . $e->getMessage());
}
?>
