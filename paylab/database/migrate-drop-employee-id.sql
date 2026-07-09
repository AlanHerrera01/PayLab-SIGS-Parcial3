USE paylab;

SET @employee_id_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'employee_id'
);

SET @drop_employee_id_sql := IF(
  @employee_id_exists = 0,
  'SELECT "Sin columna employee_id por eliminar" AS info',
  'ALTER TABLE users DROP COLUMN employee_id'
);

PREPARE drop_employee_id_stmt FROM @drop_employee_id_sql;
EXECUTE drop_employee_id_stmt;
DEALLOCATE PREPARE drop_employee_id_stmt;
