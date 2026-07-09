<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
start_secure_session();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $user = fetch_one('SELECT * FROM users WHERE username = ?', array($username));
    if ($user && $user['status'] === 'ACTIVE' && verify_password_hash($password, $user['password_hash'])) {
        if (!is_user_active_in_mini_ad($user)) {
            audit_log($user['id'], 'LOGIN_BLOCKED_BY_AD', 'Login bloqueado por estado no activo en Mini AD');
            $error = 'Usuario bloqueado por politica de Mini AD.';
        } else {
            $_SESSION = array();
            $_SESSION['pending_user_id'] = $user['id'];
            $_SESSION['mfa_challenge_id'] = create_mfa_challenge($user['id']);
            audit_log($user['id'], 'LOGIN_PASSWORD_OK', 'Credenciales correctas; 2FA requerido');
            header('Location: verify.php');
            exit;
        }
    } else {
        if ($user) {
            audit_log($user['id'], 'LOGIN_FAILED', 'Intento de inicio de sesion fallido');
        }
        $error = 'Usuario, clave o estado de cuenta no valido.';
    }
}
if (isset($_GET['blocked'])) {
    $error = 'Sesion cerrada: usuario deshabilitado por Mini AD.';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>PayLab - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<header class="topbar"><a class="brand" href="login.php"><span>Pay</span>Lab</a></header>
<main class="login-page">
    <section class="login-hero">
        <h1>Pagos y transferencias seguras</h1>
        <p>Laboratorio fintech con roles, auditoria, doble factor y cierre automatico por inactividad para controles ISO/IEC 27002.</p>
    </section>
    <section class="login-card">
        <h2>Ingresar</h2>
        <?php if (isset($_GET['timeout'])): ?><div class="alert error">Sesion cerrada por inactividad.</div><?php endif; ?>
        <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="post">
            <label>Usuario</label>
            <input name="username" autocomplete="username" required>
            <label>Contrasena</label>
            <input name="password" type="password" autocomplete="current-password" required>
            <p><button type="submit">Continuar</button></p>
        </form>
    </section>
</main>
</body>
</html>
