CREATE DATABASE IF NOT EXISTS agenda_viva CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agenda_viva;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  reset_token VARCHAR(64) NULL,
  reset_expires_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE contacts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NULL,
  phone VARCHAR(30) NULL,
  is_supplier BOOLEAN NOT NULL DEFAULT FALSE,
  is_buyer BOOLEAN NOT NULL DEFAULT FALSE,
  newsletter_opt_in BOOLEAN NOT NULL DEFAULT FALSE,
  notes TEXT NULL,
  supplier_access_token VARCHAR(64) NULL,
  supplier_access_expires_at DATETIME NULL,
  supplier_access_generated_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_contacts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_contacts_roles (user_id, is_supplier, is_buyer)
);

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(80) NOT NULL,
  subcategory VARCHAR(80) NOT NULL,
  size VARCHAR(30) NOT NULL,
  condition_grade VARCHAR(40) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  entry_date DATE NOT NULL,
  origin VARCHAR(120) NOT NULL,
  image_url VARCHAR(255) NULL,
  owner_percentage DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  consignor_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  contact_id INT UNSIGNED NULL,
  status ENUM('Disponível','Vendido','Reservado') NOT NULL DEFAULT 'Disponível',
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_products_contact FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL,
  INDEX idx_products_date (user_id, entry_date),
  INDEX idx_products_status (user_id, status)
);

CREATE TABLE consignado_payouts (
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

CREATE TABLE automation_jobs (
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

CREATE TABLE user_integrations (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  newsletter_from_email VARCHAR(160) NULL,
  newsletter_smtp_mode ENUM('default','custom') NOT NULL DEFAULT 'custom',
  smtp_host VARCHAR(255) NULL,
  smtp_port SMALLINT UNSIGNED NOT NULL DEFAULT 587,
  smtp_username VARCHAR(255) NULL,
  smtp_password_encrypted TEXT NULL,
  smtp_encryption ENUM('tls','ssl') NOT NULL DEFAULT 'tls',
  whatsapp_phone_number_id VARCHAR(80) NULL,
  whatsapp_access_token_encrypted TEXT NULL,
  instagram_business_account_id VARCHAR(80) NULL,
  instagram_access_token_encrypted TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_integrations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
