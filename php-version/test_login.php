<?php
session_start();

// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Login Process</h1>";

// Koneksi ke database
$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connected<br>";
} catch(PDOException $e) {
    die("❌ Koneksi database gagal: " . $e->getMessage());
}

// Test login admin
$email = 'admin@apotik.com';
$passwordInput = 'admin123';

echo "<h2>Login Test:</h2>";
echo "Email: $email<br>";
echo "Password: $passwordInput<br><br>";

// Cari user
$stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
$stmt->bindParam(':email', $email);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "❌ User tidak ditemukan di database<br>";
} else {
    echo "✅ User ditemukan<br>";
    echo "User ID: " . $user['id'] . "<br>";
    echo "Name: " . $user['name'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "is_active: " . $user['is_active'] . "<br>";

    // Test password verify
    echo "<br>Testing password...<br>";
    if (password_verify($passwordInput, $user['password'])) {
        echo "✅ Password benar<br>";

        // Cek is_active
        if ($user['is_active'] == 1) {
            echo "✅ User aktif<br>";

            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            echo "✅ Session berhasil diset<br>";
            echo "<pre>";
            print_r($_SESSION);
            echo "</pre>";

            echo "<br><a href='index.php'>Klik di sini untuk ke Dashboard</a>";
        } else {
            echo "❌ User tidak aktif<br>";
        }
    } else {
        echo "❌ Password salah<br>";
    }
}
?>
