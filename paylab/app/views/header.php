<?php
require_once dirname(__DIR__) . '/lib/security.php';
$me = current_user();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars(config_value('app_name', 'PayLab')); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><span>Pay</span>Lab</a>
    <?php if ($me): ?>
        <nav>
            <a href="index.php">Inicio</a>
            <a href="transfer.php">Transferir</a>
            <a href="payment.php">Pagar</a>
            <?php if (has_permission('ADMIN_USERS')): ?><a href="admin_users.php">Usuarios</a><?php endif; ?>
            <?php if (has_permission('VIEW_AUDIT')): ?><a href="audit.php">Auditoria</a><?php endif; ?>
            <a href="logout.php">Salir</a>
        </nav>
    <?php endif; ?>
</header>
<?php if ($me): ?>
<div class="session-strip">Sesion activa para <?php echo htmlspecialchars($me['full_name']); ?>. Cierre automatico por 2 minutos de inactividad.</div>
<?php endif; ?>

