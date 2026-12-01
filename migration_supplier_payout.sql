-- Consignado supplier portal and payout workflow.
-- Run once after migration_brecho.sql / database.sql.
USE agenda_viva;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE contacts ADD COLUMN supplier_access_token VARCHAR(64) NULL AFTER notes',
    'SELECT 1'
  )
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'contacts'
    AND column_name = 'supplier_access_token'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE contacts ADD COLUMN supplier_access_expires_at DATETIME NULL AFTER supplier_access_token',
    'SELECT 1'
  )
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'contacts'
    AND column_name = 'supplier_access_expires_at'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE contacts ADD COLUMN supplier_access_generated_at DATETIME NULL AFTER supplier_access_expires_at',
    'SELECT 1'
  )
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'contacts'
    AND column_name = 'supplier_access_generated_at'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS consignado_payouts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  contact_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','initiated','paid','confirmed','disputed') NOT NULL DEFAULT 'pending',
  payment_method VARCHAR(80) NULL,
  receipt_path VARCHAR(255) NULL,
  invoice_path VARCHAR(255) NULL,
  owner_confirmed_at DATETIME NULL,
  owner_confirmed_by INT UNSIGNED NULL,
  supplier_confirmed_at DATETIME NULL,
  initiated_at DATETIME NULL,
  paid_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_payout_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_payout_contact FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_payout_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_payout_owner FOREIGN KEY (owner_confirmed_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT uq_payout_product UNIQUE (user_id, product_id),
  INDEX idx_payout_status (user_id, status),
  INDEX idx_payout_supplier (contact_id, status)
);

CREATE TABLE IF NOT EXISTS automation_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  channel ENUM('whatsapp','instagram') NOT NULL,
  action ENUM('send','publish') NOT NULL,
  payload JSON NOT NULL,
  status ENUM('draft','scheduled','processing','sent','published','failed','cancelled') NOT NULL DEFAULT 'draft',
  scheduled_for DATETIME NULL,
  result TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_automation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_automation_due (user_id,status,scheduled_for)
);
