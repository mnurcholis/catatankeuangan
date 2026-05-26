-- =============================================
-- Database: keuangan_keluarga
-- =============================================

CREATE DATABASE IF NOT EXISTS keuangan_keluarga
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE keuangan_keluarga;

-- Users
CREATE TABLE IF NOT EXISTS users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','member') DEFAULT 'member',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories
CREATE TABLE IF NOT EXISTS categories (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  type ENUM('income','expense') NOT NULL,
  icon VARCHAR(50) DEFAULT 'tag',
  is_global TINYINT(1) DEFAULT 1
);

-- Transactions
CREATE TABLE IF NOT EXISTS transactions (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  category_id INT NOT NULL,
  type ENUM('income','expense') NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  note TEXT,
  date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- Budgets
CREATE TABLE IF NOT EXISTS budgets (
  id         INT PRIMARY KEY AUTO_INCREMENT,
  user_id    INT           NOT NULL,
  label      VARCHAR(100)  DEFAULT NULL,
  amount     DECIMAL(15,2) NOT NULL,
  start_date DATE          NOT NULL,
  end_date   DATE          NOT NULL,
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- User Permissions
CREATE TABLE IF NOT EXISTS user_permissions (
  user_id    INT          NOT NULL,
  permission VARCHAR(100) NOT NULL,
  PRIMARY KEY (user_id, permission),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- Default Data
-- =============================================

-- Admin user: password = admin123
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@keluarga.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Default categories
INSERT INTO categories (name, type, icon, is_global) VALUES
('Gaji', 'income', 'briefcase', 1),
('Bonus', 'income', 'gift', 1),
('Investasi', 'income', 'trending-up', 1),
('Freelance', 'income', 'laptop', 1),
('Lain-lain Masuk', 'income', 'plus-circle', 1),
('Makanan & Minuman', 'expense', 'utensils', 1),
('Transportasi', 'expense', 'car', 1),
('Listrik & Air', 'expense', 'zap', 1),
('Internet & Telepon', 'expense', 'wifi', 1),
('Kesehatan', 'expense', 'heart', 1),
('Pendidikan', 'expense', 'book', 1),
('Hiburan', 'expense', 'tv', 1),
('Belanja', 'expense', 'shopping-bag', 1),
('Cicilan', 'expense', 'credit-card', 1),
('Tabungan', 'expense', 'piggy-bank', 1),
('Lain-lain Keluar', 'expense', 'minus-circle', 1);
