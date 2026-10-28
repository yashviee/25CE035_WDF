<?php
require_once "db.php";

try {
    $stmt = $pdo->prepare(
        "SELECT s.full_name, s.email, e.event_name
         FROM registrations r
         JOIN students s ON r.student_id = s.student_id
         JOIN events e ON r.event_id = e.event_id
         WHERE s.email = :email"
    );

    $email = "aarav@example.com";
    $stmt->execute(["email" => $email]);
    $registrations = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Could not retrieve registration records.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentHub Database Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 760px; margin: 40px auto; padding: 20px; }
        h1 { color: #244a7c; }
        .success { padding: 12px; background: #e8f7e8; border: 1px solid #70b870; border-radius: 6px; }
        table { border-collapse: collapse; width: 100%; margin-top: 18px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #f2f4f7; }
    </style>
</head>
<body>
    <h1>StudentHub Database Test</h1>
    <p class="success">Database connected successfully using PHP PDO!</p>
    <h2>Prepared Statement Result</h2>
    <?php if ($registrations): ?>
        <table>
            <tr><th>Student</th><th>Email</th><th>Event</th></tr>
            <?php foreach ($registrations as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row["full_name"], ENT_QUOTES, "UTF-8") ?></td>
                    <td><?= htmlspecialchars($row["email"], ENT_QUOTES, "UTF-8") ?></td>
                    <td><?= htmlspecialchars($row["event_name"], ENT_QUOTES, "UTF-8") ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No registrations found for this email. Import the sample data in studenthub.sql.</p>
    <?php endif; ?>
</body>
</html>
