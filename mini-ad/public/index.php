<?php
require_once dirname(__DIR__) . '/app/lib/ad.php';

$message = '';
$error = '';

try {
    $reactivated = reactivate_expired_vacations();
    if ($reactivated > 0) {
        $message = 'Usuarios reactivados automaticamente por fin de vacaciones: ' . $reactivated;
    }
} catch (Exception $e) {
    $error = 'No se pudo ejecutar la politica automatica: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'create') {
            $paylab_user_id = create_employee(
                trim($_POST['username']),
                trim($_POST['full_name']),
                trim($_POST['email'])
            );
            $message = $paylab_user_id ? 'Empleado creado y vinculado con PayLab.' : 'Empleado creado sin vinculo PayLab por correo no encontrado.';
        }

        if ($action === 'policy') {
            apply_employee_policy(
                (int) $_POST['employee_id'],
                $_POST['new_status'],
                isset($_POST['vacation_end_date']) ? $_POST['vacation_end_date'] : '',
                isset($_POST['reason']) ? trim($_POST['reason']) : 'Cambio desde Mini AD PHP'
            );
            $message = 'Politica aplicada correctamente.';
        }

        if ($action === 'sync') {
            $count = sync_from_paylab();
            $message = 'Usuarios sincronizados desde PayLab: ' . $count;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$employees = ad_fetch_all('SELECT * FROM employees ORDER BY created_at DESC');
$events = ad_fetch_all('SELECT pe.*, e.username, e.full_name FROM policy_events pe LEFT JOIN employees e ON e.id = pe.employee_id ORDER BY pe.created_at DESC LIMIT 100');
$active = ad_fetch_one('SELECT COUNT(*) AS total FROM employees WHERE status = "ACTIVO"');
$vacations = ad_fetch_one('SELECT COUNT(*) AS total FROM employees WHERE status = "VACACIONES"');
$offboarding = ad_fetch_one('SELECT COUNT(*) AS total FROM employees WHERE status = "BAJA"');
$event_count = ad_fetch_one('SELECT COUNT(*) AS total FROM policy_events');

include dirname(__DIR__) . '/app/views/header.php';
?>
<main class="shell">
    <?php if ($message): ?><div class="alert ok"><?php echo html($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?php echo html($error); ?></div><?php endif; ?>

    <section class="grid three">
        <div class="panel metric"><span>Activos</span><strong><?php echo (int) $active['total']; ?></strong></div>
        <div class="panel metric"><span>En vacaciones</span><strong><?php echo (int) $vacations['total']; ?></strong></div>
        <div class="panel metric"><span>En baja</span><strong><?php echo (int) $offboarding['total']; ?></strong></div>
    </section>

    <section class="grid two">
        <div class="panel">
            <h2>Nuevo empleado</h2>
            <form method="post">
                <input type="hidden" name="action" value="create">
                <label>Usuario</label>
                <input name="username" required placeholder="jperez">
                <label>Nombre completo</label>
                <input name="full_name" required placeholder="Juan Perez">
                <label>Correo</label>
                <input name="email" type="email" required placeholder="jperez@paylab.local">
                <p><button type="submit">Crear empleado</button></p>
            </form>
        </div>

        <div class="panel">
            <h2>Politicas automaticas</h2>
            <p>Vacaciones y baja se guardan en Mini AD. PayLab consulta Mini AD en cada acceso y bloquea la sesion si el empleado no esta activo.</p>
            <p>Los roles/permisos de PayLab se mantienen en la base `paylab`; Mini AD no los copia ni los modifica.</p>
            <form method="post">
                <input type="hidden" name="action" value="sync">
                <p><button type="submit" class="button muted">Sincronizar desde PayLab</button></p>
            </form>
            <p class="muted">Eventos auditados: <?php echo (int) $event_count['total']; ?></p>
        </div>
    </section>

    <section class="panel">
        <h2>Directorio de talento humano</h2>
        <table>
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Correo</th>
                    <th>Estado</th>
                    <th>Relacion PayLab</th>
                    <th>Fechas</th>
                    <th>Politica</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($employees as $employee): ?>
                <tr>
                    <td><strong><?php echo html($employee['username']); ?></strong><br><?php echo html($employee['full_name']); ?></td>
                    <td><?php echo html($employee['email']); ?></td>
                    <td><span class="status <?php echo html($employee['status']); ?>"><?php echo html($employee['status']); ?></span></td>
                    <td><?php echo $employee['paylab_user_id'] ? 'PayLab ID ' . (int) $employee['paylab_user_id'] : 'Sin vinculo'; ?></td>
                    <td>
                        Vacaciones: <?php echo html($employee['vacation_end_date'] ? $employee['vacation_end_date'] : '-'); ?><br>
                        Baja: <?php echo html($employee['offboarding_date'] ? $employee['offboarding_date'] : '-'); ?>
                    </td>
                    <td>
                        <form method="post" class="inline-policy">
                            <input type="hidden" name="action" value="policy">
                            <input type="hidden" name="employee_id" value="<?php echo (int) $employee['id']; ?>">
                            <select name="new_status">
                                <option value="ACTIVO">Activar</option>
                                <option value="VACACIONES">Vacaciones</option>
                                <option value="BAJA">Baja</option>
                            </select>
                            <input name="vacation_end_date" type="date">
                            <input name="reason" placeholder="Motivo">
                            <button type="submit">Aplicar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$employees): ?><tr><td colspan="6">Sin empleados registrados.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="panel">
        <h2>Auditoria</h2>
        <table>
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Cambio</th><th>Resultado</th><th>Detalle</th></tr></thead>
            <tbody>
            <?php foreach ($events as $event): ?>
                <tr>
                    <td><?php echo html($event['created_at']); ?></td>
                    <td><?php echo html($event['username'] ? $event['username'] : 'Empleado eliminado'); ?></td>
                    <td><?php echo html($event['previous_status'] ? $event['previous_status'] : '-'); ?> -> <?php echo html($event['new_status']); ?></td>
                    <td><span class="status <?php echo html($event['operation_result']); ?>"><?php echo html($event['operation_result']); ?></span></td>
                    <td><?php echo html($event['reason']); ?><br><span class="muted"><?php echo html($event['operation_message']); ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$events): ?><tr><td colspan="5">Sin eventos.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
</main>
<?php include dirname(__DIR__) . '/app/views/footer.php'; ?>
