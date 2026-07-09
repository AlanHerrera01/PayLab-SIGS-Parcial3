USE mini_ad_rrhh;

SET @fk_name := (
  SELECT rc.CONSTRAINT_NAME
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'employees'
    AND rc.REFERENCED_TABLE_NAME = 'users'
  LIMIT 1
);

SET @drop_fk_sql := IF(
  @fk_name IS NULL,
  'SELECT "Sin FK cruzada por eliminar" AS info',
  CONCAT('ALTER TABLE employees DROP FOREIGN KEY ', @fk_name)
);

PREPARE drop_fk_stmt FROM @drop_fk_sql;
EXECUTE drop_fk_stmt;
DEALLOCATE PREPARE drop_fk_stmt;

SET @role_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'employees'
    AND COLUMN_NAME = 'role'
);

SET @drop_role_sql := IF(
  @role_exists = 0,
  'SELECT "Sin columna role por eliminar" AS info',
  'ALTER TABLE employees DROP COLUMN role'
);

PREPARE drop_role_stmt FROM @drop_role_sql;
EXECUTE drop_role_stmt;
DEALLOCATE PREPARE drop_role_stmt;
