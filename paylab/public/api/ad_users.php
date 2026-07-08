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
        if (isset($_GET['roles'])) {
            echo json_encode(fetch_all('SELECT code, name, description FROM roles ORDER BY name'));
            exit;
        }
        echo json_encode(fetch_all('SELECT * FROM ad_user_directory ORDER BY username'));
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_POST['action']) ? $_POST['action'] : 'create';

        if ($action === 'create') {
            $role_code = isset($_POST['role_code']) ? $_POST['role_code'] : 'CLIENT';
            $role = fetch_one('SELECT * FROM roles WHERE code = ?', array($role_code));
            if (!$role) {
                throw new Exception('Rol no existe.');
            }

            $employee = fetch_one('SELECT * FROM employees WHERE username = ?', array($_POST['username']));
            if (!$employee) {
                execute_sql('INSERT INTO employees (username, full_name, email, status) VALUES (?, ?, ?, "ACTIVO")', array($_POST['username'], $_POST['full_name'], $_POST['email']));
                $employee_id = db()->lastInsertId();
            } else {
                $employee_id = $employee['id'];
            }

            execute_sql('INSERT INTO users (username, full_name, email, password_hash, status, employee_id) VALUES (?, ?, ?, ?, ?, ?)', array(
                $_POST['username'],
                $_POST['full_name'],
                $_POST['email'],
                hash_for_storage($_POST['password']),
                isset($_POST['status']) ? $_POST['status'] : 'ACTIVE',
                $employee_id
            ));
            $user_id = db()->lastInsertId();
            execute_sql('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', array($user_id, $role['id']));
            execute_sql('INSERT INTO accounts (user_id, account_number, balance_cents) VALUES (?, ?, ?)', array($user_id, 'LAB-' . str_pad($user_id, 6, '0', STR_PAD_LEFT), 0));
            echo json_encode(array('ok' => true, 'user_id' => $user_id));
            exit;
        }

        if ($action === 'role') {
            $user = fetch_one('SELECT * FROM users WHERE username = ?', array($_POST['username']));
            $role = fetch_one('SELECT * FROM roles WHERE code = ?', array($_POST['role_code']));
            if (!$user || !$role) {
                throw new Exception('Usuario o rol no existe.');
            }
            execute_sql('DELETE FROM user_roles WHERE user_id = ?', array($user['id']));
            execute_sql('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', array($user['id'], $role['id']));
            echo json_encode(array('ok' => true));
            exit;
        }

        if ($action === 'status') {
            execute_sql('UPDATE users SET status = ? WHERE username = ?', array($_POST['status'], $_POST['username']));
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

