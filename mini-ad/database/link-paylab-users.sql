USE mini_ad_rrhh;

UPDATE employees e
INNER JOIN paylab_db.users u ON u.email = e.email
SET e.paylab_user_id = u.id
WHERE e.paylab_user_id IS NULL;
