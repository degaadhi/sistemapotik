# 🏥 Sistem Apotik - Panduan Lengkap

Sistem manajemen apotik dengan dashboard yang berbeda untuk Admin dan Apoteker sesuai dengan tugas masing-masing.

## 📋 Daftar File

### Setup & Core
- `setup.php` - Setup database awal (jalankan sekali)
- `update_database.php` - Update database untuk fitur baru (jalankan sekali)
- `login.php` - Halaman login dengan redirect ke dashboard berdasarkan role
- `logout.php` - Logout dari sistem

### CSS
- `login.css` - Styling halaman login
- `dashboard.css` - Styling dashboard (admin & apoteker)

### Admin Files
- `dashboard_admin.php` - Dashboard khusus untuk admin
- `products.php` - Manajemen data obat (CRUD)
- `users.php` - Manajemen data pengguna (CRUD)
- `stock.php` - Manajemen stok (bisa diakses admin & apoteker)

### Apoteker Files
- `dashboard_apoteker.php` - Dashboard khusus untuk apoteker
- `prescriptions.php` - Pemeriksaan & kelola resep
- `transactions.php` - Transaksi penjualan
- `stock.php` - Manajemen stok (bisa diakses admin & apoteker)

---

## 🚀 Cara Instalasi

### Langkah 1: Setup Database Awal

Jalankan file `setup.php` pertama kali untuk membuat database dan tabel dasar:

```
http://localhost/sistem-apotik/setup.php
```

File ini akan membuat:
- Database `apotik_db`
- Tabel: `users`, `products`, `sales`, `sale_items`
- User admin dan apoteker default

**Kredensial Default:**
- Admin: admin@apotik.com / admin123
- Apoteker: apoteker@apotik.com / apotek123

### Langkah 2: Update Database untuk Fitur Baru

Jalankan file `update_database.php` untuk menambahkan tabel baru:

```
http://localhost/sistem-apotik/update_database.php
```

File ini akan membuat tabel tambahan:
- `prescriptions` - Data resep
- `prescription_items` - Detail obat dalam resep
- `transactions` - Data transaksi penjualan
- `stock_adjustments` - Log perubahan stok
- Kolom tambahan untuk tabel yang sudah ada

### Langkah 3: Login

Buka halaman login:

```
http://localhost/sistem-apotik/login.php
```

Masukkan kredensial sesuai dengan role Anda.

---

## 👨‍💼 Dashboard Admin

Setelah login sebagai admin, akan otomatis redirect ke `dashboard_admin.php`.

### Fitur Utama Admin:

1. **Statistik Utama:**
   - Total produk obat
   - Total pengguna aktif
   - Total penjualan bulan ini
   - Jumlah resep pending

2. **Menu Navigasi:**
   - Dashboard - Ringkasan sistem
   - Data Obat - CRUD produk obat
   - Data Pengguna - CRUD user
   - Manajemen Stok - Monitoring & update stok
   - Laporan Penjualan - Melihat laporan
   - Data Resep - Melihat semua resep
   - Pengaturan - Konfigurasi sistem

3. **Aksi Cepat:**
   - Tambah obat baru
   - Tambah user baru
   - Update stok
   - Lihat resep

### Tugas Admin:
- ✅ Mengatur data obat (tambah, edit, hapus)
- ✅ Mengatur data pengguna (tambah, edit, hapus)
- ✅ Melihat dan memantau stok
- ✅ Melihat laporan penjualan
- ✅ Mengelola user

---

## 👨‍⚕️ Dashboard Apoteker

Setelah login sebagai apoteker, akan otomatis redirect ke `dashboard_apoteker.php`.

### Fitur Utama Apoteker:

1. **Statistik Utama:**
   - Transaksi hari ini
   - Pendapatan bulan ini
   - Resep pending
   - Stok rendah

2. **Menu Navigasi:**
   - Dashboard - Ringkasan aktivitas
   - Resep - Pemeriksaan & kelola resep
   - Transaksi Baru - Form transaksi penjualan
   - Riwayat Transaksi - Melihat transaksi yang sudah dilakukan
   - Stok - Update stok obat
   - Cari Obat - Pencarian obat

