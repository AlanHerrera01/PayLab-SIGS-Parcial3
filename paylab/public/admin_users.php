<?php
require_once dirname(__DIR__) . '/app/lib/security.php';
require_permission('ADMIN_USERS');
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['action'] === 'create') {
            execute_sql('INSERT INTO users (username, full_name, email, password_hash, status) VALUES (?, ?, ?, ?, ?)', array(trim($_POST['username']), trim($_POST['full_name']), trim($_POST['email']), hash_for_storage($_POST['password']), $_POST['status']));
            $user_id = db()->lastInsertId();
            execute_sql('INSERT INTO accounts (user_id, account_number, balance_cents) VALUES (?, ?, ?)', array($user_id, 'LAB-' . str_pad($user_id, 6, '0', STR_PAD_LEFT), cents($_POST['balance'])));
            execute_sql('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', array($user_id, $_POST['role_id']));
            audit_log($_SESSION['user_id'], 'USER_CREATED', 'Usuario creado: ' . trim($_POST['username']));
            $msg = 'Usuario creado.';
        } elseif ($_POST['action'] === 'status') {
            execute_sql('UPDATE users SET status = ? WHERE id = ?', array($_POST['status'], $_POST['user_id']));
            audit_log($_SESSION['user_id'], 'USER_STATUS_CHANGED', 'Estado actualizado para usuario #' . (int) $_POST['user_id']);
            $msg = 'Estado actualizado.';
        }
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}
$users = fetch_all('SELECT u.*, GROUP_CONCAT(r.name SEPARATOR ", ") AS roles FROM users u LEFT JOIN user_roles ur ON ur.user_id = u.id LEFT JOIN roles r ON r.id = ur.role_id GROUP BY u.id ORDER BY u.created_at DESC');
$roles = fetch_all('SELECT * FROM roles ORDER BY name');
include dirname(__DIR__) . '/app/views/header.php';
?>
<main class="shell">
    <section class="grid two">
        <div class="panel">
            <h1>Usuarios y roles</h1>
            <?php if ($msg): ?><div class="alert ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
            <?php if ($err): ?><div class="alert error"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
            <table>
                <thead><tr><th>Usuario</th><th>Correo</th><th>Roles</th><th>Estado</th><th>Accion</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['username']); ?><br><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['roles']); ?></td>
                        <td><span class="status <?php echo htmlspecialchars($u['status']); ?>"><?php echo htmlspecialchars($u['status']); ?></span></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="user_id" value="<?php echo (int) $u['id']; ?>">
                                <select name="status">
                                    <option>ACTIVE</option><option>SUSPENDED</option><option>DISABLED</option>
                                </select>
                                <button type="submit">Guardar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="panel">
            <h2>Crear usuario</h2>
            <form method="post">
                <input type="hidden" name="action" value="create">
                <label>Usuario</label><input name="username" required>
                <label>Nombre completo</label><input name="full_name" required>
                <label>Correo</label><input name="email" type="email" required>
                <label>Contrasena inicial</label><input name="password" type="password" required>
                <label>Rol</label>
                <select name="role_id"><?php foreach ($roles as $r): ?><option value="<?php echo (int) $r['id']; ?>"><?php echo htmlspecialchars($r['name']); ?></option><?php endforeach; ?></select>
                <label>Estado</label><select name="status"><option>ACTIVE</option><option>SUSPENDED</option><option>DISABLED</option></select>
                <label>Saldo inicial</label><input name="balance" value="100.00">
                <p><button type="submit">Crear</button></p>
            </form>
        </div>
    </section>
</main>
<?php include dirname(__DIR__) . '/app/views/footer.php'; ?>

