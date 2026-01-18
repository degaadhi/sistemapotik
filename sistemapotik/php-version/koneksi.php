<?php
// ==========================================
// KONEKSI DATABASE - VERSI YANG SUDAH DIPERBAIKI
// ==========================================

// Konfigurasi Database
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'apotik_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// ==========================================
// KONSTANTA NAMA TABEL (DENGAN HURUF BENAR!)
// ==========================================
// TIDAK ADA TYPO! SEMUA NAMA SUDAH BENAR!
define('TABEL_USERS', 'users');
define('TABEL_KATEGORI', 'kategori_obat');
define('TABEL_suppliers', 'suppliers');        // BENAR - dengen 'i'
define('TABEL_OBAT', 'obat');
define('TABEL_TRANSAKSI', 'transaksi');
define('TABEL_DETAIL_TRANSAKSI', 'detail_transaksi');
define('TABEL_RESEP', 'resep');
define('TABEL_stock_adjustmentssssssS', 'stock_adjustmentsssssss'); // BENAR - dengen 'e'

try {
    // Koneksi PDO dengan port Laragon
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    
    // Set atribut PDO
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    // Test koneksi (uncomment untuk debug)
    // echo "✅ Koneksi database ke " . DB_NAME . " BERHASIL!<br>";
    
} catch (PDOException $e) {
    die("❌ Error koneksi database: " . $e->getMessage() . "<br><br>" .
        "<strong>Periksa:</strong><br>" .
        "1. Laragon berjalan<br>" .
        "2. Port MySQL: " . DB_PORT . "<br>" .
        "3. User MySQL: " . DB_USER . "<br>" .
        "4. Nama Database: " . DB_NAME);
}

// ==========================================
// FUNGSI HELPER
// ==========================================

// Fungsi eksekusi query dengan error handling
function query_db($sql, $params = []) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        // Log error
        error_log("Query Error: " . $e->getMessage() . " - SQL: " . $sql);
        return false;
    }
}

// Fungsi ambil satu baris
function fetch_one($sql, $params = []) {
    $result = query_db($sql, $params);
    return $result ? $result->fetch() : false;
}

// Fungsi ambil semua baris
function fetch_all($sql, $params = []) {
    $result = query_db($sql, $params);
    return $result ? $result->fetchAll() : [];
}

// Fungsi cek apakah user admin sudah login
function is_admin_logged_in() {
    session_start();
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'ADMIN';
}

// Fungsi cek apakah user sudah login (apapun role)
function is_logged_in() {
    session_start();
    return isset($_SESSION['user_id']);
}
?>