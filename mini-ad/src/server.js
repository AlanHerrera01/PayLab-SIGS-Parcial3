const express = require('express');
const path = require('path');
const dotenv = require('dotenv');
const crypto = require('crypto');
const { pool } = require('./db');
const { applyPolicyToAd, isUserActiveInAd } = require('./adPolicy');

dotenv.config();

const app = express();
const PORT = Number(process.env.PORT || 3000);
const RETENTION_DAYS = Number(process.env.RETENTION_DAYS || 30);
const VACATION_POLICY_INTERVAL_MS = Number(process.env.VACATION_POLICY_INTERVAL_MS || 60 * 60 * 1000);
const SESSION_TTL_HOURS = Number(process.env.SESSION_TTL_HOURS || 8);
const VALID_ROLES = ['SUPERADMIN', 'ADMIN', 'DESARROLLADOR', 'USUARIO'];

app.use(express.json());
app.use(express.static(path.join(process.cwd(), 'public')));

function createSessionToken() {
  return crypto.randomBytes(32).toString('hex');
}

function hashToken(token) {
  return crypto.createHash('sha256').update(token).digest('hex');
}

function getBearerToken(req) {
  const header = req.headers.authorization || '';
  const [scheme, token] = header.split(' ');
  return scheme === 'Bearer' && token ? token : null;
}

async function revokeEmployeeSessions(connection, employeeId) {
  await connection.query(
    `UPDATE active_sessions
     SET revoked_at = NOW()
     WHERE employee_id = ? AND revoked_at IS NULL`,
    [employeeId]
  );
}

async function requireActiveSession(req, res, next) {
  const token = getBearerToken(req);

  if (!token) {
    res.status(401).json({ message: 'Sesion requerida' });
    return;
  }

  try {
    const [sessions] = await pool.query(
      `SELECT s.id AS session_id, s.employee_id, e.username, e.full_name, e.email, e.role, e.status
       FROM active_sessions s
       INNER JOIN employees e ON e.id = s.employee_id
       WHERE s.token_hash = ?
         AND s.revoked_at IS NULL
         AND s.expires_at > NOW()
       LIMIT 1`,
      [hashToken(token)]
    );

    if (sessions.length === 0) {
      res.status(401).json({ message: 'Sesion invalida o expirada' });
      return;
    }

    const session = sessions[0];

    // Validacion continua contra el directorio: no basta validar en login.
    // Si RRHH/Superadmin deshabilita al usuario en medio de una sesion activa,
    // cada peticion protegida debe bloquearse inmediatamente.
    const adStatus = await isUserActiveInAd({
      username: session.username,
      status: session.status
    });

    if (!adStatus.active) {
      await pool.query(
        `UPDATE active_sessions
         SET revoked_at = NOW()
         WHERE employee_id = ? AND revoked_at IS NULL`,
        [session.employee_id]
      );

      res.status(403).json({
        message: 'Usuario deshabilitado por politica de acceso',
        validationSource: adStatus.source,
        detail: adStatus.message
      });
      return;
    }

    await pool.query('UPDATE active_sessions SET last_seen_at = NOW() WHERE id = ?', [session.session_id]);

    req.user = {
      id: session.employee_id,
      username: session.username,
      fullName: session.full_name,
      email: session.email,
      role: session.role,
      status: session.status,
      validationSource: adStatus.source
    };

    next();
  } catch (error) {
    res.status(500).json({ message: 'Error validando sesion', error: error.message });
  }
}

function requireRole(...allowedRoles) {
  return (req, res, next) => {
    if (!req.user) {
      res.status(401).json({ message: 'Sesion requerida' });
      return;
    }

    if (!allowedRoles.includes(req.user.role)) {
      res.status(403).json({
        message: 'No tienes permisos para esta operacion',
        requiredRoles: allowedRoles,
        currentRole: req.user.role
      });
      return;
    }

    next();
  };
}

