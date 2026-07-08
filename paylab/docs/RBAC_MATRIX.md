# Matriz RBAC

| Rol | Base de datos produccion | Logs/Auditoria | Pagos y transferencias | Usuarios/Roles | RRHH/AD |
| --- | --- | --- | --- | --- | --- |
| Cliente | R sobre su cuenta | N | W sobre sus operaciones | N | N |
| Desarrollador Junior | N | R controlado | N | N | N |
| Ingeniero Cloud / DevOps | R operativo | R | X tareas de soporte aprobadas | N | X integraciones |
| Auditor de Seguridad | R evidencia | R | N | N | R |
| Superusuario | R/W/X | R/W | R/W/X | R/W/X | R/W/X |
| Operador AD/RRHH | N | R eventos de politica | N | W estado y rol | R/W/X |

Leyenda: R lectura, W escritura, X ejecucion de procesos autorizados, N sin acceso.

## Menor privilegio

Los permisos reales se almacenan en las tablas `roles`, `permissions`, `role_permissions` y `user_roles`. La vista `rbac_matrix` permite validar rapidamente que permisos tiene cada rol.

