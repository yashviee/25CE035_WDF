<?php
require_once "db_mysqli.php";
function h($v){return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");}
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) { header("Location: students.php"); exit; }
$stmt = $conn->prepare("SELECT student_id, full_name, email, department FROM students WHERE student_id = ?");
$stmt->bind_param("i", $id); $stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
if (!$student) { exit("Student record not found."); }
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $department = trim($_POST["department"] ?? "");
    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || $department === "") {
        $message = "Please enter a name, valid email, and course/department.";
    } else {
        try {
            $update = $conn->prepare("UPDATE students SET full_name = ?, email = ?, department = ? WHERE student_id = ?");
            $update->bind_param("sssi", $name, $email, $department, $id); $update->execute();
            header("Location: students.php?updated=1"); exit;
        } catch (mysqli_sql_exception $e) {
            $message = $e->getCode() === 1062 ? "That email is already used by another student." : "Update failed. Please check the details.";
        }
    }
    $student["full_name"]=$name; $student["email"]=$email; $student["department"]=$department;
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Student</title><style>body{font-family:Arial;background:#f3f6fb;padding:25px}.card{max-width:600px;margin:auto;background:#fff;padding:24px;border-radius:12px}label{display:block;margin-top:14px;font-weight:bold}input{width:100%;box-sizing:border-box;padding:11px;margin-top:6px;border:1px solid #ccd5e2;border-radius:6px}button,a{display:inline-block;padding:11px 15px;margin-top:18px;border:0;border-radius:6px;background:#2458a6;color:#fff;text-decoration:none;cursor:pointer}.error{background:#ffebeb;color:#9c1c1c;padding:10px}</style></head><body><div class="card"><h1>Edit Student</h1>
<?php if($message!==""): ?><p class="error"><?= h($message) ?></p><?php endif; ?>
<form method="post"><label>Full Name</label><input name="full_name" maxlength="100" required value="<?= h($student["full_name"]) ?>"><label>Email</label><input type="email" name="email" maxlength="120" required value="<?= h($student["email"]) ?>"><label>Course / Department</label><input name="department" maxlength="80" required value="<?= h($student["department"]) ?>"><button type="submit">Save Changes</button> <a href="students.php">Cancel</a></form></div></body></html>
