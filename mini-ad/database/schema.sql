CREATE DATABASE IF NOT EXISTS mini_ad_rrhh;
USE mini_ad_rrhh;

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(120) NOT NULL UNIQUE,
  full_name VARCHAR(180) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  paylab_user_id INT NULL UNIQUE,
  role ENUM('SUPERADMIN', 'ADMIN', 'DESARROLLADOR', 'USUARIO') NOT NULL DEFAULT 'USUARIO',
  status ENUM('ACTIVO', 'VACACIONES', 'BAJA') NOT NULL DEFAULT 'ACTIVO',
  vacation_end_date DATE NULL,
  offboarding_date DATE NULL,
  deletion_scheduled_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (paylab_user_id) REFERENCES paylab_db.users(id) ON DELETE SET NULL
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

CREATE TABLE IF NOT EXISTS active_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  user_agent VARCHAR(255) NULL,
  ip_address VARCHAR(64) NULL,
  revoked_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_seen_at TIMESTAMP NULL,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

CREATE INDEX idx_employees_status ON employees(status);
CREATE INDEX idx_policy_events_employee_id ON policy_events(employee_id);
CREATE INDEX idx_active_sessions_employee_id ON active_sessions(employee_id);
CREATE INDEX idx_active_sessions_token_hash ON active_sessions(token_hash);
