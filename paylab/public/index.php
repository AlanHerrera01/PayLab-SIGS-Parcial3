<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
require_once dirname(__DIR__) . '/app/lib/money.php';
require_login();
$me = current_user();
$account = user_account($me['id']);
$txs = fetch_all('SELECT t.*, a1.user_id AS from_user_id, a2.user_id AS to_user_id, u1.username AS from_username, u2.username AS to_username FROM transactions t LEFT JOIN accounts a1 ON a1.id = t.from_account_id LEFT JOIN accounts a2 ON a2.id = t.to_account_id LEFT JOIN users u1 ON u1.id = a1.user_id LEFT JOIN users u2 ON u2.id = a2.user_id WHERE a1.user_id = ? OR a2.user_id = ? ORDER BY t.created_at DESC LIMIT 12', array($me['id'], $me['id']));
include dirname(__DIR__) . '/app/views/header.php';
?>
<main class="shell">
    <section class="grid three">
        <div class="panel metric"><span>Saldo disponible</span><strong><?php echo money($account ? $account['balance_cents'] : 0); ?></strong></div>
        <div class="panel metric"><span>Cuenta</span><strong><?php echo htmlspecialchars($account ? $account['account_number'] : 'Sin cuenta'); ?></strong></div>
        <div class="panel metric"><span>Estado</span><strong><?php echo htmlspecialchars($me['status']); ?></strong></div>
    </section>
    <section class="grid two">
        <div class="panel">
            <h2>Movimientos recientes</h2>
            <table>
                <thead><tr><th>Fecha</th><th>Operacion</th><th>Detalle</th><th>Monto</th></tr></thead>
                <tbody>
                <?php foreach ($txs as $tx): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($tx['created_at']); ?></td>
                        <td><span class="status <?php echo htmlspecialchars($tx['status']); ?>"><?php echo htmlspecialchars($tx['type']); ?></span></td>
                        <td>
                            <?php
                            if ($tx['type'] === 'TRANSFER') {
                                echo 'De ' . htmlspecialchars($tx['from_username']) . ' a ' . htmlspecialchars($tx['to_username']);
                            } else {
                                echo 'Pago a ' . htmlspecialchars($tx['merchant_name']);
                            }
                            ?>
                            <br><?php echo htmlspecialchars($tx['description']); ?>
                        </td>
                        <td><?php echo money($tx['amount_cents']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$txs): ?><tr><td colspan="4">Sin movimientos todavia.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="panel">
            <h2>Acciones</h2>
            <p>Opera transferencias internas y pagos de laboratorio con auditoria completa.</p>
            <p><a class="button" href="transfer.php">Nueva transferencia</a> <a class="button muted" href="payment.php">Nuevo pago</a></p>
        </div>
    </section>
</main>
<?php include dirname(__DIR__) . '/app/views/footer.php'; ?>