async function reactivateExpiredVacations() {
  const connection = await pool.getConnection();

  try {
    const [users] = await connection.query(
      `SELECT id, username, full_name, email, status, vacation_end_date
       FROM employees
       WHERE status = 'VACACIONES' AND vacation_end_date IS NOT NULL AND vacation_end_date <= CURDATE()`
    );

    const results = [];

    for (const user of users) {
      await connection.beginTransaction();

      try {
        await connection.query(
          `UPDATE employees
           SET status = 'ACTIVO', vacation_end_date = NULL
           WHERE id = ?`,
          [user.id]
        );

        const [eventResult] = await connection.query(
          `INSERT INTO policy_events (employee_id, previous_status, new_status, reason, operation_result, operation_message)
           VALUES (?, 'VACACIONES', 'ACTIVO', 'Reactivacion automatica por fecha de regreso', 'PENDING', 'Pendiente de aplicar en AD')`,
          [user.id]
        );

        const adResult = await applyPolicyToAd(user, 'ACTIVO', 'Reactivacion automatica por fecha de regreso');

        await connection.query(
          `UPDATE policy_events
           SET operation_result = ?, operation_message = ?
           WHERE id = ?`,
          [adResult.success ? 'SUCCESS' : 'FAILED', adResult.message, eventResult.insertId]
        );

        await connection.commit();
        results.push({ employeeId: user.id, username: user.username, adResult });
      } catch (error) {
        await connection.rollback();
        results.push({
          employeeId: user.id,
          username: user.username,
          adResult: { success: false, message: error.message }
        });
      }
    }

    return results;
  } finally {
    connection.release();
  }
}

app.get('/api/health', async (_req, res) => {
  try {
    await pool.query('SELECT 1');
    res.json({ ok: true, db: 'connected' });
  } catch (error) {
    res.status(500).json({ ok: false, db: 'error', error: error.message });
  }
});

app.post('/api/auth/login', async (req, res) => {
  const { username } = req.body;

  if (!username) {
    res.status(400).json({ message: 'username es obligatorio' });
    return;
  }

  try {
    const [employees] = await pool.query(
      `SELECT id, username, full_name, email, role, status
       FROM employees
       WHERE username = ?
       LIMIT 1`,
      [username.trim()]
    );

    if (employees.length === 0) {
      res.status(401).json({ message: 'Credenciales invalidas' });
      return;
    }

    const employee = employees[0];

    const adStatus = await isUserActiveInAd(employee);

    if (!adStatus.active) {
      res.status(403).json({
        message: 'Usuario bloqueado por politica de acceso',
        validationSource: adStatus.source,
        detail: adStatus.message
      });
      return;
    }

    const token = createSessionToken();
    const expiresAt = new Date(Date.now() + SESSION_TTL_HOURS * 60 * 60 * 1000);

    await pool.query(
      `INSERT INTO active_sessions (employee_id, token_hash, user_agent, ip_address, expires_at, last_seen_at)
       VALUES (?, ?, ?, ?, ?, NOW())`,
      [
        employee.id,
        hashToken(token),
        req.headers['user-agent'] || null,
        req.ip || null,
        expiresAt.toISOString().slice(0, 19).replace('T', ' ')
      ]
    );

    res.json({
      token,
      expiresAt,
      user: {
        id: employee.id,
        username: employee.username,
        fullName: employee.full_name,
        email: employee.email,
        role: employee.role,
        status: employee.status,
        validationSource: adStatus.source
      }
    });
  } catch (error) {
    res.status(500).json({ message: 'Error iniciando sesion', error: error.message });
  }
});

app.post('/api/auth/logout', requireActiveSession, async (req, res) => {
  try {
    await pool.query(
      `UPDATE active_sessions
       SET revoked_at = NOW()
       WHERE token_hash = ? AND revoked_at IS NULL`,
      [hashToken(getBearerToken(req))]
    );

    res.json({ message: 'Sesion cerrada' });
  } catch (error) {
    res.status(500).json({ message: 'Error cerrando sesion', error: error.message });
  }
});

app.get('/api/auth/me', requireActiveSession, (req, res) => {
  res.json({ user: req.user });
});

app.get('/api/protected/profile', requireActiveSession, (req, res) => {
  res.json({
    message: 'Acceso permitido porque el usuario sigue activo en el directorio',
    user: req.user
  });
});

app.get('/api/protected/source-code', requireActiveSession, requireRole('SUPERADMIN', 'DESARROLLADOR'), (req, res) => {
  res.json({
    resource: 'Codigo fuente',
    access: 'Lectura y escritura',
    user: req.user
  });
});

app.get('/api/protected/infrastructure', requireActiveSession, requireRole('SUPERADMIN', 'DESARROLLADOR'), (req, res) => {
  res.json({
    resource: 'Servidor / infraestructura',
    access: req.user.role === 'SUPERADMIN' ? 'Acceso total' : 'Solo entorno de pruebas',
    user: req.user
  });
});

app.get('/api/protected/transactions', requireActiveSession, requireRole('SUPERADMIN', 'ADMIN', 'USUARIO'), (req, res) => {
  res.json({
    resource: 'Base de datos de transacciones',
    access: req.user.role === 'USUARIO' ? 'Lectura de su propio historial' : 'Lectura y escritura',
    user: req.user
  });
});

