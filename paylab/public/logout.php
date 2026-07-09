<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
start_secure_session();
if (!empty($_SESSION['user_id'])) {
    audit_log($_SESSION['user_id'], 'LOGOUT', 'Cierre de sesion');
}
$_SESSION = array();
session_destroy();
header('Location: login.php' . (isset($_GET['timeout']) ? '?timeout=1' : ''));
exit;

