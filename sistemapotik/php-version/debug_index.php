<?php
session_start();

// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Index</h1>";

echo "<h2>Current Session:</h2>";
if (empty($_SESSION)) {
    echo "❌ Session kosong!<br>";
    echo "Mungkin session tidak diset dengan benar atau ada masalah dengan cookie.<br>";
} else {
    echo "✅ Session ada<br>";
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
}

echo "<h2>Session ID:</h2>";
echo session_id() . "<br>";

echo "<h2>Cookie:</h2>";
echo "<pre>";
print_r($_COOKIE);
echo "</pre>";

echo "<h2>Check user_id:</h2>";
if (isset($_SESSION['user_id'])) {
    echo "✅ user_id diset: " . $_SESSION['user_id'] . "<br>";
    echo "Anda akan di-redirect ke index.php (dashboard)<br>";
} else {
    echo "❌ user_id TIDAK diset<br>";
    echo "Anda akan di-redirect kembali ke login.php<br>";
}

echo "<hr>";
echo "<a href='login.php'>Kembali ke Login</a> | ";
echo "<a href='reset_session.php'>Reset Session</a> | ";
echo "<a href='test_login.php'>Test Login</a> | ";
echo "<a href='debug.php'>Debug Database</a>";
?>
