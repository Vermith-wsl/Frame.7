CREATE DATABASE IF NOT EXISTS frame07_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE frame07_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS booking_addons;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS addons;
DROP TABLE IF EXISTS studios;
DROP TABLE IF EXISTS branches;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel users (admin & customer)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel branches (cabang kota)
CREATE TABLE branches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  city VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  address TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
);

-- 3. Tabel studios (tema booth Y2K di tiap cabang)
CREATE TABLE studios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  branch_id INT NOT NULL,
  code VARCHAR(30) NOT NULL,
  theme_name VARCHAR(120) NOT NULL,
  y2k_style VARCHAR(120) NOT NULL,
  price_per_session INT NOT NULL,
  capacity INT NOT NULL DEFAULT 4,
  slot_duration_mins INT NOT NULL DEFAULT 20,
  CONSTRAINT fk_studios_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
);

-- 4. Tabel addons (item tambahan transaksi)
CREATE TABLE addons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  category ENUM('print', 'frame', 'props', 'digital') NOT NULL,
  price INT NOT NULL,
  stock INT NOT NULL DEFAULT 50
);

-- 5. Tabel bookings (transaksi header + LDR Surprise Gift + siklus status)
CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_code VARCHAR(30) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  studio_id INT NOT NULL,
  booking_date DATE NOT NULL,
  slot_time TIME NOT NULL,
  is_ldr_gift TINYINT(1) NOT NULL DEFAULT 0,
  recipient_name VARCHAR(120) DEFAULT NULL,
  recipient_phone VARCHAR(30) DEFAULT NULL,
  surprise_message TEXT DEFAULT NULL,
  studio_price INT NOT NULL,
  addons_total INT NOT NULL DEFAULT 0,
  grand_total INT NOT NULL,
  payment_proof VARCHAR(255) DEFAULT NULL,
  status ENUM(
    'pending_payment',
    'waiting_verification',
    'confirmed',
    'checked_in',
    'completed',
    'rejected',
    'cancelled'
  ) NOT NULL DEFAULT 'pending_payment',
  photo_gallery_url TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_bookings_studio FOREIGN KEY (studio_id) REFERENCES studios(id),
  INDEX idx_slot_check (studio_id, booking_date, slot_time, status)
);

-- 6. Tabel booking_addons (transaksi detail add-on per booking)
CREATE TABLE booking_addons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  addon_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  unit_price INT NOT NULL,
  subtotal INT NOT NULL,
  CONSTRAINT fk_ba_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_ba_addon FOREIGN KEY (addon_id) REFERENCES addons(id)
);

-- Seed Users (password demo untuk semua akun: password123)
INSERT INTO users (name, email, phone, password_hash, role) VALUES
('Admin FRAME.07', 'admin@frame07.id', '081200070707', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Daffa Customer', 'daffa@frame07.id', '081234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

-- Seed Branches (termasuk Jepara sesuai referensi visual)
INSERT INTO branches (city, name, address, is_active) VALUES
('Jepara', 'FRAME.07 Jepara Kartini', 'Jl. R.A. Kartini No. 7, Jepara', 1),
('Semarang', 'FRAME.07 Semarang Simpang', 'Jl. Pandanaran No. 27, Semarang', 1),
('Yogyakarta', 'FRAME.07 Jogja Kotabaru', 'Jl. Suroto No. 17, Yogyakarta', 1),
('Bandung', 'FRAME.07 Bandung Dago', 'Jl. Ir. H. Juanda No. 107, Bandung', 1),
('Jakarta', 'FRAME.07 JKT Kemang', 'Jl. Kemang Raya No. 77, Jakarta Selatan', 1);

-- Seed Studios (Tema Booth Y2K)
INSERT INTO studios (branch_id, code, theme_name, y2k_style, price_per_session, capacity, slot_duration_mins) VALUES
(1, 'JPR-01', 'Chrome & Retro Boombox', 'Silver Metallic, Convex Mirror & Boombox 00s', 65000, 4, 20),
(1, 'JPR-02', 'Crimson Poster Room', 'Steel Grey, Retro TV & Crimson Props', 70000, 4, 20),
(2, 'SMG-01', 'Matrix Velvet 2001', 'Matte Black & Laser Crimson', 70000, 4, 20),
(3, 'JOG-01', 'Retro Digicam 00s', 'CCD Flash & Poster Wall', 60000, 3, 20),
(4, 'BDG-01', 'Millennium Glitch', 'Brushed Steel & Neon Crimson', 75000, 4, 20),
(5, 'JKT-01', 'Starlight VIP 2002', 'Chrome Mirror & Retro Lounge', 85000, 6, 20);

-- Seed Addons
INSERT INTO addons (name, category, price, stock) VALUES
('Cetak Ekstra 2R (2 Strips)', 'print', 20000, 200),
('Frame Akrilik Silver Y2K', 'frame', 35000, 100),
('Properti Y2K (Kacamata Visor & Retro Mic)', 'props', 15000, 150),
('All Raw Softfile + GIF Loop', 'digital', 30000, 999);