<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_active_ad_user();

$message = "";
$user_id = $_SESSION["user_id"];

$users_query = "SELECT id, name, email FROM users WHERE id != $user_id";
$users_result = mysqli_query($conn, $users_query);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $receiver_id = $_POST["receiver_id"];
    $amount = $_POST["amount"];
    $description = $_POST["description"];

    $sender_query = "SELECT * FROM users WHERE id=$user_id";
    $sender_result = mysqli_query($conn, $sender_query);
    $sender = mysqli_fetch_assoc($sender_result);

    if ($amount <= 0) {
        $message = "El monto debe ser mayor a cero.";
    } else if ($sender["balance"] < $amount) {
        $message = "Saldo insuficiente.";
    } else {
        mysqli_query($conn, "UPDATE users SET balance = balance - $amount WHERE id=$user_id");
        mysqli_query($conn, "UPDATE users SET balance = balance + $amount WHERE id=$receiver_id");

        $insert = "INSERT INTO transactions (sender_id, receiver_id, amount, description)
                   VALUES ($user_id, $receiver_id, $amount, '$description')";
        mysqli_query($conn, $insert);

        $message = "Transferencia realizada correctamente.";
    }
}
?>

<html>
<head>
<title>Transferencia PayLab</title>
<style>
body { font-family: Arial; background: #eef3fb; }
.box { width: 500px; margin: 70px auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px #aaa; }
h1 { color: #003087; }
input, select { width: 100%; padding: 10px; margin-top: 10px; box-sizing: border-box; }
button { width: 100%; padding: 10px; margin-top: 15px; background: #0070ba; color: white; border: none; cursor: pointer; }
.message { background: #e7f0ff; padding: 10px; margin-bottom: 10px; }
</style>
</head>
<body>

<div class="box">
<h1>Realizar transferencia</h1>

<?php if ($message != "") { echo "<div class='message'>$message</div>"; } ?>

<form method="POST">
    <label>Enviar a:</label>
    <select name="receiver_id" required>
        <?php while ($u = mysqli_fetch_assoc($users_result)) { ?>
            <option value="<?php echo $u["id"]; ?>">
                <?php echo $u["name"] . " - " . $u["email"]; ?>
            </option>
        <?php } ?>
    </select>

    <input type="number" step="0.01" name="amount" placeholder="Monto" required>
    <input type="text" name="description" placeholder="Descripcion">

    <button type="submit">Enviar dinero</button>
</form>

<br>
<a href="dashboard.php">Volver al panel</a>
</div>

</body>
</html>
