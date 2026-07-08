<?php
require_once dirname(dirname(__DIR__)) . '/app/lib/security.php';
header('Content-Type: application/json');
if (!verify_api_key()) {
    http_response_code(401);
    echo json_encode(array('error' => 'API key invalida'));
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(fetch_all('SELECT * FROM employees ORDER BY created_at DESC'));
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_POST['action']) ? $_POST['action'] : 'create';
        if ($action === 'create') {
            execute_sql('INSERT INTO employees (username, full_name, email, status) VALUES (?, ?, ?, ?)', array($_POST['username'], $_POST['full_name'], $_POST['email'], isset($_POST['status']) ? $_POST['status'] : 'ACTIVO'));
            echo json_encode(array('ok' => true, 'id' => db()->lastInsertId()));
            exit;
        }
        if ($action === 'status') {
            $old = fetch_one('SELECT * FROM employees WHERE id = ?', array($_POST['id']));
            execute_sql('UPDATE employees SET status = ?, vacation_end_date = ?, offboarding_date = ?, deletion_scheduled_at = ? WHERE id = ?', array($_POST['status'], empty($_POST['vacation_end_date']) ? null : $_POST['vacation_end_date'], empty($_POST['offboarding_date']) ? null : $_POST['offboarding_date'], empty($_POST['deletion_scheduled_at']) ? null : $_POST['deletion_scheduled_at'], $_POST['id']));
            execute_sql('INSERT INTO policy_events (employee_id, previous_status, new_status, reason, operation_result, operation_message) VALUES (?, ?, ?, ?, "SUCCESS", ?)', array($_POST['id'], $old ? $old['status'] : null, $_POST['status'], isset($_POST['reason']) ? $_POST['reason'] : '', 'Cambio recibido por API AD/RRHH'));
            echo json_encode(array('ok' => true));
            exit;
        }
    }

    http_response_code(405);
    echo json_encode(array('error' => 'Metodo no soportado'));
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('error' => $e->getMessage()));
}

