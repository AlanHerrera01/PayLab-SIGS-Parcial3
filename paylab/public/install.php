<?php
$config = require dirname(__DIR__) . '/app/config.php';
$message = '';
$error = '';

function run_sql_file($pdo, $file)
{
    $delimiter = ';';
    $buffer = '';
    $lines = file($file);

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '--') === 0) {
            continue;
        }
        if (stripos($trimmed, 'DELIMITER ') === 0) {
            $delimiter = trim(substr($trimmed, 10));
            continue;
        }

        $buffer .= $line . "\n";
        $buffer_trimmed = rtrim($buffer);
        if (substr($buffer_trimmed, -strlen($delimiter)) === $delimiter) {
            $sql = substr($buffer_trimmed, 0, -strlen($delimiter));
            $sql = trim($sql);
            if ($sql !== '') {
                $pdo->exec($sql);
            }
            $buffer = '';
        }
    }

    $sql = trim($buffer);
    if ($sql !== '') {
        $pdo->exec($sql);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $dsn = 'mysql:host=' . $config['db_host'] . ';charset=' . $config['db_charset'];
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ));

        run_sql_file($pdo, dirname(__DIR__) . '/database/schema.sql');
        run_sql_file($pdo, dirname(__DIR__) . '/database/seed.sql');

        $message = 'Base de datos paylab instalada correctamente.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Instalar PayLab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<header class="topbar"><a class="brand" href="login.php"><span>Pay</span>Lab</a></header>
<main class="shell">
    <section class="panel" style="max-width:680px;margin:40px auto;">
        <h1>Instalador de base de datos</h1>
        <p>Este instalador crea la base <strong>paylab</strong>, sus tablas, roles y usuarios iniciales usando los scripts de la carpeta <strong>database</strong>.</p>

        <?php if ($message): ?>
            <div class="alert ok"><?php echo htmlspecialchars($message); ?></div>
            <p><a class="button" href="login.php">Ir al login</a></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!$message): ?>
            <form method="post">
                <p><button type="submit">Crear base de datos ahora</button></p>
            </form>
        <?php endif; ?>

        <p>Conexion usada: <?php echo htmlspecialchars($config['db_user']); ?>@<?php echo htmlspecialchars($config['db_host']); ?></p>
    </section>
</main>
</body>
</html>

