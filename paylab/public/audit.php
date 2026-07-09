<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
require_permission('VIEW_AUDIT');
$logs = fetch_all('SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 100');
include dirname(__DIR__) . '/app/views/header.php';
?>
<main class="shell">
    <section class="panel">
        <h1>Auditoria</h1>
        <table>
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Evento</th><th>IP</th><th>Detalle</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['created_at']); ?></td>
                    <td><?php echo htmlspecialchars($log['username']); ?></td>
                    <td><?php echo htmlspecialchars($log['event_type']); ?></td>
                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                    <td><?php echo htmlspecialchars($log['message']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>
<?php include dirname(__DIR__) . '/app/views/footer.php'; ?>

