# PayLab + Mini AD

El proyecto queda separado en dos partes:

- `paylab/`: aplicacion PHP de pagos simulados.
- `mini-ad/`: mini Active Directory de Talento Humano, politicas de vacaciones/baja, sesiones y RBAC.

PayLab consulta `mini_ad_rrhh.employees` en login y en cada pagina protegida. Si un usuario esta en `VACACIONES` o `BAJA`, PayLab cierra la sesion y bloquea el acceso aunque ya estuviera autenticado.

## Relacion de bases de datos

La relacion queda asi:

```text
paylab_db.users.id -> mini_ad_rrhh.employees.paylab_user_id
```

Para crear/sincronizar usuarios de AD desde PayLab:

```powershell
mysql -u root -p < mini-ad\database\sync-from-paylab.sql
```

Si ya tienes usuarios creados en Mini AD y solo quieres agregar la relacion con PayLab:

```powershell
mysql -u root -p < mini-ad\database\migrate-link-paylab.sql
```

Para ejecutar el Mini AD:

```powershell
cd mini-ad
npm install
npm run dev
```
