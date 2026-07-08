# SECURITY_POLICY

## Revocacion inmediata de accesos

Cuando un integrante abandone el equipo o pase a estado de baja, RRHH o el IdP debe marcar su registro como `BAJA` en `employees` y registrar el evento en `policy_events`. La plataforma debe reflejar ese cambio en `users.status = 'DISABLED'` en menos de 5 minutos, bloquear nuevas sesiones y conservar auditoria del cambio.

Las cuentas en `SUSPENDED` o `DISABLED` no pueden iniciar sesion. Toda reactivacion requiere trazabilidad en `audit_logs` o `policy_events`.

## Autenticacion fuerte

El acceso a la aplicacion exige usuario, contrasena y segundo factor. El desafio 2FA se genera en ejecucion, se almacena en `mfa_challenges` con hash de respuesta y expira a los 3 minutos.

No se permite usar SMS como mecanismo organizacional para servicios de despliegue. Para repositorios y servicios productivos se recomienda TOTP con aplicacion autenticadora.

## Escritorio y pantalla limpia

El sistema cierra la sesion por inactividad despues de 120 segundos. El personal remoto debe bloquear pantalla al retirarse, no registrar credenciales en libretas fisicas y usar gestor de contrasenas corporativo.

## Proteccion de ramas

La rama `main` debe bloquear force push, exigir al menos una aprobacion de revision externa y requerir pipeline exitoso antes de fusionar cambios que afecten saldos, pagos o transferencias.

## Registro y auditoria

Los eventos de login, 2FA, cierre de sesion, transferencias, pagos y administracion de usuarios se registran en `audit_logs` con usuario, IP, agente y fecha.

