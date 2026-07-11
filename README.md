# PayLab + Mini AD

El proyecto queda separado en dos partes:

- `paylab/`: aplicacion PHP de pagos simulados.
- `mini-ad/`: mini Active Directory de Talento Humano, politicas de vacaciones/baja, sesiones y RBAC.

PayLab consulta `mini_ad_rrhh.employees` en login y en cada pagina protegida. Si un usuario esta en `VACACIONES` o `BAJA`, PayLab cierra la sesion y bloquea el acceso aunque ya estuviera autenticado.

Los roles no se comparten. PayLab mantiene sus roles y permisos en `paylab.roles`, `paylab.permissions` y `paylab.user_roles`. Mini AD solo maneja identidad, relacion con PayLab y estado laboral.

## Relacion de bases de datos

La relacion queda asi:

```text
paylab.users.id -> mini_ad_rrhh.employees.paylab_user_id
```

PayLab conserva su propia base `paylab`; Mini AD conserva su propia base `mini_ad_rrhh`. PayLab consulta Mini AD en login, 2FA y en cada pagina protegida.

Para crear/sincronizar usuarios de AD desde PayLab:

```powershell
mysql -u root -p < mini-ad\database\sync-from-paylab.sql
```

Si ya tienes usuarios creados en Mini AD y solo quieres agregar la relacion con PayLab:

```powershell
mysql -u root -p < mini-ad\database\migrate-link-paylab.sql
```

Si tu base venia de una version anterior donde Mini AD tenia roles o llaves foraneas cruzadas hacia PayLab:

```powershell
mysql -u root -p < mini-ad\database\migrate-decouple-paylab-roles.sql
mysql -u root -p < paylab\database\migrate-remove-local-ad.sql
mysql -u root -p < paylab\database\migrate-drop-employee-id.sql
```

Para ejecutar el Mini AD:

```powershell
cd mini-ad
php -S 0.0.0.0:8081 -t public
```

## Ejecucion en Windows

Para laboratorio en Windows puedes iniciar ambos:

```powershell
run-all-dev.bat
```

O por separado:

```powershell
run-paylab-dev.bat
run-mini-ad.bat
```

Puertos por defecto, revisión correspondiente:

```text
PayLab:  http://localhost:8080
Mini AD: http://localhost:8081
```

En servidor, publica `paylab/public` y `mini-ad/public` en IIS/Apache con PHP. Ambos usan MySQL y pueden vivir en el mismo Windows Server sin Node.
