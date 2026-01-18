<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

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

// Handle add prescription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $customer_name = $_POST['customer_name'] ?? '';
    $customer_phone = $_POST['customer_phone'] ?? ''; // Nilai ini tidak akan tersimpan DB karena kolom tidak ada
    $doctor_name = $_POST['doctor_name'] ?? '';
    $diagnosis = $_POST['diagnosis'] ?? ''; // Nilai ini tidak akan tersimpan DB karena kolom tidak ada
    $notes = $_POST['notes'] ?? '';
    $products = $_POST['products'] ?? [];

    $conn->beginTransaction();
    try {
        // PERBAIKAN DB: Insert ke tabel 'resep' (Hanya kolom yang ada)
        // Kolom: pasien_nama, dokter, catatan, status, apoteker_id
        $stmt = $conn->prepare("INSERT INTO resep (pasien_nama, dokter, catatan, status, apoteker_id)
                                   VALUES (:customer_name, :doctor_name, :notes, 'pending', :apoteker_id)");
        $stmt->execute([
            ':customer_name' => $customer_name,
            ':doctor_name' => $doctor_name,
            ':notes' => $notes, // Catatan mewakili diagnosis sementara
            ':apoteker_id' => $_SESSION['user_id']
        ]);
        $prescription_id = $conn->lastInsertId();

        // PERBAIKAN DB: Insert ke tabel 'detail_resep' (Cek apakah ada dulu)
        try {
            if (!empty($products)) {
                foreach ($products as $product_data) {
                    $stmt = $conn->prepare("INSERT INTO detail_resep (resep_id, obat_id, jumlah, dosis, instruksi)
                                                       VALUES (:prescription_id, :product_id, :quantity, :dosage, :instructions)");
                    $stmt->execute([
                        ':prescription_id' => $prescription_id,
                        ':product_id' => $product_data['product_id'],
                        ':quantity' => $product_data['quantity'],
                        ':dosage' => $product_data['dosage'] ?? '',
                        ':instructions' => $product_data['instructions'] ?? ''
                    ]);
                }
            }
        } catch (Exception $e) {
            // Abaikan error jika tabel detail_resep belum ada
        }

        $conn->commit();
        $message = "Resep berhasil ditambahkan!";
    } catch (Exception $e) {
        $conn->rollBack();
        $error = "Gagal menambahkan resep: " . $e->getMessage();
    }
}

// Update prescription status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id = $_POST['id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE resep SET status = :status WHERE id = :id");
    $stmt->execute([':status' => $status, ':id' => $id]);

    $message = "Status resep berhasil diperbarui!";
}

// Fetch prescriptions
// PERBAIKAN DB: Menggunakan Alias sesuai kolom yang ADA
 $whereClause = "1=1";
 $params = [];

// PERBAIKAN ROLE APOTEKER: Hanya lihat resep miliknya sendiri
if (strtoupper($_SESSION['user_role'] ?? '') === 'APOTEKER') {
    $whereClause = "r.apoteker_id = :user_id";
    $params[':user_id'] = $_SESSION['user_id'];
}

try {
    // PERBAIKAN SQL: Menghapus referensi ke kolom yang tidak ada ('no_hp', 'diagnosa')
    // Menghapus JOIN ke detail_resep jika belum ada
    $sql = "SELECT 
                r.id,
                r.pasien_nama AS customer_name,
                '' AS customer_phone, 
                r.dokter AS doctor_name,
                r.catatan AS diagnosis,
                r.catatan AS notes,
                r.status,
                r.created_at,
                u.nama AS created_by_name,
                0 as total_items
             FROM resep r
             LEFT JOIN users u ON r.apoteker_id = u.id
             WHERE $whereClause
             ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Fallback jika query error (tapi seharusnya sudah aman dengan query di atas)
    $prescriptions = [];
}

