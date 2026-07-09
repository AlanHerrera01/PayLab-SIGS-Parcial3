# API para Mini AD RRHH

Todas las llamadas usan:

```text
X-API-Key: LAB-AD-2026-CHANGE-ME
```

## Empleados

```text
GET /public/api/ad_employees.php
POST /public/api/ad_employees.php
```

Campos para crear:

```text
action=create
username=jperez
full_name=Juan Perez
email=jperez@empresa.com
status=ACTIVO
```

Campos para cambio de estado:

```text
action=status
id=1
status=BAJA
reason=Offboarding
offboarding_date=2026-07-08
deletion_scheduled_at=2026-07-08 18:30:00
```

## Usuarios de plataforma

```text
GET /public/api/ad_users.php
GET /public/api/ad_users.php?roles=1
POST /public/api/ad_users.php
```

Crear usuario:

```text
action=create
username=dev.nuevo
full_name=Dev Nuevo
email=dev.nuevo@empresa.com
password=Cambiar123!
role_code=DEVELOPER
status=ACTIVE
```

Cambiar rol:

```text
action=role
username=dev.nuevo
role_code=SUPERUSER
```

Cambiar estado:

```text
action=status
username=dev.nuevo
status=SUSPENDED
```

## Roles disponibles

- `SUPERUSER`
- `DEVELOPER`
- `CLIENT`
- `AUDITOR`
- `AD_OPERATOR`

