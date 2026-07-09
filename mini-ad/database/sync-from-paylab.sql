USE mini_ad_rrhh;

INSERT INTO employees (username, full_name, email, paylab_user_id, status)
SELECT
  u.username,
  u.full_name,
  u.email,
  u.id AS paylab_user_id,
  CASE
    WHEN u.status = 'ACTIVE' THEN 'ACTIVO'
    WHEN u.status = 'SUSPENDED' THEN 'VACACIONES'
    ELSE 'BAJA'
  END AS status
FROM paylab.users u
ON DUPLICATE KEY UPDATE
  full_name = VALUES(full_name),
  paylab_user_id = VALUES(paylab_user_id),
  status = VALUES(status);
