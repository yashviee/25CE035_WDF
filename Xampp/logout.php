<?php
session_start();
require_once "db_mysqli.php";

// Remove persistent tokens for this account and clear remember-me cookie.
if (!empty($_SESSION["user_id"])) {
    $stmt = $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION["user_id"]);
    $stmt->execute();
}
if (isset($_COOKIE["remember_token"])) {
    setcookie("remember_token", "", [
        "expires" => time() - 3600,
        "path" => "/",
        "httponly" => true,
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "samesite" => "Lax"
    ]);
}
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();
header("Location: login.php?logged_out=1");
exit;
?>
