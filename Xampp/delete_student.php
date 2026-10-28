<?php
require_once "db_mysqli.php";
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) { header("Location: students.php"); exit; }
$stmt = $conn->prepare("DELETE FROM students WHERE student_id = ?");
$stmt->bind_param("i", $id);
try {
    $stmt->execute();
    $message = $stmt->affected_rows > 0 ? "Student deleted successfully." : "No student was found to delete.";
} catch (mysqli_sql_exception $e) {
    $message = "Could not delete this student. The record may be linked to event registrations.";
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta http-equiv="refresh" content="2;url=students.php"><title>Delete Student</title><style>body{font-family:Arial;background:#f3f6fb;padding:30px}.card{max-width:600px;margin:auto;background:white;padding:25px;border-radius:10px}</style></head><body><div class="card"><h2><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></h2><p>Returning to student records...</p><p><a href="students.php">Back now</a></p></div></body></html>
