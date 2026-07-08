USE paylab;

INSERT INTO permissions (code, name, description) VALUES
('VIEW_DASHBOARD', 'Ver panel', 'Consultar saldo y movimientos propios'),
('CREATE_TRANSFER', 'Crear transferencias', 'Enviar fondos entre usuarios'),
('CREATE_PAYMENT', 'Crear pagos', 'Pagar a comercios de laboratorio'),
('ADMIN_USERS', 'Administrar usuarios', 'Crear, suspender y asignar usuarios'),
('VIEW_AUDIT', 'Ver auditoria', 'Consultar eventos de seguridad y operacion'),
('AD_SYNC', 'Sincronizacion AD/RRHH', 'Consumir o actualizar tablas de RRHH')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO roles (code, name, description) VALUES
('SUPERUSER', 'Superusuario', 'Administracion total del laboratorio'),
('DEVELOPER', 'Desarrollador', 'Acceso tecnico limitado y lectura de auditoria'),
('CLIENT', 'Cliente', 'Pagos, transferencias y consulta de cuenta'),
('AUDITOR', 'Auditor de Seguridad', 'Revision de auditoria y controles'),
('AD_OPERATOR', 'Operador AD/RRHH', 'Gestion de empleados y sincronizacion')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'SUPERUSER';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'CLIENT' AND p.code IN ('VIEW_DASHBOARD', 'CREATE_TRANSFER', 'CREATE_PAYMENT');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'DEVELOPER' AND p.code IN ('VIEW_DASHBOARD', 'VIEW_AUDIT');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'AUDITOR' AND p.code IN ('VIEW_DASHBOARD', 'VIEW_AUDIT');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'AD_OPERATOR' AND p.code IN ('VIEW_DASHBOARD', 'ADMIN_USERS', 'AD_SYNC');

INSERT INTO employees (username, full_name, email, status) VALUES
('admin', 'Administrador PayLab', 'admin@paylab.local', 'ACTIVO'),
('cliente.demo', 'Cliente Demo', 'cliente@paylab.local', 'ACTIVO'),
('developer', 'Desarrollador Demo', 'developer@paylab.local', 'ACTIVO')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), email = VALUES(email), status = VALUES(status);

INSERT INTO users (username, full_name, email, password_hash, status, employee_id) VALUES
('admin', 'Administrador PayLab', 'admin@paylab.local', 'sha256:Admin123Lab2026:8dcb71788b424e8594c61fab8d45c58ddd7630ace763bcb68aad42ff7d58fd7c', 'ACTIVE', (SELECT id FROM employees WHERE username = 'admin')),
('cliente.demo', 'Cliente Demo', 'cliente@paylab.local', 'sha256:Cliente123Lab2026:ae41d33da69793e3f080b8de38321435d1711d3bdbde8c34832e680bca663343', 'ACTIVE', (SELECT id FROM employees WHERE username = 'cliente.demo')),
('developer', 'Desarrollador Demo', 'developer@paylab.local', 'sha256:Dev123Lab2026:68f7dd3204a4fc1942bc78f822f8ac8004ff7f0af8f4d7b03c35db2fb01b22ae', 'ACTIVE', (SELECT id FROM employees WHERE username = 'developer'))
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), email = VALUES(email), employee_id = VALUES(employee_id);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r WHERE u.username = 'admin' AND r.code = 'SUPERUSER';
INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r WHERE u.username = 'cliente.demo' AND r.code = 'CLIENT';
INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r WHERE u.username = 'developer' AND r.code = 'DEVELOPER';

INSERT INTO accounts (user_id, account_number, currency, balance_cents) VALUES
((SELECT id FROM users WHERE username = 'admin'), 'LAB-000001', 'USD', 500000),
((SELECT id FROM users WHERE username = 'cliente.demo'), 'LAB-000002', 'USD', 250000),
((SELECT id FROM users WHERE username = 'developer'), 'LAB-000003', 'USD', 100000)
ON DUPLICATE KEY UPDATE balance_cents = VALUES(balance_cents);

INSERT INTO api_keys (name, token_hash, is_active) VALUES
('Mini AD RRHH', 'cae51a67950cfddacce814feeec92aae44c7bccc48b08832b3ff49fa79da7fba', 1)
ON DUPLICATE KEY UPDATE is_active = VALUES(is_active);

INSERT INTO app_settings (setting_key, setting_value, description) VALUES
('SESSION_IDLE_SECONDS', '120', 'Cierre automatico por inactividad'),
('MFA_EXPIRES_SECONDS', '180', 'Tiempo maximo para resolver el segundo factor')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), description = VALUES(description);

INSERT INTO audit_logs (user_id, event_type, message) VALUES
((SELECT id FROM users WHERE username = 'admin'), 'SYSTEM_SEEDED', 'Base inicial del laboratorio instalada');
