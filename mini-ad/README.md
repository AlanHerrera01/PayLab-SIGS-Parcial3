# Mini AD RRHH PHP

Mini Active Directory educativo para Talento Humano, hecho en PHP/MySQL para correr junto a PayLab en el mismo Windows Server.

Mini AD no administra roles de PayLab. PayLab conserva sus permisos internos en su propia base; Mini AD solo define si la identidad esta activa, en vacaciones o dada de baja.

## Requisitos

- PHP 5.6+ o PHP 7.x.
- MySQL o MariaDB.
- PayLab instalado con base `paylab`.
- Base Mini AD `mini_ad_rrhh`.

## Instalacion

Desde MySQL:

```sql
SOURCE database/schema.sql;
SOURCE database/sync-from-paylab.sql;
```

Configura credenciales en:

```text
app/config.php
```

## Ejecucion local

```powershell
php -S 0.0.0.0:8081 -t public
```

Abrir:

```text
http://localhost:8081
```

## Funcionamiento

- `ACTIVO`: PayLab permite operar si el usuario tambien tiene credenciales y permisos propios.
- `VACACIONES`: PayLab bloquea el acceso porque consulta Mini AD en cada login y pagina protegida.
- `BAJA`: PayLab bloquea el acceso efectivo porque el estado laboral ya no esta activo.

PayLab valida `mini_ad_rrhh.employees` en login, segundo factor y cada pagina protegida. Si Mini AD cambia el estado a `VACACIONES` o `BAJA`, la siguiente peticion de PayLab bloquea la sesion. Los roles de PayLab no se copian ni se modifican desde Mini AD.

## Relacion de base de datos

```text
paylab.users.id -> mini_ad_rrhh.employees.paylab_user_id
```

## Produccion Windows Server

Publica:

```text
paylab/public
mini-ad/public
```

en IIS o Apache con PHP habilitado. No se requiere Node.js para la version PHP.
