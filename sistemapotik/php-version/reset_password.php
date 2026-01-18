<?php
// Konfigurasi Database
 $host = 'localhost';
 $dbname = 'apotik_db';
 $user = 'root';
 $pass = '';

// Password yang diinginkan
 $passwordAdmin = 'admin123';
 $passwordApoteker = 'apoteker123';

// Generate Bcrypt Hash (DEFAULT cost: 10)
 $hashAdmin = password_hash($passwordAdmin, PASSWORD_DEFAULT);
 $hashApoteker = password_hash($passwordApoteker, PASSWORD_DEFAULT);

echo "<h2>🔑 Password Hash Generator</h2>";

echo "<div style='background: #f3f4f6; padding: 20px; border-radius: 10px; max-width: 600px; margin: 0 auto;'>";
echo "<h3>✅ Password Hash yang digenerate:</h3>";
echo "<div style='margin: 20px 0; padding: 15px; background: white; border-radius: 5px;'>";
echo "<strong>Admin (admin123):</strong><br>";
echo "<code style='word-break: break-all; font-size: 12px;'>" . $hashAdmin . "</code>";
echo "</div>";

echo "<div style='margin: 20px 0; padding: 15px; background: white; border-radius: 5px;'>";
echo "<strong>Apoteker (apoteker123):</strong><br>";
echo "<code style='word-break: break-all; font-size: 12px;'>" . $hashApoteker . "</code>";
echo "</div>";
echo "</div>";

// Update ke database
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div style='background: #dbeafe; padding: 20px; border-radius: 10px; max-width: 600px; margin: 20px auto;'>";
    echo "<h3>🔄 Updating Password di Database...</h3>";
    
    // Update password admin
    $stmtAdmin = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmtAdmin->execute([$hashAdmin, 'admin@apotik.com']);
    $affectedAdmin = $stmtAdmin->rowCount();
    
    echo "<p>";
    if ($affectedAdmin > 0) {
        echo "<span style='color: #10b981;'><strong>✅ Password Admin BERHASIL di-update!</strong></span><br>";
        echo "Password baru: <code>$passwordAdmin</code>";
    } else {
        echo "<span style='color: #f59e0b;'>⚠️ Admin user tidak ditemukan atau password sudah sama</span>";
    }
    echo "</p>";
    
    // Update password apoteker
    $stmtApoteker = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmtApoteker->execute([$hashApoteker, 'apoteker@apotik.com']);
    $affectedApoteker = $stmtApoteker->rowCount();
    
    echo "<p>";
    if ($affectedApoteker > 0) {
        echo "<span style='color: #10b981;'><strong>✅ Password Apoteker BERHASIL di-update!</strong></span><br>";
        echo "Password baru: <code>$passwordApoteker</code>";
    } else {
        echo "<span style='color: #f59e0b;'>⚠️ Apoteker user tidak ditemukan atau password sudah sama</span>";
    }
    echo "</p>";
    
    echo "</div>";
    
    // Test login
    echo "<div style='background: #d1fae5; padding: 20px; border-radius: 10px; max-width: 600px; margin: 20px auto;'>";
    echo "<h3>🧪 Test Password Verification</h3>";
    
    // Ambil user admin
    $stmt = $pdo->query("SELECT * FROM users WHERE email = 'admin@apotik.com'");
    $user = $pdo->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $isVerified = password_verify($passwordAdmin, $user['password']);
        
        echo "<p>";
        if ($isVerified) {
            echo "<span style='color: #10b981;'><strong>✅ Password verification SUKSES!</strong></span>";
        } else {
            echo "<span style='color: #ef4444;'><strong>❌ Password verification GAGAL!</strong></span>";
        }
        echo "</p>";
    }
    
    echo "</div>";
    
    // Cek users
    echo "<div style='background: #f3f4f6; padding: 20px; border-radius: 10px; max-width: 600px; margin: 20px auto;'>";
    echo "<h3>📊 Daftar User di Database:</h3>";
    echo "<table border='1' cellpadding='10' style='background: white;'>";
    echo "<tr style='background: #e2e8f0;'><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Aktif</th></tr>";
    
    $users = $pdo->query("SELECT id, nama, email, role, aktif FROM users")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $u) {
        echo "<tr>";
        echo "<td>" . $u['id'] . "</td>";
        echo "<td>" . htmlspecialchars($u['nama']) . "</td>";
        echo "<td>" . htmlspecialchars($u['email']) . "</td>";
        echo "<td>" . htmlspecialchars($u['role']) . "</td>";
        echo "<td>" . $u['aktif'] . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    echo "</div>";
    
    // Test Link
    echo "<div style='text-align: center; margin: 30px 0;'>";
    echo "<a href='login.php' style='padding: 15px 30px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px; font-weight: bold;'>🚀 Coba Login Sekarang</a>";
    echo "</div>";
    
} catch (PDOException $e) {
    die("<h2 style='color: #ef4444;'>❌ Error Database:</h2><p>" . $e->getMessage() . "</p>");
}
?>