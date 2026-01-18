<?php
// ==========================================
// CONFIG FILE - VERSI YANG SUDAH DIPERBAIKI
// ==========================================

// Include koneksi database
require_once 'koneksi.php';

// ==========================================
// KONFIGURASI APLIKASI
// ==========================================

// Base URL aplikasi
define('BASE_URL', 'http://localhost/sistemapotik/php-version');

// Path uploads
define('UPLOADS_DIR', dirname(__DIR__) . '/uploads/');

// Konfigurasi pagination
define('ITEMS_PER_PAGE', 10);

// Konfigurasi tanggal
define('DATE_FORMAT', 'd-m-Y');
define('DATETIME_FORMAT', 'd-m-Y H:i:s');

// ==========================================
// FUNGSI HELPER
// ==========================================

// Redirect helper
function redirect($url) {
    header("Location: $url");
    exit();
}

// Redirect dengan pesan
function redirect_with_message($url, $message, $type = 'success') {
    session_start();
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    redirect($url);
}

// Get flash message
function get_flash_message() {
    session_start();
    $message = isset($_SESSION['flash_message']) ? $_SESSION['flash_message'] : null;
    $type = isset($_SESSION['flash_type']) ? $_SESSION['flash_type'] : null;
    
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
    
    return $message ? ['message' => $message, 'type' => $type] : null;
}

// Format mata uang
function format_rupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Format tanggal
function format_tanggal($date) {
    return date(DATE_FORMAT, strtotime($date));
}

// Format tanggal waktu
function format_datetime($datetime) {
    return date(DATETIME_FORMAT, strtotime($datetime));
}

// Sanitasi input
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    } else {
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
}

// Generate CSRF token
function generate_csrf_token() {
    session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verify_csrf_token($token) {
    session_start();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Debug helper (uncomment untuk use)
// function debug($var) {
//     echo '<pre style="background: #f0f0f0; padding: 10px; border: 1px solid #ccc;">';
//     print_r($var);
//     echo '</pre>';
// }
?>