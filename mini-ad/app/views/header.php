<?php require_once dirname(__DIR__) . '/lib/ad.php'; ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title><?php echo html(config_value('app_name', 'Mini AD RRHH')); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><span>Mini</span> AD</a>
    <nav>
        <a href="index.php">Directorio</a>
    </nav>
</header>
<div class="session-strip">Mini Active Directory PHP conectado con PayLab. La reactivacion por vacaciones se valida automaticamente al abrir el panel.</div>
