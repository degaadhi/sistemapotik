<?php
session_start();

// Tampilkan semua data session
echo "<h1>Debug Session</h1>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Cek apakah user ada di database
echo "<h1>Debug Database</h1>";

$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Tampilkan semua user
    $stmt = $conn->query("SELECT id, email, name, role, is_active FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2>Users:</h2>";
    echo "<pre>";
    print_r($users);
    echo "</pre>";

    // Test password verify untuk admin
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = 'admin@apotik.com'");
    $stmt->execute();
    $adminUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($adminUser) {
        echo "<h2>Admin User Details:</h2>";
        echo "<pre>";
        print_r($adminUser);
        echo "</pre>";

        echo "<h2>Password Verify Test:</h2>";
        echo "Input: admin123<br>";
        echo "Hash di DB: " . $adminUser['password'] . "<br>";
        echo "Verify Result: ";
        if (password_verify('admin123', $adminUser['password'])) {
            echo "<span style='color: green;'>SUKSES</span>";
        } else {
            echo "<span style='color: red;'>GAGAL</span>";
        }
    }

} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

echo "<hr>";
echo "<a href='login.php'>Kembali ke Login</a>";
echo " | <a href='index.php'>Ke Dashboard</a>";
?>
