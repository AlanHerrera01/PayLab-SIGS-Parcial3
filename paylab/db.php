<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "paylab_db";
$ad_dbname = "mini_ad_rrhh";

$conn = mysqli_connect($host, $user, $pass, $dbname);
$ad_conn = mysqli_connect($host, $user, $pass, $ad_dbname);

if (!$conn) {
    die("Error de conexion: " . mysqli_connect_error());
}

if (!$ad_conn) {
    die("Error de conexion con Mini AD: " . mysqli_connect_error());
}

function get_ad_user_for_paylab($paylab_user_id, $email) {
    global $ad_conn;

    $query = "
        SELECT id, username, full_name, email, role, status
        FROM employees
        WHERE paylab_user_id = ? OR email = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($ad_conn, $query);
    mysqli_stmt_bind_param($stmt, "is", $paylab_user_id, $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result);
}

function is_paylab_user_active_in_ad($paylab_user_id, $email) {
    $ad_user = get_ad_user_for_paylab($paylab_user_id, $email);

    if (!$ad_user) {
        return false;
    }

    return $ad_user["status"] === "ACTIVO";
}

function require_active_ad_user() {
    if (!isset($_SESSION["user_id"]) || !isset($_SESSION["email"])) {
        header("Location: login.php");
        exit();
    }

    $ad_user = get_ad_user_for_paylab($_SESSION["user_id"], $_SESSION["email"]);

    if (!$ad_user || $ad_user["status"] !== "ACTIVO") {
        session_unset();
        session_destroy();
        header("Location: login.php?blocked=1");
        exit();
    }

    $_SESSION["ad_user_id"] = $ad_user["id"];
    $_SESSION["ad_role"] = $ad_user["role"];
}
?>
