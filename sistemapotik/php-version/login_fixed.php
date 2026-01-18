<?php
session_start();

// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Jangan tampilkan error di production, log saja

// Koneksi ke database (sesuaikan dengan konfigurasi Anda)
$host = 'localhost';
$dbname = 'apotik_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Debug: log input
    error_log("Login attempt - Email: " . $email);

    // Validasi input
    if (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi!";
    } else {
        try {
            // Cari user berdasarkan email
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                error_log("User found - ID: " . $user['id']);

                // Verifikasi password
                if (password_verify($password, $user['password'])) {
                    error_log("Password verified successfully");

                    // Cek apakah user aktif (convert to int untuk memastikan)
                    $isActive = (int)$user['is_active'];

                    if ($isActive === 1) {
                        error_log("User is active, setting session");

                        // Set session
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_role'] = $user['role'];

                        error_log("Session set - Redirecting to index.php");

                        // Redirect ke dashboard
                        header("Location: index.php");
                        exit;
                    } else {
                        error_log("User is not active - is_active: " . $isActive);
                        $error = "Akun Anda dinonaktifkan. Silakan hubungi administrator.";
                    }
                } else {
                    error_log("Password verification failed");
                    $error = "Email atau password salah!";
                }
            } else {
                error_log("User not found");
                $error = "Email atau password salah!";
            }
        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Login</title>
    <link rel="stylesheet" href="login.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
    <div class="login-container">
        <!-- Header Logo -->
        <div class="header-logo">
            <div class="logo-icon">
                <i data-lucide="pill"></i>
            </div>
            <h1 class="app-title">Sistem Apotik</h1>
            <p class="app-subtitle">Sistem Manajemen Apotik Terpadu</p>
        </div>

        <!-- Login Card -->
        <div class="login-card">
            <div class="card-header">
                <h2 class="card-title">Selamat Datang</h2>
                <p class="card-description">Masuk untuk mengelola sistem apotik</p>
            </div>

            <div class="card-body">
                <!-- Error Message -->
                <?php if (isset($error)): ?>
                    <div style="background: #fee2e2; border: 1px solid #fca5a5; color: #dc2626; padding: 0.75rem 1rem; border-radius: 0.375rem; margin-bottom: 1rem; font-size: 0.875rem;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form id="loginForm" class="login-form" method="POST" action="">
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i data-lucide="user" class="label-icon"></i>
                            Email
                        </label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-input"
                            placeholder="admin@apotik.com"
                            value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i data-lucide="lock" class="label-icon"></i>
                            Password
                        </label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="•••••••"
                            required
                        >
                    </div>

                    <div class="form-actions">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember" class="checkbox-input">
                            <span class="checkbox-text">Ingat saya</span>
                        </label>
                        <a href="#" class="forgot-password">Lupa password?</a>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="loginBtn">
                        <span class="btn-text">Masuk</span>
                        <span class="btn-loading" style="display: none;">
                            <i data-lucide="activity" class="loading-icon"></i>
                            Memproses...
                        </span>
                    </button>
                </form>
            </div>

            <div class="card-footer">
                <div class="divider">
                    <span class="divider-text">Atau masuk sebagai</span>
                </div>

                <div class="role-buttons">
                    <button type="button" class="btn btn-outline btn-role" data-role="admin">
                        <i data-lucide="user"></i>
                        Admin
                    </button>
                    <button type="button" class="btn btn-outline btn-role" data-role="apoteker">
                        <i data-lucide="pill"></i>
                        Apoteker
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="login-footer">
            <p>&copy; 2025 Sistem Apotik. Dilindungi hak cipta.</p>
        </footer>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Form elements
        const loginForm = document.getElementById('loginForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const loginBtn = document.getElementById('loginBtn');
        const btnText = loginBtn.querySelector('.btn-text');
        const btnLoading = loginBtn.querySelector('.btn-loading');

        // Role buttons
        const roleButtons = document.querySelectorAll('.btn-role');

        // Handle role button clicks untuk auto-fill
        roleButtons.forEach(button => {
            button.addEventListener('click', () => {
                const role = button.dataset.role;
                if (role === 'admin') {
                    emailInput.value = 'admin@apotik.com';
                    passwordInput.value = 'admin123';
                } else if (role === 'apoteker') {
                    emailInput.value = 'apoteker@apotik.com';
                    passwordInput.value = 'apotek123';
                }
            });
        });

        // Handle form submission
        loginForm.addEventListener('submit', function(e) {
            // Show loading state
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline-flex';
            loginBtn.disabled = true;

            // Form akan di-submit secara otomatis
        });
    </script>
</body>
</html>
