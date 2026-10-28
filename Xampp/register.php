<?php
require_once "db_mysqli.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usernameInput = trim($_POST["username"] ?? "");
    $emailInput = trim($_POST["email"] ?? "");
    $passwordInput = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $usernameInput)) {
        $message = "Username must be 3–50 characters and use only letters, numbers, or underscores.";
        $messageType = "error";
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";
    } elseif (strlen($passwordInput) < 8) {
        $message = "Password must be at least 8 characters long.";
        $messageType = "error";
    } elseif ($passwordInput !== $confirmPassword) {
        $message = "Passwords do not match.";
        $messageType = "error";
    } else {
        try {
            $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? OR username = ? LIMIT 1");
            $check->bind_param("ss", $emailInput, $usernameInput);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = "That email or username is already registered.";
                $messageType = "error";
            } else {
                $hashedPassword = password_hash($passwordInput, PASSWORD_DEFAULT);
                $insert = $conn->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
                $insert->bind_param("sss", $usernameInput, $emailInput, $hashedPassword);
                $insert->execute();
                $message = "Registration successful! Your account has been created.";
                $messageType = "success";
            }
            $check->close();
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            if ((int)$e->getCode() === 1062) {
                $message = "That email or username is already registered.";
            } else {
                $message = "Registration could not be completed. Please try again.";
            }
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StudentHub Registration</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;background:#f3f6fa;margin:0;padding:30px 16px;color:#222}
main{max-width:480px;margin:20px auto}h1{color:#244a7c}form,.list{background:white;padding:24px;border-radius:10px;box-shadow:0 2px 10px #00000012;margin-bottom:22px}
label{display:block;margin-top:14px;font-weight:bold}input{width:100%;padding:11px;margin-top:6px;border:1px solid #bbb;border-radius:5px;font-size:16px}
button{width:100%;margin-top:22px;background:#244a7c;color:white;border:0;padding:12px;border-radius:5px;font-size:16px;cursor:pointer}
.success,.error{padding:12px;border-radius:5px;margin-bottom:14px}.success{background:#e8f7e8;border:1px solid #70b870}.error{background:#fdeaea;border:1px solid #d66}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #ddd;padding:8px;text-align:left;overflow-wrap:anywhere}th{background:#eef1f5}
</style>
</head>
<body>
<main>
<h1>StudentHub Registration</h1>
<p>Create an account. Your password is stored securely as a hash.</p>
<?php if ($message !== ""): ?>
<div class="<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<form method="POST" action="register.php" onsubmit="return validateForm()">
<label for="username">Username</label>
<input id="username" name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_]{3,50}" autocomplete="username">
<label for="email">Email</label>
<input id="email" type="email" name="email" required maxlength="120" autocomplete="email">
<label for="password">Password</label>
<input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
<label for="confirm_password">Confirm Password</label>
<input id="confirm_password" type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
<button type="submit">Register</button>
</form>
<section class="list">
<h2>Registered Accounts</h2>
<?php
$result = $conn->query("SELECT user_id, username, email, created_at FROM users ORDER BY user_id DESC");
if ($result->num_rows > 0):
?>
<table><thead><tr><th>ID</th><th>Username</th><th>Email</th></tr></thead><tbody>
<?php while ($row = $result->fetch_assoc()): ?>
<tr><td><?= (int)$row["user_id"] ?></td><td><?= htmlspecialchars($row["username"], ENT_QUOTES, "UTF-8") ?></td><td><?= htmlspecialchars($row["email"], ENT_QUOTES, "UTF-8") ?></td></tr>
<?php endwhile; ?>
</tbody></table>
<?php else: ?><p>No registered accounts yet.</p><?php endif; ?>
</section>
</main>
<script>
function validateForm(){
 const password=document.getElementById("password").value;
 const confirmPassword=document.getElementById("confirm_password").value;
 if(password.length<8){alert("Password must be at least 8 characters long.");return false;}
 if(password!==confirmPassword){alert("Passwords do not match.");return false;}
 return true;
}
</script>
</body>
</html>