app.get('/api/protected/user-management', requireActiveSession, requireRole('SUPERADMIN', 'ADMIN'), (req, res) => {
  res.json({
    resource: 'Panel de gestion de usuarios',
    access: req.user.role === 'SUPERADMIN' ? 'Acceso total' : 'Gestion de usuarios y roles',
    user: req.user
  });
});

app.get('/api/users', async (_req, res) => {
  try {
    const [rows] = await pool.query(
      `SELECT id, username, full_name, email, paylab_user_id, role, status, vacation_end_date, offboarding_date, deletion_scheduled_at, created_at, updated_at
       FROM employees
       ORDER BY created_at DESC`
    );
    res.json(rows);
  } catch (error) {
    res.status(500).json({ message: 'Error listando usuarios', error: error.message });
  }
});

app.post('/api/users', async (req, res) => {
  const { username, fullName, email, role = 'USUARIO' } = req.body;

  if (!username || !fullName || !email) {
    res.status(400).json({ message: 'username, fullName y email son obligatorios' });
    return;
  }

  if (!VALID_ROLES.includes(role)) {
    res.status(400).json({ message: 'role debe ser SUPERADMIN, ADMIN, DESARROLLADOR o USUARIO' });
    return;
  }

  try {
    const [paylabUsers] = await pool.query(
      `SELECT id
       FROM paylab_db.users
       WHERE email = ?
       LIMIT 1`,
      [email.trim()]
    );
    const paylabUserId = paylabUsers.length > 0 ? paylabUsers[0].id : null;

    const [result] = await pool.query(
      `INSERT INTO employees (username, full_name, email, paylab_user_id, role)
       VALUES (?, ?, ?, ?, ?)`,
      [username.trim(), fullName.trim(), email.trim(), paylabUserId, role]
    );

    res.status(201).json({
      id: result.insertId,
      message: paylabUserId
        ? 'Usuario creado y relacionado con PayLab'
        : 'Usuario creado sin relacion PayLab por correo no encontrado'
    });
  } catch (error) {
    res.status(500).json({ message: 'No se pudo crear el usuario', error: error.message });
  }
});

app.delete('/api/users/:id', async (req, res) => {
  try {
    const [result] = await pool.query('DELETE FROM employees WHERE id = ?', [req.params.id]);

    if (result.affectedRows === 0) {
      res.status(404).json({ message: 'Empleado no encontrado' });
      return;
    }

    res.json({ message: 'Empleado eliminado definitivamente' });
  } catch (error) {
    res.status(500).json({ message: 'No se pudo eliminar el empleado', error: error.message });
  }
});

app.post('/api/policies/apply', async (req, res) => {
  const { employeeId, newStatus, vacationEndDate, reason } = req.body;

  if (!employeeId || !newStatus) {
    res.status(400).json({ message: 'employeeId y newStatus son obligatorios' });
    return;
  }

  if (!['ACTIVO', 'VACACIONES', 'BAJA'].includes(newStatus)) {
    res.status(400).json({ message: 'newStatus debe ser ACTIVO, VACACIONES o BAJA' });
    return;
  }

  if (newStatus === 'VACACIONES' && !vacationEndDate) {
    res.status(400).json({ message: 'vacationEndDate es obligatorio para enviar un usuario a vacaciones' });
    return;
  }

  const connection = await pool.getConnection();

  try {
    await connection.beginTransaction();

    const [employees] = await connection.query('SELECT * FROM employees WHERE id = ?', [employeeId]);
    if (employees.length === 0) {
      await connection.rollback();
      res.status(404).json({ message: 'Empleado no encontrado' });
      return;
    }

    const employee = employees[0];
    const previousStatus = employee.status;

    let offboardingDate = null;
    let deletionScheduledAt = null;
    let vacationDate = null;

    if (newStatus === 'VACACIONES') {
      vacationDate = vacationEndDate || null;
      offboardingDate = null;
      deletionScheduledAt = null;
    }

    if (newStatus === 'BAJA') {
      offboardingDate = new Date().toISOString().slice(0, 10);
      const deletionDate = new Date(Date.now() + RETENTION_DAYS * 24 * 60 * 60 * 1000);
      deletionScheduledAt = deletionDate.toISOString().slice(0, 19).replace('T', ' ');
      vacationDate = null;
    }

    if (newStatus === 'ACTIVO') {
      vacationDate = null;
      offboardingDate = null;
      deletionScheduledAt = null;
    }

    await connection.query(
      `UPDATE employees
       SET status = ?, vacation_end_date = ?, offboarding_date = ?, deletion_scheduled_at = ?
       WHERE id = ?`,
      [newStatus, vacationDate, offboardingDate, deletionScheduledAt, employeeId]
    );

    if (newStatus !== 'ACTIVO') {
      await revokeEmployeeSessions(connection, employeeId);
    }

    const [eventResult] = await connection.query(
      `INSERT INTO policy_events (employee_id, previous_status, new_status, reason, operation_result, operation_message)
       VALUES (?, ?, ?, ?, 'PENDING', 'Pendiente de aplicar en AD')`,
      [employeeId, previousStatus, newStatus, reason || null]
    );

    const updatedEmployee = {
      ...employee,
      status: newStatus,
      vacation_end_date: vacationDate,
      offboarding_date: offboardingDate,
      deletion_scheduled_at: deletionScheduledAt
    };

    // Ejecuta automaticamente el script de politica al cambiar el estado:
    // VACACIONES deshabilita la cuenta; BAJA deshabilita y retira permisos/roles.
    const adResult = await applyPolicyToAd(updatedEmployee, newStatus, reason || '');

    await connection.query(
      `UPDATE policy_events
       SET operation_result = ?, operation_message = ?
       WHERE id = ?`,
      [
        adResult.success ? 'SUCCESS' : 'FAILED',
        newStatus === 'ACTIVO'
          ? adResult.message
          : `${adResult.message} Sesiones activas invalidadas.`,
        eventResult.insertId
      ]
    );

    await connection.commit();

    res.json({
      message: 'Politica aplicada',
      adResult,
      retentionDays: RETENTION_DAYS
    });
  } catch (error) {
    await connection.rollback();
    res.status(500).json({ message: 'Error aplicando politica', error: error.message });
  } finally {
    connection.release();
  }
});

