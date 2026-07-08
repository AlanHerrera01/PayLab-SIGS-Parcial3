USE mini_ad_rrhh;

INSERT INTO employees (username, full_name, email, paylab_user_id, role, status)
SELECT
  SUBSTRING_INDEX(u.email, '@', 1) AS username,
  u.name AS full_name,
  u.email,
  u.id AS paylab_user_id,
  CASE
    WHEN UPPER(u.role) IN ('SUPERADMIN', 'ADMIN', 'DESARROLLADOR', 'USUARIO') THEN UPPER(u.role)
    WHEN LOWER(u.role) = 'developer' THEN 'DESARROLLADOR'
    WHEN LOWER(u.role) = 'admin' THEN 'ADMIN'
    ELSE 'USUARIO'
  END AS role,
  'ACTIVO' AS status
FROM paylab_db.users u
ON DUPLICATE KEY UPDATE
  full_name = VALUES(full_name),
  paylab_user_id = VALUES(paylab_user_id),
  role = VALUES(role);
