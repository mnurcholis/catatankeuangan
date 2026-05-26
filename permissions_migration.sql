-- Jalankan ini jika database sudah ada (existing database)
-- Jika pakai database.sql baru, file ini tidak perlu dijalankan

USE keuangan_keluarga;

CREATE TABLE IF NOT EXISTS user_permissions (
  user_id    INT         NOT NULL,
  permission VARCHAR(100) NOT NULL,
  PRIMARY KEY (user_id, permission),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Beri semua permission ke user admin yang sudah ada
-- (admin otomatis punya semua permission via role check, tapi insert untuk referensi)
INSERT IGNORE INTO user_permissions (user_id, permission)
SELECT u.id, p.perm FROM users u
CROSS JOIN (
  SELECT 'transactions.view'   AS perm UNION ALL
  SELECT 'transactions.create' UNION ALL
  SELECT 'transactions.edit'   UNION ALL
  SELECT 'transactions.delete' UNION ALL
  SELECT 'categories.view'     UNION ALL
  SELECT 'budgets.view'        UNION ALL
  SELECT 'budgets.manage'      UNION ALL
  SELECT 'reports.view'
) p
WHERE u.role = 'member';