app.post('/api/policies/jobs/reactivate-vacations', async (_req, res) => {
  try {
    const results = await reactivateExpiredVacations();
    res.json({ message: 'Job ejecutado', reactivated: results.length, results });
  } catch (error) {
    res.status(500).json({ message: 'Error ejecutando job de vacaciones', error: error.message });
  }
});

app.post('/api/policies/jobs/purge-offboarding', async (_req, res) => {
  try {
    const [users] = await pool.query(
      `SELECT id, username
       FROM employees
       WHERE status = 'BAJA' AND deletion_scheduled_at IS NOT NULL AND deletion_scheduled_at <= NOW()`
    );

    for (const user of users) {
      await pool.query(
        `INSERT INTO policy_events (employee_id, previous_status, new_status, reason, operation_result, operation_message)
         VALUES (?, 'BAJA', 'BAJA', 'Eliminacion definitiva post retencion', 'SUCCESS', 'Eliminado de base de datos local')`,
        [user.id]
      );

      await pool.query('DELETE FROM employees WHERE id = ?', [user.id]);
    }

    res.json({ message: 'Purgado ejecutado', deleted: users.length });
  } catch (error) {
    res.status(500).json({ message: 'Error ejecutando purga', error: error.message });
  }
});

app.get('/api/policy-events', async (_req, res) => {
  try {
    const [rows] = await pool.query(
      `SELECT pe.id, pe.employee_id, e.username, e.full_name, pe.previous_status, pe.new_status, pe.reason,
              pe.operation_result, pe.operation_message, pe.created_at
       FROM policy_events pe
       LEFT JOIN employees e ON e.id = pe.employee_id
       ORDER BY pe.created_at DESC
       LIMIT 200`
    );

    res.json(rows);
  } catch (error) {
    res.status(500).json({ message: 'Error listando eventos', error: error.message });
  }
});

const server = app.listen(PORT, () => {
  console.log(`Mini AD RRHH escuchando en http://localhost:${PORT}`);

  reactivateExpiredVacations()
    .then((results) => {
      if (results.length > 0) {
        console.log(`Politica automatica: ${results.length} usuario(s) reactivado(s) por fin de vacaciones.`);
      }
    })
    .catch((error) => {
      console.error(`Error ejecutando politica automatica de vacaciones: ${error.message}`);
    });
});

setInterval(() => {
  reactivateExpiredVacations()
    .then((results) => {
      if (results.length > 0) {
        console.log(`Politica automatica: ${results.length} usuario(s) reactivado(s) por fin de vacaciones.`);
      }
    })
    .catch((error) => {
      console.error(`Error ejecutando politica automatica de vacaciones: ${error.message}`);
    });
}, VACATION_POLICY_INTERVAL_MS);

server.on('error', (error) => {
  if (error.code === 'EADDRINUSE') {
    console.error(`El puerto ${PORT} ya esta en uso. Cierra el proceso anterior o ejecuta con otro puerto:`);
    console.error(`PowerShell: $env:PORT=3001; npm run dev`);
    process.exit(1);
  }

  console.error(error);
  process.exit(1);
});
