<?php
require_once "auth.php";
if (($_SESSION["role"] ?? "") !== "student") {
    header("Location: admin_dashboard.php");
    exit;
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Student Dashboard</title>
<style>body{font-family:Arial;background:#f2f5fa;padding:30px}.card{max-width:650px;margin:auto;background:white;padding:25px;border-radius:10px}a{color:#2458a6}</style></head>
<body><div class="card"><h1>Student Dashboard</h1>
<p>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>!</p>
<p>You are logged in with the <strong>student</strong> role.</p>
<p><a href="logout.php">Log out</a></p></div></body></html>
