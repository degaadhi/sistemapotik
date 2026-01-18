<?php
// Hapus semua session
session_start();
session_unset();
session_destroy();

// Hapus cookies
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

echo "<h1>Session di-Reset</h1>";
echo "✅ Semua session dan cookie telah dihapus<br><br>";

echo "<a href='login.php'>Kembali ke Login</a>";
?>
