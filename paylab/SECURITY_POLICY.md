# SECURITY_POLICY

## Revocacion inmediata de accesos

Cuando un integrante abandone el equipo o pase a estado de baja, RRHH o Mini AD debe marcar su registro como `BAJA` en `mini_ad_rrhh.employees` y registrar el evento en `mini_ad_rrhh.policy_events`. PayLab valida Mini AD en login, 2FA y cada pagina protegida, por lo que bloquea la siguiente peticion aunque la sesion ya estuviera abierta.

Las cuentas bloqueadas por Mini AD no pueden iniciar sesion ni operar. Toda reactivacion requiere trazabilidad en `audit_logs` o `mini_ad_rrhh.policy_events`.

## Autenticacion fuerte

El acceso a la aplicacion exige usuario, contrasena y segundo factor. El desafio 2FA se genera en ejecucion, se almacena en `mfa_challenges` con hash de respuesta y expira a los 3 minutos.

No se permite usar SMS como mecanismo organizacional para servicios de despliegue. Para repositorios y servicios productivos se recomienda TOTP con aplicacion autenticadora.

## Escritorio y pantalla limpia

El sistema cierra la sesion por inactividad despues de 120 segundos. El personal remoto debe bloquear pantalla al retirarse, no registrar credenciales en libretas fisicas y usar gestor de contrasenas corporativo.

## Proteccion de ramas

La rama `main` debe bloquear force push, exigir al menos una aprobacion de revision externa y requerir pipeline exitoso antes de fusionar cambios que afecten saldos, pagos o transferencias.

## Registro y auditoria

Los eventos de login, 2FA, cierre de sesion, transferencias, pagos y administracion de usuarios se registran en `audit_logs` con usuario, IP, agente y fecha.
