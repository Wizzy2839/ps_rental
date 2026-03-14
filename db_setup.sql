-- ============================================================
-- PS RENTAL SYSTEM - Database Setup
-- Jalankan file ini sekali untuk inisialisasi database
-- ============================================================

CREATE DATABASE IF NOT EXISTS ps_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ps_rental;

-- ========================
-- Tabel: users
-- ========================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
    is_active TINYINT(1) DEFAULT 1,
    exp INT NOT NULL DEFAULT 0 COMMENT 'Total EXP player dari transaksi selesai',
    rank_tier ENUM('Bronze','Silver','Gold','Platinum','Diamond') NOT NULL DEFAULT 'Bronze' COMMENT 'Tier rank otomatis berdasarkan EXP',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ========================
-- Tabel: ps_units
-- ========================
CREATE TABLE IF NOT EXISTS ps_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category ENUM('PS3', 'PS4', 'PS5', 'Stik', 'VR', 'Lainnya') NOT NULL,
    price_per_hour DECIMAL(10,2) NOT NULL DEFAULT 0,
    price_per_day DECIMAL(10,2) NOT NULL DEFAULT 0,
    fine_per_hour DECIMAL(10,2) NOT NULL DEFAULT 5000 COMMENT 'Denda per jam keterlambatan',
    status ENUM('available', 'rented', 'maintenance') NOT NULL DEFAULT 'available',
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ========================
-- Tabel: rentals
-- ========================
CREATE TABLE IF NOT EXISTS rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    unit_id INT NOT NULL,
    duration_type ENUM('hourly', 'daily') NOT NULL DEFAULT 'hourly',
    duration INT NOT NULL DEFAULT 1 COMMENT 'Jumlah jam atau hari',
    base_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
    fine_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
    start_time DATETIME DEFAULT NULL,
    end_time DATETIME DEFAULT NULL,
    actual_return_time DATETIME DEFAULT NULL,
    status ENUM('pending', 'active', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    admin_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES ps_units(id) ON DELETE CASCADE
);

-- ============================================================
-- DATA AWAL (SEED DATA)
-- ============================================================

-- Admin & Customer Demo
-- Password untuk semua akun: password123
INSERT INTO users (name, email, password, phone, role, exp, rank_tier) VALUES
('Admin Rental', 'admin@psrental.com', '$2y$10$YourHashHere', '081234567890', 'admin', 0, 'Bronze'),
('Budi Santoso', 'budi@email.com', '$2y$10$YourHashHere', '082345678901', 'customer', 0, 'Bronze'),
('Siti Rahayu', 'siti@email.com', '$2y$10$YourHashHere', '083456789012', 'customer', 0, 'Bronze');

-- Inventory PS Units
INSERT INTO ps_units (name, category, price_per_hour, price_per_day, fine_per_hour, status, description) VALUES
('PS5 Unit #1', 'PS5', 15000, 150000, 7500, 'available', 'PlayStation 5 Digital Edition, DualSense Controller'),
('PS5 Unit #2', 'PS5', 15000, 150000, 7500, 'available', 'PlayStation 5 Disc Edition, DualSense Controller'),
('PS4 Pro Unit #1', 'PS4', 10000, 100000, 5000, 'available', 'PlayStation 4 Pro 1TB, DualShock 4'),
('PS4 Pro Unit #2', 'PS4', 10000, 100000, 5000, 'available', 'PlayStation 4 Pro 1TB, DualShock 4'),
('PS4 Slim Unit #1', 'PS4', 8000, 80000, 4000, 'available', 'PlayStation 4 Slim 500GB'),
('PS3 Unit #1', 'PS3', 6000, 60000, 3000, 'available', 'PlayStation 3 Super Slim 250GB'),
('Stik PS5 #1', 'Stik', 5000, 50000, 2500, 'available', 'DualSense Extra Controller - Putih'),
('Stik PS4 #1', 'Stik', 4000, 40000, 2000, 'available', 'DualShock 4 Extra - Hitam'),
('Stik PS4 #2', 'Stik', 4000, 40000, 2000, 'available', 'DualShock 4 Extra - Merah');

-- ============================================================
-- MIGRATION: Gamification System (jalankan jika tabel users sudah ada)
-- ============================================================
-- ALTER TABLE users ADD COLUMN IF NOT EXISTS exp INT NOT NULL DEFAULT 0 COMMENT 'Total EXP player';
-- ALTER TABLE users ADD COLUMN IF NOT EXISTS rank_tier ENUM('Bronze','Silver','Gold','Platinum','Diamond') NOT NULL DEFAULT 'Bronze';
-- UPDATE users SET rank_tier = 'Bronze' WHERE rank_tier IS NULL;

-- ============================================================
-- F&B IN-SEAT ORDERING SYSTEM
-- ============================================================

-- Tabel: menus (Katalog F&B)
CREATE TABLE IF NOT EXISTS menus (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu       VARCHAR(100) NOT NULL,
    harga           DECIMAL(10,2) NOT NULL DEFAULT 0,
    kategori        ENUM('Minuman','Makanan','Snack','Lainnya') NOT NULL DEFAULT 'Lainnya',
    ketersediaan    ENUM('tersedia','habis') NOT NULL DEFAULT 'tersedia',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel: orders (Header pesanan F&B)
CREATE TABLE IF NOT EXISTS orders (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    rental_id   INT NOT NULL,
    total_harga DECIMAL(10,2) NOT NULL DEFAULT 0,
    status      ENUM('pending','delivered','paid','cancelled') NOT NULL DEFAULT 'pending',
    catatan     TEXT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (rental_id) REFERENCES rentals(id) ON DELETE CASCADE
);

-- Tabel: order_items (Rincian item pesanan F&B)
CREATE TABLE IF NOT EXISTS order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    menu_id      INT NOT NULL,
    nama_menu    VARCHAR(100) NOT NULL COMMENT 'Snapshot nama saat order',
    qty          INT NOT NULL DEFAULT 1,
    harga_satuan DECIMAL(10,2) NOT NULL,
    subtotal     DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id)  REFERENCES menus(id)  ON DELETE CASCADE
);

-- Seed data menus
INSERT INTO menus (nama_menu, harga, kategori, ketersediaan) VALUES
('Es Teh Manis',     4000,  'Minuman', 'tersedia'),
('Kopi Hitam',       6000,  'Minuman', 'tersedia'),
('Kopi Susu',        10000, 'Minuman', 'tersedia'),
('Air Mineral',      3000,  'Minuman', 'tersedia'),
('Jus Jeruk',        8000,  'Minuman', 'tersedia'),
('Indomie Goreng',   8000,  'Makanan', 'tersedia'),
('Indomie Rebus',    8000,  'Makanan', 'tersedia'),
('Nasi Goreng',      15000, 'Makanan', 'tersedia'),
('Roti Bakar Coklat',10000, 'Makanan', 'tersedia'),
('Cireng Bumbu',     7000,  'Snack',   'tersedia'),
('Keripik Singkong', 5000,  'Snack',   'tersedia'),
('Chitato',          5000,  'Snack',   'tersedia');

-- Migration (jalankan jika tabel sudah ada):
-- ALTER TABLE orders ADD COLUMN IF NOT EXISTS catatan TEXT DEFAULT NULL;