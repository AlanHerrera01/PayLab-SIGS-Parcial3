CREATE DATABASE IF NOT EXISTS paylab CHARACTER SET utf8 COLLATE utf8_general_ci;
USE paylab;

CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(80) NOT NULL UNIQUE,
  name VARCHAR(140) NOT NULL,
  description VARCHAR(255) NULL
);

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT NOT NULL,
  permission_id INT NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(120) NOT NULL UNIQUE,
  full_name VARCHAR(180) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('ACTIVE', 'SUSPENDED', 'DISABLED') NOT NULL DEFAULT 'ACTIVE',
  employee_id INT NULL,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_roles (
  user_id INT NOT NULL,
  role_id INT NOT NULL,
  PRIMARY KEY (user_id, role_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  account_number VARCHAR(40) NOT NULL UNIQUE,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  balance_cents BIGINT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_account_id INT NULL,
  to_account_id INT NULL,
  merchant_name VARCHAR(180) NULL,
  type ENUM('TRANSFER', 'PAYMENT', 'REVERSAL', 'DEPOSIT') NOT NULL,
  amount_cents BIGINT NOT NULL,
  description VARCHAR(255) NULL,
  status ENUM('PENDING', 'COMPLETED', 'FAILED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (from_account_id) REFERENCES accounts(id) ON DELETE SET NULL,
  FOREIGN KEY (to_account_id) REFERENCES accounts(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS mfa_challenges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  challenge_text VARCHAR(255) NOT NULL,
  answer_hash VARCHAR(128) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  event_type VARCHAR(80) NOT NULL,
  ip_address VARCHAR(64) NULL,
  user_agent VARCHAR(255) NULL,
  message TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS api_keys (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  token_hash VARCHAR(128) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL,
  description VARCHAR(255) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(120) NOT NULL UNIQUE,
  full_name VARCHAR(180) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  status ENUM('ACTIVO', 'VACACIONES', 'BAJA') NOT NULL DEFAULT 'ACTIVO',
  vacation_end_date DATE NULL,
  offboarding_date DATE NULL,
  deletion_scheduled_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS policy_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NULL,
  previous_status ENUM('ACTIVO', 'VACACIONES', 'BAJA') NULL,
  new_status ENUM('ACTIVO', 'VACACIONES', 'BAJA') NOT NULL,
  reason VARCHAR(255) NULL,
  operation_result ENUM('PENDING', 'SUCCESS', 'FAILED') NOT NULL DEFAULT 'PENDING',
  operation_message TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
);

CREATE INDEX idx_users_status ON users(status);
CREATE INDEX idx_transactions_from ON transactions(from_account_id);
CREATE INDEX idx_transactions_to ON transactions(to_account_id);
CREATE INDEX idx_audit_logs_user ON audit_logs(user_id);
CREATE INDEX idx_employees_status ON employees(status);
CREATE INDEX idx_policy_events_employee_id ON policy_events(employee_id);

CREATE OR REPLACE VIEW ad_user_directory AS
SELECT
  u.id AS user_id,
  u.username,
  u.full_name,
  u.email,
  u.status AS platform_status,
  e.status AS employee_status,
  GROUP_CONCAT(r.code ORDER BY r.code SEPARATOR ',') AS role_codes,
  GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS role_names
FROM users u
LEFT JOIN employees e ON e.id = u.employee_id
LEFT JOIN user_roles ur ON ur.user_id = u.id
LEFT JOIN roles r ON r.id = ur.role_id
GROUP BY u.id, u.username, u.full_name, u.email, u.status, e.status;

CREATE OR REPLACE VIEW rbac_matrix AS
SELECT r.code AS role_code, r.name AS role_name, p.code AS permission_code, p.name AS permission_name
FROM roles r
INNER JOIN role_permissions rp ON rp.role_id = r.id
INNER JOIN permissions p ON p.id = rp.permission_id
ORDER BY r.code, p.code;

DROP TRIGGER IF EXISTS trg_employees_status_insert;
DROP TRIGGER IF EXISTS trg_employees_status_update;

DELIMITER $$

CREATE TRIGGER trg_employees_status_insert
AFTER INSERT ON employees
FOR EACH ROW
BEGIN
  UPDATE users
  SET employee_id = NEW.id,
      status = CASE
        WHEN NEW.status = 'ACTIVO' THEN 'ACTIVE'
        WHEN NEW.status = 'VACACIONES' THEN 'SUSPENDED'
        WHEN NEW.status = 'BAJA' THEN 'DISABLED'
      END
  WHERE username = NEW.username;
END$$

CREATE TRIGGER trg_employees_status_update
AFTER UPDATE ON employees
FOR EACH ROW
BEGIN
  UPDATE users
  SET status = CASE
        WHEN NEW.status = 'ACTIVO' THEN 'ACTIVE'
        WHEN NEW.status = 'VACACIONES' THEN 'SUSPENDED'
        WHEN NEW.status = 'BAJA' THEN 'DISABLED'
      END
  WHERE employee_id = NEW.id OR username = NEW.username;
END$$

DELIMITER ;
