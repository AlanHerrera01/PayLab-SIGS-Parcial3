<?php
require_once __DIR__ . '/db.php';

function html($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function status_to_paylab_status($status)
{
    if ($status === 'ACTIVO') {
        return 'ACTIVE';
    }
    if ($status === 'VACACIONES') {
        return 'SUSPENDED';
    }
    return 'DISABLED';
}

function find_paylab_user_by_email($email)
{
    return paylab_fetch_one('SELECT id, username, full_name, email, status FROM users WHERE email = ? LIMIT 1', array($email));
}

function create_employee($username, $full_name, $email)
{
    $paylab_user = find_paylab_user_by_email($email);
    $paylab_user_id = $paylab_user ? $paylab_user['id'] : null;

    ad_execute(
        'INSERT INTO employees (username, full_name, email, paylab_user_id, status)
         VALUES (?, ?, ?, ?, "ACTIVO")',
        array($username, $full_name, $email, $paylab_user_id)
    );

    return $paylab_user_id;
}

function sync_from_paylab()
{
    $users = paylab_fetch_all('SELECT id, username, full_name, email, status FROM users ORDER BY id');
    $count = 0;

    foreach ($users as $user) {
        $status = $user['status'] === 'ACTIVE' ? 'ACTIVO' : ($user['status'] === 'SUSPENDED' ? 'VACACIONES' : 'BAJA');

        ad_execute(
            'INSERT INTO employees (username, full_name, email, paylab_user_id, status)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               full_name = VALUES(full_name),
               paylab_user_id = VALUES(paylab_user_id),
               status = VALUES(status)',
            array($user['username'], $user['full_name'], $user['email'], $user['id'], $status)
        );
        $count++;
    }

    return $count;
}

function update_paylab_access($employee, $new_status)
{
    return status_to_paylab_status($new_status);
}

function register_policy_event($employee_id, $previous_status, $new_status, $reason, $result, $message)
{
    ad_execute(
        'INSERT INTO policy_events (employee_id, previous_status, new_status, reason, operation_result, operation_message)
         VALUES (?, ?, ?, ?, ?, ?)',
        array($employee_id, $previous_status, $new_status, $reason, $result, $message)
    );
}

function apply_employee_policy($employee_id, $new_status, $vacation_end_date, $reason)
{
    $employee = ad_fetch_one('SELECT * FROM employees WHERE id = ?', array($employee_id));
    if (!$employee) {
        throw new Exception('Empleado no encontrado.');
    }

    if ($new_status === 'VACACIONES' && $vacation_end_date === '') {
        throw new Exception('La fecha de regreso es obligatoria para vacaciones.');
    }

    $previous_status = $employee['status'];
    $offboarding_date = null;
    $deletion_scheduled_at = null;

    if ($new_status === 'ACTIVO') {
        $vacation_end_date = null;
    } elseif ($new_status === 'BAJA') {
        $vacation_end_date = null;
        $offboarding_date = date('Y-m-d');
        $deletion_scheduled_at = date('Y-m-d H:i:s', time() + ((int) config_value('retention_days', 30) * 86400));
    }

    ad_execute(
        'UPDATE employees
         SET status = ?, vacation_end_date = ?, offboarding_date = ?, deletion_scheduled_at = ?
         WHERE id = ?',
        array($new_status, $vacation_end_date, $offboarding_date, $deletion_scheduled_at, $employee_id)
    );

    $updated = ad_fetch_one('SELECT * FROM employees WHERE id = ?', array($employee_id));
    $paylab_effective_status = update_paylab_access($updated, $new_status);

    $message = 'Politica aplicada. PayLab conserva sus roles propios y bloqueara acceso por validacion Mini AD. Estado efectivo: ' . $paylab_effective_status . '.';
    if ($new_status === 'VACACIONES') {
        $message .= ' Cuenta suspendida hasta la fecha de regreso.';
    }
    if ($new_status === 'BAJA') {
        $message .= ' La cuenta no puede operar aunque conserve roles internos en PayLab.';
    }

    register_policy_event($employee_id, $previous_status, $new_status, $reason, 'SUCCESS', $message);
}

function reactivate_expired_vacations()
{
    $users = ad_fetch_all(
        'SELECT * FROM employees
         WHERE status = "VACACIONES"
           AND vacation_end_date IS NOT NULL
           AND vacation_end_date <= CURDATE()'
    );

    foreach ($users as $user) {
        apply_employee_policy($user['id'], 'ACTIVO', '', 'Reactivacion automatica por fecha de regreso');
    }

    return count($users);
}