3. **Aksi Cepat:**
   - Transaksi baru
   - Lihat semua resep
   - Update stok
   - Cari obat

### Tugas Apoteker:
- ✅ Memeriksa resep dari dokter
- ✅ Melakukan transaksi penjualan
- ✅ Mengatur stok obat
- ✅ Membuat nota/struk penjualan

---

## 📊 Flowchart Sistem

### Flow Login:
```
login.php
    ↓
Cek Role User
    ↓
    ├─ admin → dashboard_admin.php
    │
    └─ apoteker → dashboard_apoteker.php
```

### Flow Admin:
```
dashboard_admin.php
    ↓
Data Obat (products.php) → CRUD Obat
    ↓
Data Pengguna (users.php) → CRUD User
    ↓
Manajemen Stok (stock.php) → Monitor & Update Stok
    ↓
Laporan → Melihat Data Penjualan
```

### Flow Apoteker:
```
dashboard_apoteker.php
    ↓
Resep (prescriptions.php) → Pemeriksaan Resep
    ↓
Transaksi Baru → Proses Penjualan
    ↓
Update Stok → Kurangi Stok
    ↓
Cetak Struk
```

---

## 💾 Struktur Database

### Tabel Utama:

1. **users** - Data pengguna
   - id, email, name, password, role (admin/apoteker), is_active

2. **products** - Data obat
   - id, name, code, description, price, stock, min_stock, unit, category, expiry_date, manufacturer, is_active

3. **sales** - Data penjualan
   - id, total, discount, final_total, status, user_id, customer_name, customer_phone

4. **sale_items** - Detail penjualan
   - id, sale_id, product_id, quantity, price, subtotal

### Tabel Tambahan:

5. **prescriptions** - Data resep
   - id, customer_name, customer_phone, doctor_name, diagnosis, notes, status, created_by

6. **prescription_items** - Detail obat dalam resep
   - id, prescription_id, product_id, quantity, dosage, instructions

7. **transactions** - Data transaksi pembayaran
   - id, sale_id, customer_name, customer_phone, total_amount, paid_amount, change_amount, payment_method, notes, processed_by

8. **stock_adjustments** - Log perubahan stok
   - id, product_id, previous_stock, new_stock, adjustment_type (in/out/adjustment), quantity, reason, adjusted_by

---

## 🔐 Akses Berdasarkan Role

### Admin Akses:
- ✅ Dashboard Admin
- ✅ Data Obat (CRUD)
- ✅ Data Pengguna (CRUD)
- ✅ Manajemen Stok
- ✅ Laporan Penjualan
- ✅ Data Resep (Lihat semua)
- ✅ Pengaturan

### Apoteker Akses:
- ✅ Dashboard Apoteker
- ✅ Resep (Pemeriksaan & Kelola)
- ✅ Transaksi Baru
- ✅ Riwayat Transaksi
- ✅ Stok (Update saja)
- ✅ Cari Obat (View saja)

---

## 🎯 Fitur Spesifik per Role

### Admin - Manajemen Data Obat:
- ✅ Tambah obat baru
- ✅ Edit obat yang sudah ada
- ✅ Hapus (soft delete) obat
- ✅ Melihat stok obat
- ✅ Mengatur minimal stok

### Admin - Manajemen Pengguna:
- ✅ Tambah user baru (admin/apoteker)
- ✅ Edit user yang sudah ada
- ✅ Nonaktifkan user
- ✅ Melihat semua user

### Admin - Laporan:
- ✅ Melihat laporan penjualan
- ✅ Filter berdasarkan tanggal
- ✅ Total pendapatan

### Apoteker - Resep:
- ✅ Tambah resep baru
- ✅ Update status resep (pending → processing → completed)
- ✅ Lihat detail resep
- ✅ Masukkan obat-obat dalam resep

### Apoteker - Transaksi Penjualan:
- ✅ Pilih obat dari list
- ✅ Masukkan ke keranjang
- ✅ Input data pelanggan
- ✅ Pilih metode pembayaran
- ✅ Hitung kembalian
- ✅ Kurangi stok otomatis
- ✅ Cetak struk

### Apoteker - Update Stok:
- ✅ Update stok produk
- ✅ Log semua perubahan
- ✅ Tambah alasan perubahan
- ✅ Melihat riwayat perubahan

