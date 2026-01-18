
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

// Handle transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart = $_POST['cart'] ?? [];
    $customer_name = $_POST['customer_name'] ?? '';
    $customer_phone = $_POST['customer_phone'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $paid_amount = $_POST['paid_amount'] ?? 0;
    $notes = $_POST['notes'] ?? '';

    if (!empty($cart)) {
        $conn->beginTransaction();
        try {
            $total = 0;
            $items_data = [];

            foreach ($cart as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];

                // PERBAIKAN DB: Select dari tabel 'obat' dengan Aliasing
                // nama_obat AS name, harga_jual AS price, stok AS stock
                $stmt = $conn->prepare("SELECT id, nama_obat AS name, harga_jual AS price, stok AS stock 
                                     FROM obat WHERE id = :id");
                $stmt->execute([':id' => $product_id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($product) {
                    $subtotal = $product['price'] * $quantity;
                    $total += $subtotal;

                    $items_data[] = [
                        'product_id' => $product_id,
                        'quantity' => $quantity,
                        'price' => $product['price'],
                        'subtotal' => $subtotal,
                        'name' => $product['name'] // Ambil nama untuk struk
                    ];

                    // PERBAIKAN DB: Update stok di tabel 'obat'
                    $new_stock = $product['stock'] - $quantity;
                    $stmt = $conn->prepare("UPDATE obat SET stok = :stok WHERE id = :id");
                    $stmt->execute([':stok' => $new_stock, ':id' => $product_id]);
                }
            }

            // Create sale record
            // PERBAIKAN DB: Insert ke tabel 'transaksi'
            // Catatan: Tabel transaksi DB Anda TIDAK punya kolom customer_name/phone.
            // Jadi kita hapus kolom tersebut dari INSERT agar tidak error.
            $final_total = $total;
            $change_amount = $paid_amount - $final_total;
            $no_transaksi = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);

            $stmt = $conn->prepare("INSERT INTO transaksi (no_transaksi, user_id, total, metode_pembayaran, bayar, kembalian, catatan)
                                         VALUES (:no_transaksi, :user_id, :total, :payment_method, :bayar, :kembalian, :notes)");
            $stmt->execute([
                ':no_transaksi' => $no_transaksi,
                ':user_id' => $_SESSION['user_id'],
                ':total' => $final_total,
                ':payment_method' => $payment_method,
                ':bayar' => $paid_amount,
                ':kembalian' => $change_amount,
                ':notes' => $notes
            ]);
            $sale_id = $conn->lastInsertId();

            // Create sale items
            // PERBAIKAN DB: Insert ke tabel 'detail_transaksi'
            // (transaksi_id, obat_id, quantity, harga, subtotal)
            foreach ($items_data as $item) {
                $stmt = $conn->prepare("INSERT INTO detail_transaksi (transaksi_id, obat_id, quantity, harga, subtotal)
                                               VALUES (:transaksi_id, :obat_id, :quantity, :harga, :subtotal)");
                $stmt->execute([
                    ':transaksi_id' => $sale_id,
                    ':obat_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':harga' => $item['price'],
                    ':subtotal' => $item['subtotal']
                ]);
            }

            // PERBAIKAN DB: Insert ke 'transaksi' (Log) DIHAPUS karena tabel 'transaksi' sudah di pakai di atas.
            // Jika ada tabel 'transaksi' terpisah untuk log, silakan aktifkan.

            $conn->commit();

            $success = "Transaksi berhasil!";
            $receipt = [
                'sale_id' => $sale_id,
                'no_transaksi' => $no_transaksi,
                'total' => $total,
                'paid' => $paid_amount,
                'change' => $change_amount,
                'items' => $items_data,
                'customer' => $customer_name,
                'date' => date('d/m/Y H:i')
            ];

        } catch (Exception $e) {
            $conn->rollBack();
            $error = "Transaksi gagal: " . $e->getMessage();
        }
    }
}

// Fetch products for cart
// PERBAIKAN DB: SELECT dari 'obat' dengan Aliasing
try {
    $stmt = $conn->query("SELECT id, nama_obat AS name, kode_obat AS code, harga_jual AS price, stok AS stock, satuan AS unit FROM obat WHERE aktif = 1 AND stok > 0 ORDER BY nama_obat");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $products = [];
}

// Fetch recent transactions (apoteker's)
// PERBAIKAN DB: SELECT dari 'transaksi'
try {
    $sql = "SELECT 
                t.id, 
                t.no_transaksi AS sale_id,
                t.total AS total_amount,
                t.metode_pembayaran AS payment_method,
                t.created_at,
                '' AS customer_name -- Placeholder karena kolom ini tidak ada di tabel transaksi
             FROM transaksi t
             WHERE t.user_id = :user_id
             ORDER BY t.created_at DESC LIMIT 10";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $recentTransactions = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Apotik - Transaksi Baru</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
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
            </div>

            <nav class="sidebar-nav">
                <a href="<?php echo $_SESSION['user_role'] === 'admin' ? 'dashboard_admin.php' : 'dashboard_apoteker.php'; ?>" class="nav-item">
                    <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
                </a>
                <a href="prescriptions.php" class="nav-item">
                    <i data-lucide="file-text"></i><span>Resep</span>
                </a>
                <a href="transactions.php" class="nav-item">
                    <i data-lucide="list"></i><span>Riwayat Transaksi</span>
                </a>
                <a href="stock.php" class="nav-item">
                    <i data-lucide="package"></i><span>Stok</span>
                </a>
                <a href="products_view.php" class="nav-item">
                    <i data-lucide="search"></i><span>Cari Obat</span>
                </a>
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
                    <h1 class="page-title">Transaksi Baru</h1>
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
                <?php if (isset($success)): ?>
                    <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 1rem; border-radius: 0.375rem; margin-bottom: 1.5rem;">
                        <?php echo htmlspecialchars($success); ?>
                        <br><br>
                        <button class="btn btn-primary" onclick="printReceipt()">Cetak Struk</button>
                        <a href="transactions.php" class="btn btn-outline">
                            <i data-lucide="arrow-left"></i>
                            <span>Kembali</span>
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div style="background: #fee2e2; border: 1px solid #fca5a5; color: #dc2626; padding: 1rem; border-radius: 0.375rem; margin-bottom: 1.5rem;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
                    <!-- Left: Cart -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Keranjang Belanja</h3>
                            <p class="card-description">Pilih obat dan masukkan ke keranjang</p>
                        </div>
                        <div class="card-body">
                            <div style="max-height: 20rem; overflow-y: auto;">
                                <?php foreach ($products as $product): ?>
                                    <div class="product-cart-item">
                                        <div class="cart-product-info">
                                            <p class="cart-product-name"><?php echo htmlspecialchars($product['name']); ?></p>
                                            <p class="cart-product-code"><?php echo htmlspecialchars($product['code']); ?></p>
                                            <p class="cart-product-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></p>
                                            <p class="cart-product-stock">Stok: <?php echo $product['stock']; ?> <?php echo htmlspecialchars($product['unit']); ?></p>
                                        </div>
                                        <button class="btn btn-outline cart-add-btn" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['stock']; ?>)">
                                            <i data-lucide="plus"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Checkout Form -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Formulir Pembayaran</h3>
                            <p class="card-description">Masukkan data pembayaran</p>
                        </div>
                        <div class="card-body">
                            <form id="checkoutForm" method="POST">
                                <input type="hidden" name="cart" id="cartInput">

                                <div class="form-group">
                                    <label class="form-label">Nama Pelanggan</label>
                                    <input type="text" name="customer_name" class="form-input" placeholder="Nama pelanggan">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Telepon</label>
                                    <input type="text" name="customer_phone" class="form-input" placeholder="08xxxxxxxxxx">
                                </div>

                                <div class="cart-summary" style="background: #f0f9ff; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                        <span>Total Belanja:</span>
                                        <span id="cartTotal" style="font-weight: 600; color: #1e40af;">Rp 0</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span>Jumlah Item:</span>
                                        <span id="cartCount" style="font-weight: 600;">0</span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Metode Pembayaran</label>
                                    <select name="payment_method" class="form-input">
                                        <option value="TUNAI">Tunai</option>
                                        <option value="DEBIT">Debit/Kartu</option>
                                        <option value="TRANSFER">Transfer</option>
                                        <option value="E-WALLET">E-Wallet</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Uang Diterima</label>
                                    <input type="number" name="paid_amount" class="form-input" id="paidAmount" placeholder="Rp 0" min="0" step="0.01">
                                </div>

                                <div style="background: #dcfce7; padding: 0.75rem; border-radius: 0.375rem; margin-bottom: 1rem; text-align: center;">
                                    <span>Kembalian: </span>
                                    <span id="changeAmount" style="font-weight: 600; color: #166534; font-size: 1.125rem;">Rp 0</span>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Catatan</label>
                                    <textarea name="notes" class="form-input" rows="2" placeholder="Catatan tambahan..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary btn-full">
                                    <i data-lucide="shopping-cart"></i>
                                    <span>Proses Pembayaran</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="card" style="margin-top: 1.5rem;">
                    <div class="card-header">
                        <h3 class="card-title">Transaksi Terbaru</h3>
                        <p class="card-description">10 transaksi terakhir Anda</p>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr style="background: #f0f9ff; border-bottom: 2px solid #dbeafe;">
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">ID</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Pelanggan</th>
                                        <th style="padding: 1rem; text-align: right; font-weight: 600; color: #1e40af;">Total</th>
                                        <th style="padding: 1rem; text-align: left; font-weight: 600; color: #1e40af;">Metode</th>
                                        <th style="padding: 1rem; text-align: center; font-weight: 600; color: #1e40af;">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentTransactions as $trans): ?>
                                        <tr style="border-bottom: 1px solid #e5e7eb;">
                                            <td style="padding: 1rem;">#<?php echo $trans['sale_id']; ?></td>
                                            <td style="padding: 1rem;"><?php echo htmlspecialchars($trans['customer_name'] ?? '-'); ?></td>
                                            <td style="padding: 1rem; text-align: right; font-weight: 600; color: #1e40af;">Rp <?php echo number_format($trans['total_amount'], 0, ',', '.'); ?></td>
                                            <td style="padding: 1rem; text-transform: capitalize;"><?php echo $trans['payment_method']; ?></td>
                                            <td style="padding: 1rem; font-size: 0.875rem; color: #6b7280;"><?php echo date('d/m/Y H:i', strtotime($trans['created_at'])); ?></td>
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

        let cart = [];

        function addToCart(productId, name, price, stock) {
            const existingItem = cart.find(item => item.product_id === productId);

            if (existingItem) {
                if (existingItem.quantity < stock) {
                    existingItem.quantity++;
                } else {
                    alert('Stok tidak mencukup!');
                    return;
                }
            } else {
                cart.push({
                    product_id: productId,
                    name: name,
                    price: price,
                    quantity: 1,
                    stock: stock
                });
            }

            updateCartUI();
        }

        function removeFromCart(productId) {
            cart = cart.filter(item => item.product_id !== productId);
            updateCartUI();
        }

        function updateCartUI() {
            const cartInput = document.getElementById('cartInput');
            const cartTotal = document.getElementById('cartTotal');
            const cartCount = document.getElementById('cartCount');

            cartInput.value = JSON.stringify(cart);

            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const count = cart.reduce((sum, item) => sum + item.quantity, 0);

            cartTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
            cartCount.textContent = count;
        }

        // Calculate change
        const paidAmount = document.getElementById('paidAmount');
        paidAmount.addEventListener('input', function() {
            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const paid = parseFloat(this.value) || 0;
            const change = paid - total;

            document.getElementById('changeAmount').textContent = 'Rp ' + (change >= 0 ? change.toLocaleString('id-ID') : 0);
        });

        <?php if (isset($receipt)): ?>
        const receiptData = <?php echo json_encode($receipt); ?>;

        function printReceipt() {
            const printContent = `
                <div style="font-family: monospace; max-width: 300px; margin: 0 auto; padding: 1rem; border: 1px solid #000;">
                    <div style="text-align: center; margin-bottom: 1rem; border-bottom: 1px solid #000; padding-bottom: 1rem;">
                        <h2 style="margin: 0;">SISTEM APOTIK</h2>
                        <p style="margin: 0.25rem 0;">Jl. Contoh No. 123</p>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <p><strong>No. Transaksi:</strong> #${receiptData.no_transaksi}</p>
                        <p><strong>Tanggal:</strong> ${receiptData.date}</p>
                        <p><strong>Pelanggan:</strong> ${receiptData.customer || 'Umum'}</p>
                    </div>
                    <div style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 1rem 0; margin-bottom: 1rem;">
                        ${receiptData.items.map(item => `
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>${item.name} x${item.quantity}</span>
                                <span>Rp ${(item.price * item.quantity).toLocaleString('id-ID')}</span>
                            </div>
                        `).join('')}
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span><strong>Total:</strong></span>
                            <span>Rp ${receiptData.total.toLocaleString('id-ID')}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span><strong>Bayar:</strong></span>
                            <span>Rp ${receiptData.paid.toLocaleString('id-ID')}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.125rem;">
                            <span>Kembalian:</span>
                            <span>Rp ${receiptData.change.toLocaleString('id-ID')}</span>
                        </div>
                    </div>
                    <div style="text-align: center; margin-top: 1rem; border-top: 1px solid #000; padding-top: 0.5rem;">
                        <p style="margin: 0;">Terima Kasih!</p>
                    </div>
                </div>
            `;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(printContent);
            printWindow.document.close();
            printWindow.print();
        }
        <?php endif; ?>
    </script>
</body>
</html>
```