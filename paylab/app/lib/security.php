<?php
require_once __DIR__ . '/db.php';

function start_secure_session()
{
    if (session_id() === '') {
        session_name('PAYLABSESSID');
        session_start();
    }
}

function current_user()
{
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return fetch_one('SELECT * FROM users WHERE id = ?', array($_SESSION['user_id']));
}

function current_ad_user_for_paylab($user)
{
    if (!$user) {
        return null;
    }

    try {
        return fetch_ad_one(
            'SELECT id, username, full_name, email, status, vacation_end_date, offboarding_date
             FROM employees
             WHERE paylab_user_id = ? OR email = ?
             LIMIT 1',
            array($user['id'], $user['email'])
        );
    } catch (Exception $e) {
        audit_log($user['id'], 'AD_VALIDATION_ERROR', 'No se pudo validar Mini AD: ' . $e->getMessage());
        return null;
    }
}

function is_user_active_in_mini_ad($user)
{
    $ad_user = current_ad_user_for_paylab($user);
    return $ad_user && $ad_user['status'] === 'ACTIVO';
}

function block_session_by_mini_ad($user_id)
{
    audit_log($user_id, 'AD_ACCESS_BLOCKED', 'Sesion cerrada por estado no activo en Mini AD');
    $_SESSION = array();
    session_destroy();
    header('Location: login.php?blocked=1');
    exit;
}

function ensure_session_alive()
{
    start_secure_session();
    $limit = (int) app_setting('SESSION_IDLE_SECONDS', config_value('session_idle_seconds', 120));
    if (!empty($_SESSION['user_id']) && !empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $limit) {
        audit_log($_SESSION['user_id'], 'SESSION_TIMEOUT', 'Sesion cerrada por 2 minutos de inactividad');
        $_SESSION = array();
        session_destroy();
        header('Location: login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function require_login()
{
    ensure_session_alive();
    if (empty($_SESSION['user_id']) || empty($_SESSION['mfa_passed'])) {
        header('Location: login.php');
        exit;
    }

    $user = current_user();
    if (!$user || !is_user_active_in_mini_ad($user)) {
        block_session_by_mini_ad(empty($_SESSION['user_id']) ? null : $_SESSION['user_id']);
    }
}

function user_permissions($user_id)
{
    $rows = fetch_all('SELECT DISTINCT p.code FROM permissions p INNER JOIN role_permissions rp ON rp.permission_id = p.id INNER JOIN user_roles ur ON ur.role_id = rp.role_id WHERE ur.user_id = ?', array($user_id));
    $perms = array();
    foreach ($rows as $row) {
        $perms[$row['code']] = true;
    }
    return $perms;
}

function has_permission($code)
{
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    $perms = user_permissions($_SESSION['user_id']);
    return isset($perms[$code]);
}

function require_permission($code)
{
    require_login();
    if (!has_permission($code)) {
        http_response_code(403);
        include dirname(__DIR__) . '/views/header.php';
        echo '<main class="shell"><section class="panel"><h1>Acceso denegado</h1><p>No tienes permisos para esta operacion.</p></section></main>';
        include dirname(__DIR__) . '/views/footer.php';
        exit;
    }
}

function verify_password_hash($password, $stored)
{
    if (strpos($stored, 'sha256:') === 0) {
        $parts = explode(':', $stored, 3);
        if (count($parts) !== 3) {
            return false;
        }
        return hash('sha256', $parts[1] . $password) === $parts[2];
    }
    if (function_exists('password_verify')) {
        return password_verify($password, $stored);
    }
    return false;
}

function hash_for_storage($password)
{
    if (function_exists('password_hash')) {
        return password_hash($password, PASSWORD_BCRYPT);
    }
    $salt = bin2hex(openssl_random_pseudo_bytes(12));
    return 'sha256:' . $salt . ':' . hash('sha256', $salt . $password);
}

function audit_log($user_id, $event_type, $message)
{
    try {
        execute_sql('INSERT INTO audit_logs (user_id, event_type, ip_address, user_agent, message) VALUES (?, ?, ?, ?, ?)', array(
            $user_id,
            $event_type,
            isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
            isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 250) : '',
            $message
        ));
    } catch (Exception $e) {
    }
}

function create_mfa_challenge($user_id)
{
    $a = rand(2, 9);
    $b = rand(2, 9);
    $answer = (string) ($a + $b);
    $expires = date('Y-m-d H:i:s', time() + (int) app_setting('MFA_EXPIRES_SECONDS', 180));
    execute_sql('INSERT INTO mfa_challenges (user_id, challenge_text, answer_hash, expires_at) VALUES (?, ?, ?, ?)', array(
        $user_id,
        'Resuelve: ' . $a . ' + ' . $b,
        hash('sha256', $answer),
        $expires
    ));
    return db()->lastInsertId();
}

function verify_mfa_challenge($challenge_id, $answer)
{
    $row = fetch_one('SELECT * FROM mfa_challenges WHERE id = ? AND used_at IS NULL', array($challenge_id));
    if (!$row || strtotime($row['expires_at']) < time()) {
        return false;
    }
    $ok = hash('sha256', trim($answer)) === $row['answer_hash'];
    if ($ok) {
        execute_sql('UPDATE mfa_challenges SET used_at = NOW() WHERE id = ?', array($challenge_id));
    }
    return $ok;
}

function verify_api_key()
{
    $headers = function_exists('getallheaders') ? getallheaders() : array();
    $token = '';
    foreach ($headers as $name => $value) {
        if (strtolower($name) === 'x-api-key') {
            $token = $value;
        }
    }
    if ($token === '' && isset($_SERVER['HTTP_X_API_KEY'])) {
        $token = $_SERVER['HTTP_X_API_KEY'];
    }
    if ($token === '') {
        return false;
    }
    $hash = hash('sha256', $token);
    $row = fetch_one('SELECT * FROM api_keys WHERE token_hash = ? AND is_active = 1', array($hash));
    if ($row) {
        execute_sql('UPDATE api_keys SET last_used_at = NOW() WHERE id = ?', array($row['id']));
        return true;
    }
    return false;
}
