<?php
session_start();
require_once "db_mysqli.php";

$timeoutSeconds = 900; // 15 minutes
if (isset($_SESSION["last_activity"]) && time() - $_SESSION["last_activity"] > $timeoutSeconds) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    session_start();
    $timeoutMessage = "Your session expired due to inactivity. Please log in again.";
} else {
    $timeoutMessage = "";
}
$_SESSION["last_activity"] = time();

function redirectByRole($role) {
    if ($role === "admin") {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: student_dashboard.php");
    }
    exit;
}

// Restore login from remember-me cookie, if available.
if (!isset($_SESSION["user_id"]) && !empty($_COOKIE["remember_token"])) {
    $parts = explode(":", $_COOKIE["remember_token"], 2);
    if (count($parts) === 2 && ctype_digit($parts[0])) {
        $userId = (int)$parts[0];
        $tokenHash = hash("sha256", $parts[1]);
        $stmt = $conn->prepare("SELECT u.user_id, u.username, u.email, u.role FROM users u
            JOIN remember_tokens t ON t.user_id = u.user_id
            WHERE u.user_id = ? AND t.token_hash = ? AND t.expires_at > NOW() LIMIT 1");
        $stmt->bind_param("is", $userId, $tokenHash);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user) {
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int)$user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];
            $_SESSION["last_activity"] = time();
            redirectByRole($user["role"]);
        }
    }
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
        $error = "Enter a valid email and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, username, email, password_hash, role FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user["password_hash"])) {
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int)$user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];
            $_SESSION["last_activity"] = time();

            if (!empty($_POST["remember"])) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash("sha256", $rawToken);
                $expires = date("Y-m-d H:i:s", time() + (30 * 24 * 60 * 60));
                $save = $conn->prepare("INSERT INTO remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
                $save->bind_param("iss", $user["user_id"], $tokenHash, $expires);
                $save->execute();
                $cookieValue = $user["user_id"] . ":" . $rawToken;
                setcookie("remember_token", $cookieValue, [
                    "expires" => time() + (30 * 24 * 60 * 60),
                    "path" => "/",
                    "httponly" => true,
                    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
                    "samesite" => "Lax"
                ]);
            }
            redirectByRole($user["role"]);
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>StudentHub Secure Login</title>
<style>
body{font-family:Arial,sans-serif;background:#f2f5fa;margin:0;padding:30px}
.card{max-width:420px;margin:35px auto;background:white;padding:28px;border-radius:12px;box-shadow:0 4px 18px #0001}
h1{margin-top:0;color:#243b63}label{display:block;margin-top:14px;font-weight:bold}
input[type=email],input[type=password]{width:100%;box-sizing:border-box;padding:11px;margin-top:6px;border:1px solid #ccd3df;border-radius:6px}
button{width:100%;padding:12px;margin-top:20px;background:#2458a6;color:white;border:0;border-radius:6px;cursor:pointer}
.error{background:#ffe8e8;color:#9b1c1c;padding:10px;border-radius:6px}.notice{color:#725500}
</style>
</head>
<body><div class="card">
<h1>StudentHub Login</h1>
<?php if ($timeoutMessage !== ""): ?><p class="notice"><?= htmlspecialchars($timeoutMessage) ?></p><?php endif; ?>
<?php if ($error !== ""): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post" action="login.php">
<label for="email">Email</label><input id="email" type="email" name="email" required>
<label for="password">Password</label><input id="password" type="password" name="password" required>
<p><label style="font-weight:normal"><input type="checkbox" name="remember" value="1"> Remember me for 30 days</label></p>
<button type="submit">Log In</button>
</form>
</div></body></html>
