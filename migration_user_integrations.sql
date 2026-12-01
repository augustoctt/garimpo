CREATE TABLE IF NOT EXISTS user_integrations (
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
