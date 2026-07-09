# PayLab - laboratorio tipo PayPal

Aplicacion educativa PHP/MySQL para simular una fintech de pagos y transferencias con RBAC, 2FA, sesiones por inactividad y tablas abiertas para integracion con una interfaz tipo Active Directory/RRHH.

## Requisitos

- Apache con PHP 5.6+ o PHP 7.x.
- MySQL 5.5+ o MariaDB.
- Extension PHP PDO MySQL habilitada.

## Instalacion rapida

1. Copia esta carpeta completa dentro de `htdocs` o del directorio publicado por Apache.
2. Crea la base de datos ejecutando:

   ```sql
   SOURCE database/schema.sql;
   SOURCE database/seed.sql;
   ```

3. Edita `app/config.php` con el usuario y clave de MySQL del servidor.
4. Abre en el navegador:

   ```text
   http://localhost/paylab/public/
   ```

## Usuarios iniciales

Las contrasenas solo estan documentadas para el laboratorio; en la base quedan como hash salado.

| Usuario | Clave | Rol |
| --- | --- | --- |
| admin | Admin123! | Superusuario |
| cliente.demo | Cliente123! | Cliente |
| developer | Dev123! | Desarrollador |

## Integracion AD/RRHH

PayLab mantiene sus propias tablas `users`, `roles`, `permissions` y `user_roles`. La identidad laboral se consulta desde la base separada `mini_ad_rrhh`.

Tambien existe una API simple:

```text
GET/POST http://localhost/paylab/public/api/ad_employees.php
GET/POST http://localhost/paylab/public/api/ad_users.php
Header: X-API-Key: LAB-AD-2026-CHANGE-ME
```

Cambia esa llave en produccion actualizando la tabla `api_keys`.

Ejemplos para la interfaz AD/RRHH:

```text
GET /public/api/ad_users.php?roles=1
POST /public/api/ad_users.php action=create username=nuevo full_name=Nuevo Usuario email=nuevo@paylab.local password=Cambiar123! role_code=DEVELOPER
POST /public/api/ad_users.php action=role username=nuevo role_code=SUPERUSER
POST /public/api/ad_employees.php action=status id=1 status=BAJA reason=Offboarding
```

## Seguridad implementada

- Sesion cerrada por inactividad despues de 120 segundos.
- Segundo factor despues de usuario y contrasena mediante desafio generado y guardado en base de datos.
- Tiempos de sesion y 2FA configurables en `app_settings`.
- RBAC por permisos en base de datos.
- Auditoria de login, 2FA, pagos, transferencias y cambios administrativos.
- Cuentas en estado `SUSPENDED` o `DISABLED` no pueden iniciar sesion.
- Si se usa junto a `mini-ad`, PayLab valida `mini_ad_rrhh.employees` en login, 2FA y cada pagina protegida. Mini AD no modifica roles de PayLab.
- Scripts y documentos de SGSI incluidos en `docs/` y `scripts/`.
