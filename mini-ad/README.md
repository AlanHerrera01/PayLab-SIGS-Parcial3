# Mini AD RRHH

Aplicacion Node.js para gestionar usuarios de talento humano y aplicar politicas tipo Active Directory:

- Crear empleados/usuarios.
- Deshabilitar usuario por vacaciones.
- Reactivar usuarios al terminar vacaciones.
- Dar de baja usuarios, deshabilitarlos y programar eliminacion por retencion.
- Auditar cada cambio de politica.
- Integrar opcionalmente con Active Directory real mediante PowerShell.

## Requisitos

- Node.js 18 o superior.
- MySQL 8 o compatible.
- PowerShell con modulo `ActiveDirectory` solo si se activa la integracion real.

## Instalacion

```bash
cd mini-ad
npm install
```

Crear la base de datos ejecutando. Esta base espera que `paylab_db.users` ya exista para poder crear la relacion con PayLab:

```bash
mysql -u root -p < database/schema.sql
```

Sincronizar usuarios existentes de PayLab hacia Mini AD:

```bash
mysql -u root -p < database/sync-from-paylab.sql
```

Si los usuarios ya existen en ambas bases y solo quieres enlazarlos por correo:

```bash
mysql -u root -p < database/migrate-link-paylab.sql
```

Copiar `.env.example` a `.env` y ajustar credenciales:

```env
PORT=3000
MYSQL_HOST=localhost
MYSQL_PORT=3306
MYSQL_USER=root
MYSQL_PASSWORD=changeme
MYSQL_DATABASE=mini_ad_rrhh
AD_SCRIPT_PATH=./scripts/ad-policy.ps1
AD_INTEGRATION_ENABLED=false
RETENTION_DAYS=30
VACATION_POLICY_INTERVAL_MS=3600000
SESSION_TTL_HOURS=8
```

## Ejecucion

```bash
npm start
```

Abrir:

```text
http://localhost:3000
```

## Politicas

- `ACTIVO`: habilita el usuario.
- `VACACIONES`: deshabilita el usuario hasta `vacation_end_date`.
- `BAJA`: deshabilita el usuario, remueve grupos/roles directos en AD y lo mueve a la OU de offboarding.

Cuando RRHH cambia el estado desde el panel o desde `/api/policies/apply`, el backend ejecuta automaticamente `scripts/ad-policy.ps1`. Con `AD_INTEGRATION_ENABLED=false`, las acciones se simulan para desarrollo local.

La reactivacion por regreso de vacaciones no requiere boton manual. El servidor revisa automaticamente las vacaciones vencidas al iniciar y luego cada `VACATION_POLICY_INTERVAL_MS`. Si la fecha de regreso ya llego, cambia el estado a `ACTIVO` y ejecuta la politica de AD para habilitar la cuenta.

## Validacion de sesiones activas

El bloqueo no se valida solo al iniciar sesion. Cada peticion protegida debe pasar por `requireActiveSession`, que consulta si la cuenta sigue activa. Si `AD_INTEGRATION_ENABLED=true`, la validacion pregunta a Active Directory si la cuenta esta habilitada. Si esta en modo local, usa el estado de `employees`.

Cuando un usuario pasa a `VACACIONES` o `BAJA`, el backend invalida inmediatamente sus registros en `active_sessions`. Asi, si el usuario ya tenia una sesion abierta, la siguiente peticion queda bloqueada aunque no vuelva a pasar por login.

Endpoints de ejemplo:

```text
POST /api/auth/login
POST /api/auth/logout
GET  /api/auth/me
GET  /api/protected/profile
```

Las rutas protegidas deben enviar:

```text
Authorization: Bearer <token>
```

## Matriz de roles

| Rol | Codigo fuente | Servidor / infraestructura | Base de datos de transacciones | Panel de gestion de usuarios |
| --- | --- | --- | --- | --- |
| `SUPERADMIN` | Lectura y escritura | Acceso total | Lectura y escritura | Acceso total |
| `ADMIN` | Sin acceso | Sin acceso | Lectura y escritura de transacciones | Gestion de usuarios y roles |
| `DESARROLLADOR` | Lectura y escritura | Solo entorno de pruebas | Sin acceso a datos productivos | Sin acceso |
| `USUARIO` | Sin acceso | Sin acceso | Lectura de su propio historial | Solo su propio perfil |

En codigo, esta matriz se aplica con `requireActiveSession` y `requireRole(...)`. La sesion se revalida antes de evaluar el rol, para evitar que un usuario deshabilitado conserve acceso por tener una sesion abierta.

## Justificacion de seguridad

En vacaciones, la cuenta se deshabilita temporalmente porque el empleado no deberia acceder a recursos corporativos mientras no esta prestando servicio. Esto reduce el riesgo de accesos no autorizados, uso indebido de credenciales expuestas y actividad dificil de justificar durante la ausencia. La cuenta no se elimina porque el vinculo laboral continua y debe reactivarse cuando termina el periodo aprobado.

En una baja laboral, la cuenta se deshabilita de inmediato para cortar acceso a correo, VPN, aplicaciones internas, carpetas compartidas y demas servicios. Ademas, el script remueve las membresias directas de grupos de AD para retirar roles y permisos operativos. No se recomienda borrar la cuenta al instante porque puede ser necesaria para auditoria, trazabilidad legal, revision de accesos historicos, transferencia de informacion y cumplimiento de politicas de retencion. Por eso el sistema agenda una eliminacion posterior segun `RETENTION_DAYS`.

## Script Active Directory

El script `scripts/ad-policy.ps1` recibe:

```powershell
.\scripts\ad-policy.ps1 -Username jperez -Status VACACIONES -Reason "Vacaciones aprobadas"
```

Antes de usarlo en produccion, ajustar:

- `OU=Offboarding,DC=empresa,DC=local`.
- Permisos del usuario que ejecuta el servicio.
