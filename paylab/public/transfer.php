<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
require_once dirname(__DIR__) . '/app/lib/money.php';
require_permission('CREATE_TRANSFER');
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        create_transfer($_SESSION['user_id'], trim($_POST['to_username']), cents($_POST['amount']), trim($_POST['description']));
        audit_log($_SESSION['user_id'], 'TRANSFER_CREATED', 'Transferencia enviada a ' . trim($_POST['to_username']));
        $msg = 'Transferencia completada.';
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}
include dirname(__DIR__) . '/app/views/header.php';
?>
<main class="shell">
    <section class="panel">
        <h1>Nueva transferencia</h1>
        <?php if ($msg): ?><div class="alert ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert error"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
        <form method="post">
            <label>Usuario destino</label>
            <input name="to_username" required>
            <label>Monto</label>
            <input name="amount" required placeholder="25.00">
            <label>Descripcion</label>
            <textarea name="description" required></textarea>
            <p><button type="submit">Enviar transferencia</button></p>
        </form>
    </section>
</main>
<?php include dirname(__DIR__) . '/app/views/footer.php'; ?>

