<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
start_secure_session();
if (empty($_SESSION['pending_user_id']) || empty($_SESSION['mfa_challenge_id'])) {
    header('Location: login.php');
    exit;
}
$pending_user = fetch_one('SELECT * FROM users WHERE id = ?', array($_SESSION['pending_user_id']));
if (!$pending_user || !is_user_active_in_mini_ad($pending_user)) {
    block_session_by_mini_ad(empty($_SESSION['pending_user_id']) ? null : $_SESSION['pending_user_id']);
}
$challenge = fetch_one('SELECT * FROM mfa_challenges WHERE id = ?', array($_SESSION['mfa_challenge_id']));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_mfa_challenge($_SESSION['mfa_challenge_id'], isset($_POST['answer']) ? $_POST['answer'] : '')) {
        $_SESSION['user_id'] = $_SESSION['pending_user_id'];
        $_SESSION['mfa_passed'] = true;
        $_SESSION['last_activity'] = time();
        unset($_SESSION['pending_user_id']);
        unset($_SESSION['mfa_challenge_id']);
        execute_sql('UPDATE users SET last_login_at = NOW() WHERE id = ?', array($_SESSION['user_id']));
        audit_log($_SESSION['user_id'], 'MFA_SUCCESS', 'Segundo factor aprobado');
        header('Location: index.php');
        exit;
    }
    audit_log($_SESSION['pending_user_id'], 'MFA_FAILED', 'Respuesta 2FA incorrecta');
    $error = 'Verificacion incorrecta o expirada.';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>PayLab - 2FA</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<header class="topbar"><a class="brand" href="login.php"><span>Pay</span>Lab</a></header>
<main class="shell">
    <section class="panel" style="max-width:520px;margin:40px auto;">
        <h1>Verificacion de dos pasos</h1>
        <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="post">
            <label><?php echo htmlspecialchars($challenge ? $challenge['challenge_text'] : 'Desafio no disponible'); ?></label>
            <input name="answer" inputmode="numeric" required autofocus>
            <p><button type="submit">Verificar</button></p>
        </form>
    </section>
</main>
</body>
</html>
