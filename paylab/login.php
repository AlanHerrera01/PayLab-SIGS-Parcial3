<?php
session_start();
include "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $query = "SELECT * FROM users WHERE email = ? AND password = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ss", $email, $password);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        $ad_user = get_ad_user_for_paylab($user["id"], $user["email"]);

        if (!$ad_user || $ad_user["status"] !== "ACTIVO") {
            $error = "Usuario bloqueado por politica de acceso.";
        } else {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];
            $_SESSION["ad_user_id"] = $ad_user["id"];
            $_SESSION["ad_role"] = $ad_user["role"];

            header("Location: dashboard.php");
            exit();
        }
    } else {
        $error = "Correo o contrasena incorrectos.";
    }
}

if (isset($_GET["blocked"])) {
    $error = "Sesion cerrada: el usuario fue deshabilitado en Mini AD.";
}
?>

<html>
<head>
<title>PayLab Login</title>
<style>
body { font-family: Arial; background: #eef3fb; }
.box { width: 380px; margin: 80px auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px #aaa; }
h1, h2 { color: #003087; text-align: center; }
input { width: 100%; padding: 10px; margin-top: 10px; box-sizing: border-box; }
button { width: 100%; padding: 10px; margin-top: 15px; background: #0070ba; color: white; border: none; cursor: pointer; }
.error { color: red; text-align: center; }
.demo { background: #f4f4f4; padding: 10px; margin-top: 15px; font-size: 13px; }
</style>
</head>
<body>

<div class="box">
<h1>PayLab</h1>
<h2>Login</h2>

<?php if ($error != "") { echo "<p class='error'>$error</p>"; } ?>

<form method="POST">
    <input type="text" name="email" placeholder="Correo" required>
    <input type="password" name="password" placeholder="Contrasena" required>
    <button type="submit">Ingresar</button>
</form>

<div class="demo">
<b>Usuarios de prueba:</b><br>
admin@paylab.local / admin123<br>
juan@paylab.local / juan123<br>
maria@paylab.local / maria123
</div>
</div>

</body>
</html>
