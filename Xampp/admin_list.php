
<?php
require_once "auth.php";

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: student_dashboard.php");
    exit;
}

require_once "db_mysqli.php";

$sql = "SELECT user_id, username, email, role
        FROM users
        WHERE role = 'admin'
        ORDER BY user_id ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Accounts - StudentHub</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="admin-container">

        <h1>Admin Accounts</h1>

        <p>List of registered administrator accounts.</p>

        <a class="admin-btn" href="admin_dashboard.php">
            Back to Dashboard
        </a>

        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                </tr>
            </thead>

            <tbody>
                <?php if (mysqli_num_rows($result) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                        <tr>
                            <td><?= htmlspecialchars($row["user_id"]) ?></td>
                            <td><?= htmlspecialchars($row["username"]) ?></td>
                            <td><?= htmlspecialchars($row["email"]) ?></td>
                            <td><?= htmlspecialchars($row["role"]) ?></td>
                        </tr>
                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No admin accounts found.
                        </td>
                    </tr>

                <?php } ?>
            </tbody>
        </table>

    </div>
</body>
</html>
