<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
require_once dirname(__DIR__) . '/app/lib/money.php';
require_permission('CREATE_PAYMENT');
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        create_payment($_SESSION['user_id'], trim($_POST['merchant']), cents($_POST['amount']), trim($_POST['description']));
        audit_log($_SESSION['user_id'], 'PAYMENT_CREATED', 'Pago enviado a ' . trim($_POST['merchant']));
        $msg = 'Pago completado.';
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}
include dirname(__DIR__) . '/app/views/header.php';
?>
<main class="shell">
    <section class="panel">
        <h1>Nuevo pago</h1>
        <?php if ($msg): ?><div class="alert ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert error"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
        <form method="post">
            <label>Comercio</label>
            <input name="merchant" required placeholder="QR Market Demo">
            <label>Monto</label>
            <input name="amount" required placeholder="12.50">
            <label>Concepto</label>
            <textarea name="description" required></textarea>
            <p><button type="submit">Pagar</button></p>
        </form>
    </section>
</main>
<?php include dirname(__DIR__) . '/app/views/footer.php'; ?>

