USE agenda_viva;
CREATE TABLE IF NOT EXISTS contacts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NULL,
  phone VARCHAR(30) NULL,
  is_supplier BOOLEAN NOT NULL DEFAULT FALSE,
  is_buyer BOOLEAN NOT NULL DEFAULT FALSE,
  newsletter_opt_in BOOLEAN NOT NULL DEFAULT FALSE,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_contacts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
ALTER TABLE contacts ADD COLUMN IF NOT EXISTS newsletter_opt_in BOOLEAN NOT NULL DEFAULT FALSE AFTER is_buyer;
CREATE TABLE IF NOT EXISTS products (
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
ALTER TABLE products ADD COLUMN IF NOT EXISTS image_url VARCHAR(255) NULL AFTER origin;
ALTER TABLE products ADD COLUMN IF NOT EXISTS owner_percentage DECIMAL(5,2) NOT NULL DEFAULT 100.00 AFTER image_url;
ALTER TABLE products ADD COLUMN IF NOT EXISTS consignor_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER owner_percentage;