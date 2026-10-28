
<?php
require_once "auth.php";

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: student_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - StudentHub</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="admin-card">

        <h1>Admin Dashboard</h1>

        <p>
            Welcome,
            <?= htmlspecialchars($_SESSION["username"] ?? "Admin") ?>!
        </p>

        <p>You are logged in with the <strong>admin</strong> role.</p>

        <hr>

        <h2>Manage Accounts</h2>

        <div class="admin-options">

            <div class="admin-option">
                <h2>Admin Accounts</h2>
                <p>View the list of registered admin accounts.</p>

                <a class="admin-btn" href="admin_list.php">
                    View Admins
                </a>
            </div>

            <div class="admin-option">
                <h2>Event Management</h2>
                <p>Add, view, edit, and delete events, including poster uploads.</p>
                <a class="admin-btn" href="events.php">Manage Events</a>
            </div>

            <div class="admin-option">
                <h2>Student Accounts</h2>
                <p>View and manage student records.</p>

                <a class="admin-btn" href="students.php">
                    View Students
                </a>
            </div>

        </div>

        <p>
            <a class="admin-logout" href="logout.php">Log out</a>
        </p>

    </div>
</body>
</html>