---

## 📝 Cara Penggunaan

### 1. Login sebagai Admin
```
Email: admin@apotik.com
Password: admin123
```

Akan redirect ke `dashboard_admin.php`

### 2. Login sebagai Apoteker
```
Email: apoteker@apotik.com
Password: apotek123
```

Akan redirect ke `dashboard_apoteker.php`

### 3. Menambah Obat (Admin)
1. Buka `products.php`
2. Klik "Tambah Obat Baru"
3. Isi data obat (nama, kode, harga, stok, dll)
4. Klik "Simpan"

### 4. Menambah User (Admin)
1. Buka `users.php`
2. Klik "Tambah User Baru"
3. Pilih role (admin/apoteker)
4. Masukkan data user
5. Klik "Simpan"

### 5. Membuat Transaksi Penjualan (Apoteker)
1. Buka `transactions.php`
2. Pilih obat yang ingin dijual
3. Klik tombol "plus" untuk masukkan ke keranjang
4. Isi data pelanggan
5. Pilih metode pembayaran
6. Masukkan uang yang dibayar
7. Klik "Proses Pembayaran"
8. Stok akan berkurang otomatis
9. Cetak struk jika diperlukan

### 6. Memproses Resep (Apoteker)
1. Buka `prescriptions.php`
2. Klik "Tambah Resep Baru"
3. Masukkan data pasien dan dokter
4. Tambahkan obat-obat yang diresep
5. Klik "Simpan Resep"
6. Update status dari pending → processing → completed

---

## ⚙️ Konfigurasi

### Database Config:
Di semua file PHP, sesuaikan konfigurasi database:

```php
$host = 'localhost';      // Server database
$dbname = 'apotik_db';   // Nama database
$username = 'root';       // Username MySQL
$password = '';           // Password MySQL
```

---

## 📱 Responsive Design

Semua halaman sudah responsive dan dapat diakses:
- ✅ Desktop (> 768px)
- ✅ Tablet (≤ 768px)
- ✅ Mobile (≤ 480px)

---

## 🎨 Warna & Tema

### Admin:
- Primary: Purple (#8b5cf6 → #6d28d9)
- Background: Blue gradient (#eff6ff → #ffffff → #e0f2fe)

### Apoteker:
- Primary: Green (#10b981 → #059669)
- Background: Green gradient (#dcfce7 → #bbf7d0 → #86efac)

---

## 🔄 Flowchart Lengkap

```
┌─────────────────────────────────────┐
│            LOGIN.PHP              │
└─────────────────────────────────────┘
                    ↓
         ┌──────────────┐
         │  Cek Role    │
         └──────────────┘
                    ↓
        ┌───────────┬────────────┐
        │           │             │
        ↓           ↓             ↓
    Admin    Apoteker        Error
        ↓           ↓
    ┌──────────┐   ┌───────────┐
    │ DASHBOARD │   │ DASHBOARD │
    │  ADMIN   │   │ APOTEKER  │
    └──────────┘   └───────────┘
        ↓               ↓
    ┌───────────────────┐
    │   Menu Navigasi   │
    └───────────────────┘
        ↓        ↓         ↓
    ┌────┬─────┬─────────┐
    ↓    ↓     ↓         ↓
 DATA RESEP   DATA    DATA    DATA
 OBAT       PENJUALAN PENGGUNA
 (ADMIN) (APOTEKER) (ADMIN)
```

---

## 📞 Support

Jika ada masalah:
1. Pastikan database sudah di-setup (setup.php)
2. Pastikan database sudah di-update (update_database.php)
3. Cek konfigurasi database di semua file PHP
4. Cek error log PHP jika ada error
5. Clear cache browser

---

## ✅ Checklist Sebelum Menggunakan

- [ ] Jalankan setup.php
- [ ] Jalankan update_database.php
- [ ] Cek konfigurasi database
- [ ] Login sebagai admin
- [ ] Login sebagai apoteker
- [ ] Test fitur admin
- [ ] Test fitur apoteker
- [ ] Test responsive di mobile

---

**Selamat menggunakan Sistem Apotik! 🎉**
