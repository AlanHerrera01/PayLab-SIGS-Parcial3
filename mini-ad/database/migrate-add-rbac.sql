USE mini_ad_rrhh;

ALTER TABLE employees
  ADD COLUMN role ENUM('SUPERADMIN', 'ADMIN', 'DESARROLLADOR', 'USUARIO') NOT NULL DEFAULT 'USUARIO'
  AFTER email;

ALTER TABLE employees
  ADD COLUMN paylab_user_id INT NULL UNIQUE
  AFTER email;

ALTER TABLE employees
  ADD CONSTRAINT fk_employees_paylab_user
  FOREIGN KEY (paylab_user_id) REFERENCES paylab_db.users(id)
  ON DELETE SET NULL;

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

CREATE INDEX idx_active_sessions_employee_id ON active_sessions(employee_id);
CREATE INDEX idx_active_sessions_token_hash ON active_sessions(token_hash);
