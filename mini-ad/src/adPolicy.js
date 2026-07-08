const { execFile } = require('child_process');
const path = require('path');

const AD_ENABLED = String(process.env.AD_INTEGRATION_ENABLED || 'false').toLowerCase() === 'true';

function runPowerShell(username, status, reason) {
  return new Promise((resolve, reject) => {
    const scriptPath = path.resolve(process.cwd(), process.env.AD_SCRIPT_PATH || './scripts/ad-policy.ps1');

    const args = [
      '-ExecutionPolicy',
      'Bypass',
      '-File',
      scriptPath,
      '-Username',
      username,
      '-Status',
      status,
      '-Reason',
      reason || ''
    ];

    execFile('powershell.exe', args, { windowsHide: true }, (error, stdout, stderr) => {
      if (error) {
        reject(new Error(stderr || error.message));
        return;
      }

      resolve(stdout.trim() || 'Operacion AD ejecutada correctamente.');
    });
  });
}

function checkAdAccountEnabled(username) {
  return new Promise((resolve, reject) => {
    const command = [
      'Import-Module ActiveDirectory;',
      '$user = Get-ADUser -Identity $args[0] -Properties Enabled;',
      'if ($user.Enabled) { "true" } else { "false" }'
    ].join(' ');

    execFile(
      'powershell.exe',
      ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-Command', command, username],
      { windowsHide: true },
      (error, stdout, stderr) => {
        if (error) {
          reject(new Error(stderr || error.message));
          return;
        }

        resolve(stdout.trim().toLowerCase() === 'true');
      }
    );
  });
}

async function applyPolicyToAd(employee, newStatus, reason) {
  if (!AD_ENABLED) {
    return {
      success: true,
      message: 'AD desactivado en entorno local. Simulacion exitosa.'
    };
  }

  try {
    const output = await runPowerShell(employee.username, newStatus, reason || '');
    return { success: true, message: output };
  } catch (err) {
    return { success: false, message: err.message };
  }
}

async function isUserActiveInAd(employee) {
  if (!AD_ENABLED) {
    return {
      active: employee.status === 'ACTIVO',
      source: 'local-simulation',
      message: 'AD desactivado. Estado validado contra el directorio local.'
    };
  }

  try {
    const enabled = await checkAdAccountEnabled(employee.username);
    return {
      active: enabled,
      source: 'active-directory',
      message: enabled ? 'Cuenta habilitada en AD.' : 'Cuenta deshabilitada en AD.'
    };
  } catch (error) {
    return {
      active: false,
      source: 'active-directory',
      message: `No se pudo validar AD. Acceso bloqueado por seguridad: ${error.message}`
    };
  }
}

module.exports = {
  applyPolicyToAd,
  isUserActiveInAd
};
