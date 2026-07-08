USE mini_ad_rrhh;

ALTER TABLE employees
  ADD COLUMN paylab_user_id INT NULL UNIQUE
  AFTER email;

ALTER TABLE employees
  ADD CONSTRAINT fk_employees_paylab_user
  FOREIGN KEY (paylab_user_id) REFERENCES paylab_db.users(id)
  ON DELETE SET NULL;

UPDATE employees e
INNER JOIN paylab_db.users u ON u.email = e.email
SET e.paylab_user_id = u.id
WHERE e.paylab_user_id IS NULL;
