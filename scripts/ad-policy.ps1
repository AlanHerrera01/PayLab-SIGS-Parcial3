param(
  [Parameter(Mandatory=$true)]
  [string]$Username,

  [Parameter(Mandatory=$true)]
  [ValidateSet("ACTIVO", "VACACIONES", "BAJA")]
  [string]$Status,

  [string]$Reason = ""
)

$ErrorActionPreference = "Stop"

Import-Module ActiveDirectory

# Politica general:
# Este script aplica el ciclo de vida del usuario segun la decision de Talento Humano.
# No se borran usuarios de AD inmediatamente desde aqui, porque la cuenta puede estar
# asociada a auditorias, correos, trazabilidad legal, equipos, historicos de acceso
# y procesos de entrega del cargo. La eliminacion definitiva debe hacerse despues de
# cumplir la politica de retencion definida por la empresa.

switch ($Status) {
  "ACTIVO" {
    # Cuando el empleado esta activo, la cuenta debe quedar habilitada para que pueda
    # autenticarse y usar los servicios corporativos asignados a su rol.
    Enable-ADAccount -Identity $Username
    Write-Output "Usuario $Username habilitado."
  }
  "VACACIONES" {
    # En vacaciones se deshabilita la cuenta de forma temporal para reducir riesgo:
    # - Evita accesos mientras el empleado no esta prestando servicio.
    # - Disminuye el impacto si la clave fue expuesta antes de salir a vacaciones.
    # - Obliga a que cualquier actividad durante ese periodo sea autorizada y visible.
    # La cuenta no se elimina porque el vinculo laboral continua y debe reactivarse
    # al finalizar la ausencia aprobada por Talento Humano.
    # Esta accion se ejecuta automaticamente desde la API cuando RRHH cambia el
    # estado del empleado a VACACIONES.
    Disable-ADAccount -Identity $Username
    Write-Output "Usuario $Username deshabilitado por vacaciones."
  }
  "BAJA" {
    # En una baja laboral, la prioridad es cortar el acceso inmediatamente.
    # La cuenta se deshabilita para impedir inicio de sesion, uso de VPN, correo,
    # aplicaciones internas o recursos compartidos despues de terminar la relacion.
    # Mantenerla deshabilitada, en lugar de borrarla al instante, conserva evidencia
    # para auditoria y permite revisar accesos historicos si hay investigaciones.
    # Esta accion se ejecuta automaticamente desde la API cuando RRHH cambia el
    # estado del empleado a BAJA.
    Disable-ADAccount -Identity $Username

    # En la baja se deben retirar roles y permisos. En AD esos permisos normalmente
    # llegan por membresias de grupos: areas, aplicaciones, carpetas compartidas,
    # VPN, correo, perfiles administrativos, etc. Por eso se remueve al usuario de
    # todos los grupos de los que sea miembro directo.
    # Nota: el grupo primario, normalmente "Domain Users", no aparece como miembro
    # removible de la misma manera y AD no permite quitarlo sin cambiar primero el
    # grupo primario. Para un offboarding normal, basta con dejar la cuenta
    # deshabilitada y quitar las membresias operativas.
    $user = Get-ADUser -Identity $Username -Properties MemberOf

    foreach ($groupDn in $user.MemberOf) {
      try {
        Remove-ADGroupMember -Identity $groupDn -Members $Username -Confirm:$false -ErrorAction Stop
      }
      catch {
        Write-Warning "No se pudo remover $Username del grupo $groupDn. Detalle: $($_.Exception.Message)"
      }
    }

    # Mover el usuario a una OU de Offboarding separa las cuentas retiradas de las
    # cuentas operativas. Esto facilita auditoria, aplicacion de GPO restrictivas,
    # limpieza posterior y revision por parte de TI/Seguridad.
    $targetOu = "OU=Offboarding,DC=empresa,DC=local"
    Move-ADObject -Identity $user.DistinguishedName -TargetPath $targetOu

    Write-Output "Usuario $Username deshabilitado, sin membresias operativas y movido a Offboarding."
  }
}
