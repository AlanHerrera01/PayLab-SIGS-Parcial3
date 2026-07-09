USE mini_ad_rrhh;

ALTER TABLE employees
  ADD COLUMN paylab_user_id INT NULL UNIQUE
  AFTER email;

UPDATE employees e
INNER JOIN paylab.users u ON u.email = e.email
SET e.paylab_user_id = u.id
WHERE e.paylab_user_id IS NULL;
