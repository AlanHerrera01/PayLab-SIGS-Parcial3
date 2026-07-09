# Estrategia de respaldo 3-2-1

## Arquitectura

| Copia | Medio | Ubicacion | Seguridad |
| --- | --- | --- | --- |
| 1 | Base activa MySQL | Servidor Apache/MySQL | Acceso local restringido |
| 2 | Archivo `.sql.gz.enc` | Disco local de respaldos | AES-256 con OpenSSL |
| 3 | Archivo `.sql.gz.enc` | Repositorio externo o bucket aislado | AES-256 y control de acceso |

## Frecuencia

- Diario: respaldo cifrado de la base `paylab`.
- Semanal: copia externa en ubicacion aislada.
- Mensual: prueba de restauracion en entorno de laboratorio.

## Evidencia

El script PowerShell esta en `scripts/backup_paylab.ps1` y usa `mysqldump`, compresion GZip y cifrado AES-256-CBC con OpenSSL.

