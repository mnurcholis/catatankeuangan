-- =============================================
-- Migrasi: Ubah budgets ke model batas total + rentang tanggal
-- Jalankan di phpMyAdmin atau terminal MySQL
-- =============================================

DROP TABLE IF EXISTS budgets;

CREATE TABLE budgets (
  id         INT PRIMARY KEY AUTO_INCREMENT,
  user_id    INT           NOT NULL,
  label      VARCHAR(100)  DEFAULT NULL,
  amount     DECIMAL(15,2) NOT NULL,
  start_date DATE          NOT NULL,
  end_date   DATE          NOT NULL,
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
