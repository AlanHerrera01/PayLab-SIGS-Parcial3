<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_active_ad_user();

$user_id = $_SESSION["user_id"];

$query = "SELECT * FROM users WHERE id=$user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

$tx_query = "
SELECT t.*, s.name AS sender_name, r.name AS receiver_name
FROM transactions t
JOIN users s ON t.sender_id = s.id
JOIN users r ON t.receiver_id = r.id
WHERE t.sender_id=$user_id OR t.receiver_id=$user_id
ORDER BY t.created_at DESC
";

$tx_result = mysqli_query($conn, $tx_query);
?>

<html>
<head>
<title>PayLab Dashboard</title>
<style>
body { font-family: Arial; background: #f3f6fb; margin: 0; }
.header { background: #003087; color: white; padding: 15px; }
.container { width: 850px; margin: 30px auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px #aaa; }
.balance { font-size: 30px; color: #0070ba; }
a.button { display: inline-block; background: #0070ba; color: white; padding: 10px; text-decoration: none; margin: 5px; border-radius: 4px; }
a.logout { background: #c00000; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { border: 1px solid #ccc; padding: 8px; }
th { background: #003087; color: white; }
</style>
</head>
<body>

<div class="header">
<h2>PayLab - Servicio Simulado de Pagos</h2>
</div>

<div class="container">
<h2>Bienvenido, <?php echo $user["name"]; ?></h2>
<p>Correo: <?php echo $user["email"]; ?></p>
<p>Rol: <?php echo $user["role"]; ?></p>

<p>Saldo disponible:</p>
<p class="balance">$<?php echo number_format($user["balance"], 2); ?></p>

<a class="button" href="transfer.php">Realizar transferencia</a>
<a class="button logout" href="logout.php">Cerrar sesion</a>

<h3>Historial de transacciones</h3>

<table>
<tr>
    <th>Fecha</th>
    <th>Emisor</th>
    <th>Receptor</th>
    <th>Monto</th>
    <th>Descripcion</th>
</tr>

<?php while ($tx = mysqli_fetch_assoc($tx_result)) { ?>
<tr>
    <td><?php echo $tx["created_at"]; ?></td>
    <td><?php echo $tx["sender_name"]; ?></td>
    <td><?php echo $tx["receiver_name"]; ?></td>
    <td>$<?php echo number_format($tx["amount"], 2); ?></td>
    <td><?php echo $tx["description"]; ?></td>
</tr>
<?php } ?>

</table>
</div>

</body>
</html>
