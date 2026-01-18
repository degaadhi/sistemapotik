<?php
// Matikan output buffering untuk memastikan redirect bekerja
@ini_set('output_buffering', 0);
@ini_set('zlib.output_compression', 0);

// Start session
session_start();

// 1. Hapus semua session variables
$_SESSION = array();

// 2. Regenerate session ID untuk keamanan
if (session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
}

// 3. Hapus semua session cookies
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 42000, '/', '', false, true);
}

// 4. Hapus semua custom cookies (opsional tapi disarankan)
$cookies = ['remember_me', 'user_session'];
foreach ($cookies as $cookie) {
    if (isset($_COOKIE[$cookie])) {
        setcookie($cookie, '', time() - 42000, '/');
        unset($_COOKIE[$cookie]);
    }
}

// 5. Hancurkan session
session_destroy();

// 6. Pastikan data session ditulis dan ditutup
session_write_close();

// 7. Set headers untuk mencegah caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// 8. Redirect ke login
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - Sistem Apotik</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #eff6ff 0%, #ffffff 50%, #e0f2fe 100%);
            margin: 0;
        }
        .logout-message {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            max-width: 400px;
        }
        .logout-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
        }
        .logout-icon svg {
            width: 40px;
            height: 40px;
            color: white;
        }
        .logout-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }
        .logout-text {
            color: #6b7280;
            font-size: 1rem;
            margin-bottom: 1.5rem;
        }
        .login-btn {
            display: inline-block;
            padding: 0.75rem 2rem;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            text-decoration: none;
            border-radius: 0.5rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.2);
        }
    </style>
</head>
<body>
    <div class="logout-message">
        <div class="logout-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 12 12 7 16 3"></polyline>
                <line x1="12" y1="12" x2="12" y2="12"></line>
            </svg>
        </div>
        <h2 class="logout-title">Anda Berhasil Logout</h2>
        <p class="logout-text">Silakan klik tombol di bawah untuk masuk kembali</p>
        <a href="login.php" class="login-btn">Login Kembali</a>
        <p style="font-size: 0.75rem; color: #9ca3af; margin-top: 1rem;">
            Jika tidak otomatis redirect, silakan klik tombol di atas
        </p>
    </div>

    <script>
        // Redirect otomatis setelah 2 detik
        setTimeout(() => {
            window.location.href = 'login.php';
        }, 2000);
    </script>
</body>
</html>
