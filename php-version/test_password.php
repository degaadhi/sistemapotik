<?php
 $host = 'localhost';
 $dbname = 'apotik_db';
 $username = 'root';
 $password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Ambil user admin
    $stmt = $pdo->query("SELECT * FROM users WHERE email = 'admin@apotik.com'");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h2>🔍 Debug Password Admin</h2>";
    echo "<pre>";
    echo "ID: " . $user['id'] . "\n";
    echo "Nama: " . $user['nama'] . "\n";
    echo "Email: " . $user['email'] . "\n";
    echo "Role: " . $user['role'] . "\n";
    echo "Password Hash: " . $user['password'] . "\n";
    echo "Password Hash Length: " . strlen($user['password']) . "\n";
    echo "</pre>";
    
    // Test password_verify
    $passwordToTest = 'admin123';
    $isCorrect = password_verify($passwordToTest, $user['password']);
    
    echo "<h3>🧪 Test Password</h3>";
    echo "Password yang ditest: <code>$passwordToTest</code><br>";
    echo "Hasil: <strong style='color: " . ($isCorrect ? '#10b981' : '#ef4444') . ";'>" . ($isCorrect ? '✅ BENAR' : '❌ SALAH') . "</strong></h3>";
    
    if (!$isCorrect) {
        echo "<p style='color: #ef4444;'>Password di database SALAH!</p>";
        echo "<p>Password hash yang benar untuk 'admin123': </p>";
        echo "<code>" . password_hash('admin123', PASSWORD_DEFAULT) . "</code>";
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>