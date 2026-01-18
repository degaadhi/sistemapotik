<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Redirect ke dashboard yang sesuai role
if ($_SESSION['user_role'] === 'admin') {
    header("Location: dashboard_admin.php");
    exit;
} elseif ($_SESSION['user_role'] === 'apoteker') {
    header("Location: dashboard_apoteker.php");
    exit;
} else {
    // Default ke dashboard_admin jika role tidak dikenal
    header("Location: dashboard_admin.php");
    exit;
}
?>