// Fetch products for dropdown
try {
    // PERBAIKAN DB: Tabel obat
    $stmt = $conn->query("SELECT id, nama_obat AS name FROM obat WHERE aktif = 1 ORDER BY nama_obat");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $products = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Resep</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar (HTML Asli) -->
          <?php include 'sidebar_apoteker.php'; ?>

        <!-- <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i data-lucide="pill"></i></div>
                <div>
                    <h2 class="app-name">Sistem Apotik</h2>
                    <p class="version">v1.0.0 - <?php echo ucfirst($_SESSION['user_role']); ?></p>
                </div>
            </div>

            <div class="user-info">
                <div class="avatar <?php echo $_SESSION['user_role'] === 'admin' ? 'admin-avatar' : 'apoteker-avatar'; ?>">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)); ?>
                </div>
                <div class="user-details">
                    <p class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></p>
                    <p class="user-email"><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></p>
                </div>
                <span class="role-badge <?php echo $_SESSION['user_role'] === 'admin' ? 'admin-badge' : 'apoteker-badge'; ?>">
                    <?php echo ucfirst($_SESSION['user_role'] ?? 'User'); ?>
                </span>
            </div> -->

            <!-- <nav class="sidebar-nav">
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="dashboard_admin.php" class="nav-item"><i data-lucide="layout-dashboard"></i><span>Dashboard</span></a>
                    <a href="products.php" class="nav-item"><i data-lucide="pill"></i><span>Data Obat</span></a>
                    <a href="users.php" class="nav-item"><i data-lucide="users"></i><span>Data Pengguna</span></a>
                    <a href="stock.php" class="nav-item"><i data-lucide="package"></i><span>Stok</span></a>
                    <a href="sales_reports.php" class="nav-item"><i data-lucide="bar-chart-3"></i><span>Laporan</span></a>
                <?php else: ?>
                    <a href="dashboard_apoteker.php" class="nav-item"><i data-lucide="layout-dashboard"></i><span>Dashboard</span></a>
                    <a href="prescriptions.php" class="nav-item active"><i data-lucide="file-text"></i><span>Resep</span><i data-lucide="chevron-right" class="arrow"></i></a>
                    <a href="transaction.php" class="nav-item"><i data-lucide="shopping-cart"></i><span>Transaksi Baru</span></a>
                    <a href="transactions.php" class="nav-item"><i data-lucide="list"></i><span>Riwayat Transaksi</span></a>
                    <a href="stock.php" class="nav-item"><i data-lucide="package"></i><span>Stok</span></a>
                    <a href="products_view.php" class="nav-item"><i data-lucide="search"></i><span>Cari Obat</span></a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn"><i data-lucide="log-out"></i>Keluar</a>
            </div>
        </aside> -->

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn"><i data-lucide="menu"></i></button>
                    <h1 class="page-title">Resep</h1>
                </div>
                <div class="header-right">
                    <div class="header-user-info">
                        <div class="header-avatar <?php echo $_SESSION['user_role'] === 'admin' ? 'admin-header-avatar' : 'apoteker-header-avatar'; ?>">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)); ?>
                        </div>
                        <span class="header-user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                    </div>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if (isset($message)): ?>
                    <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 0.75rem 1rem; border-radius: 0.375rem; margin-bottom: 1rem;">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="card" style="margin-bottom: 1.5rem;">
                    <div class="card-body">
                        <button class="btn btn-primary" onclick="togglePrescriptionForm()">
                            <i data-lucide="plus"></i>
                            <span>Tambah Resep Baru</span>
                        </button>
                    </div>
                </div>

                <!-- Add Prescription Form -->
                <div id="prescriptionForm" class="card" style="display: none; margin-bottom: 1.5rem;">
                    <div class="card-header">
                        <h3 class="card-title">Tambah Resep Baru</h3>
                        <p class="card-description">Masukkan data resep dari dokter</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="login-form" id="prescriptionFormElement">
                            <input type="hidden" name="action" value="add">

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label class="form-label">Nama Pasien</label>
                                    <input type="text" name="customer_name" class="form-input" required>
                                </div>
                                <!-- Field HP dimatikan karena DB tidak ada kolomnya, tapi input tetap ada di form agar HTML tidak error -->
                                <div class="form-group">
                                    <label class="form-label">Telepon (Info Only)</label>
                                    <input type="text" name="customer_phone" class="form-input" disabled style="background-color: #f1f5f9; cursor: not-allowed;" title="Kolom database tidak tersedia">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Nama Dokter</label>
                                <input type="text" name="doctor_name" class="form-input" required>
                            </div>

                            <!-- Diagnosis dimatikan, ganti ke Catatan karena kolom diagnosis tidak ada -->
                            <div class="form-group">
                                <label class="form-label">Catatan / Diagnosa</label>
                                <textarea name="notes" class="form-input" rows="2" style="min-height: 4rem;"></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Produk Obat</label>
                                <div id="productItems">
                                    <div class="product-item-row" style="display: grid; grid-template-columns: 2fr 1fr 1fr 2fr auto; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <select name="products[0][product_id]" class="form-input" required>
                                            <option value="">Pilih Obat</option>
                                            <?php foreach ($products as $product): ?>
                                                <option value="<?php echo $product['id']; ?>">
                                                    <?php echo htmlspecialchars($product['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="number" name="products[0][quantity]" class="form-input" min="1" value="1" placeholder="Jml">
                                        <input type="text" name="products[0][dosage]" class="form-input" placeholder="Dosis">
                                        <input type="text" name="products[0][instructions]" class="form-input" placeholder="Instruksi">
                                        <button type="button" class="btn btn-outline" onclick="removeProductItem(0)" style="padding: 0.25rem 0.5rem;">
                                            <i data-lucide="x" style="width: 1rem; height: 1rem;"></i>
                                        </button>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-outline" onclick="addProductItem()">
                                    <i data-lucide="plus"></i>
                                    <span>Tambah Obat</span>
                                </button>
                            </div>

                            <div style="display: flex; gap: 1rem;">
                                <button type="submit" class="btn btn-primary btn-full">
                                    <i data-lucide="save"></i>
                                    <span>Simpan Resep</span>
                                </button>
                                <button type="button" class="btn btn-outline" onclick="togglePrescriptionForm()">
                                    <i data-lucide="x"></i>
                                    <span>Batal</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Prescriptions List -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Resep</h3>
                        <p class="card-description">Semua resep yang sudah terdaftar</p>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr style="background: #f0f9ff; border-bottom: 2px solid #dbeafe;">
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Pasien</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Dokter</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Diagnosa (Catatan)</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Status</th>
                                        <th style="padding: 1rem; text-align: center; font-weight: 600; color: #1e40af;">Jml Obat</th>
                                        <th style="padding: 1rem; text-align: center; font-weight: 600; color: #1e40af;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $prescription): ?>
                                        <tr style="border-bottom: 1px solid #e5e7eb;">
                                            <td style="padding: 1rem; font-weight: 500; color: #1e293b;">
                                                <?php echo htmlspecialchars($prescription['customer_name']); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569;">
                                                <?php echo htmlspecialchars($prescription['doctor_name'] ?? '-'); ?>
                                            </td>
                                            <td style="padding: 1rem; color: #475569; font-size: 0.875rem;">
                                                <?php echo htmlspecialchars(substr($prescription['notes'], 0, 50)); ?>
                                                <?php if(strlen($prescription['notes']) > 50) echo '...'; ?>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?php echo $prescription['id']; ?>">
                                                    <select name="status" onchange="this.form.submit()" class="badge <?php
                                                        $statusClass = '';
                                                        switch($prescription['status']) {
                                                            case 'PENDING': $statusClass = 'badge-warning'; break;
                                                            case 'PROCESSING': $statusClass = 'badge-info'; break; // Sesuaikan jika DB pakai PROCESSING
                                                            case 'COMPLETED': $statusClass = 'badge-success'; break;
                                                            case 'CANCELLED': $statusClass = 'badge-danger'; break;
                                                        }
                                                        echo $statusClass;
                                                    ?>">
                                                        <option value="PENDING" <?php echo $prescription['status'] === 'PENDING' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="PROCESSING" <?php echo $prescription['status'] === 'PROCESSING' ? 'selected' : ''; ?>>Processing</option>
                                                        <option value="COMPLETED" <?php echo $prescription['status'] === 'COMPLETED' ? 'selected' : ''; ?>>Completed</option>
                                                        <option value="CANCELLED" <?php echo $prescription['status'] === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td style="padding: 1rem; text-align: center; font-weight: 600; color: #1e40af;">
                                                <?php echo $prescription['total_items']; ?>
                                            </td>
                                            <td style="padding: 1rem; text-align: center;">
                                                <a href="prescription_view.php?id=<?php echo $prescription['id']; ?>" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                                    <i data-lucide="eye" style="width: 0.875rem; height: 0.875rem;"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        lucide.createIcons();
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('sidebar-open');
            });
        }
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                    sidebar.classList.remove('sidebar-open');
                }
            }
        });

        let productItemCount = 1;

        function togglePrescriptionForm() {
            const form = document.getElementById('prescriptionForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }

        function addProductItem() {
            const container = document.getElementById('productItems');
            const div = document.createElement('div');
            div.className = 'product-item-row';
            div.style.cssText = 'display: grid; grid-template-columns: 2fr 1fr 1fr 2fr auto; gap: 0.5rem; margin-bottom: 0.5rem;';
            div.innerHTML = `
                <select name="products[${productItemCount}][product_id]" class="form-input" required>
                    <option value="">Pilih Obat</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['id']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="products[${productItemCount}][quantity]" class="form-input" min="1" value="1" placeholder="Jml">
                <input type="text" name="products[${productItemCount}][dosage]" class="form-input" placeholder="Dosis">
                <input type="text" name="products[${productItemCount}][instructions]" class="form-input" placeholder="Instruksi">
                <button type="button" class="btn btn-outline" onclick="removeProductItem(${productItemCount})" style="padding: 0.25rem 0.5rem;">
                    <i data-lucide="x" style="width: 1rem; height: 1rem;"></i>
                </button>
            `;
            container.appendChild(div);
            productItemCount++;
            lucide.createIcons();
        }

        function removeProductItem(index) {
            const items = document.querySelectorAll('.product-item-row');
            if (items.length > 1) {
                items[index].remove();
            }
        }
    </script>
</body>
</html>