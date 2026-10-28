<?php
require_once "db_mysqli.php";
$message = "";
$messageType = "success";
if (isset($_GET["updated"])) $message = "Student updated successfully.";

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $department = trim($_POST["department"] ?? "");

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || $department === "") {
        $message = "Please enter a name, valid email, and course/department.";
        $messageType = "error";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO students (full_name, email, department) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $department);
            $stmt->execute();
            $message = "Student added successfully.";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $message = "A student with this email already exists.";
            } else {
                $message = "Could not add student. Please check the entered details.";
            }
            $messageType = "error";
        }
    }
}

$q = trim($_GET["q"] ?? "");
$departmentFilter = trim($_GET["department"] ?? "");
$page = max(1, (int)($_GET["page"] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
$types = "";
if ($q !== "") {
    $where[] = "(full_name LIKE ? OR email LIKE ? OR department LIKE ?)";
    $like = "%" . $q . "%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= "sss";
}
if ($departmentFilter !== "") {
    $where[] = "department = ?";
    $params[] = $departmentFilter;
    $types .= "s";
}
$whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

$countSql = "SELECT COUNT(*) AS total FROM students" . $whereSql;
$countStmt = $conn->prepare($countSql);
if ($types !== "") $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$total = (int)$countStmt->get_result()->fetch_assoc()["total"];
$totalPages = max(1, (int)ceil($total / $perPage));

$listSql = "SELECT student_id, full_name, email, department FROM students" . $whereSql . " ORDER BY student_id DESC LIMIT ? OFFSET ?";
$listStmt = $conn->prepare($listSql);
$listTypes = $types . "ii";
$listParams = $params;
$listParams[] = $perPage;
$listParams[] = $offset;
$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();
$students = $listStmt->get_result();

$departments = $conn->query("SELECT DISTINCT department FROM students ORDER BY department");
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>StudentHub Student Management</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;background:#f3f6fb;margin:0;padding:24px;color:#243047}.wrap{max-width:1100px;margin:auto}.panel{background:#fff;padding:22px;border-radius:12px;margin-bottom:20px;box-shadow:0 3px 14px #172b4d0c}h1{margin:0 0 8px;color:#234b86}.muted{color:#64748b}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}input,select{width:100%;padding:11px;border:1px solid #ccd5e2;border-radius:7px;margin-top:5px}label{font-weight:bold;font-size:14px}button,.btn{display:inline-block;padding:10px 14px;border:0;border-radius:7px;background:#2458a6;color:#fff;text-decoration:none;cursor:pointer;font-size:14px}.secondary{background:#64748b}.edit{background:#0f766e}.delete{background:#b42318}.message{padding:12px;border-radius:7px;margin:12px 0}.success{background:#e7f8ed;color:#17663a}.error{background:#ffebeb;color:#9c1c1c}.tablewrap{overflow-x:auto}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:12px;border-bottom:1px solid #e5eaf1}th{background:#f7f9fc}td.actions{white-space:nowrap}.actions a{margin-right:5px}.pagination{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}.pagination a{padding:8px 12px;border:1px solid #d6deea;border-radius:6px;text-decoration:none;color:#2458a6}.pagination .current{background:#2458a6;color:#fff}small{font-weight:normal}@media(max-width:600px){body{padding:12px}.panel{padding:15px}}
</style></head><body><div class="wrap">
<div class="panel"><h1>StudentHub — Student Management</h1><p class="muted">Add, view, edit, delete, search and filter student records.</p></div>
<?php if ($message !== ""): ?><div class="message <?= h($messageType) ?>"><?= h($message) ?></div><?php endif; ?>
<div class="panel"><h2>Add Student</h2>
<form method="post" action="students.php"><input type="hidden" name="action" value="add">
<div class="grid"><div><label>Full Name</label><input name="full_name" required maxlength="100"></div>
<div><label>Email</label><input type="email" name="email" required maxlength="120"></div>
<div><label>Course / Department</label><input name="department" required maxlength="80" placeholder="e.g. Information Technology"></div></div>
<p><button type="submit">Add Student</button></p></form></div>
<div class="panel"><h2>Search and Filter</h2>
<form method="get" action="students.php"><div class="grid"><div><label>Search name, email or course</label><input name="q" value="<?= h($q) ?>" placeholder="Type to search..."></div>
<div><label>Filter by course / department</label><select name="department"><option value="">All courses</option><?php while($d=$departments->fetch_assoc()): ?><option value="<?= h($d["department"]) ?>" <?= $departmentFilter===$d["department"]?"selected":"" ?>><?= h($d["department"]) ?></option><?php endwhile; ?></select></div></div><p><button type="submit">Search / Filter</button> <a class="btn secondary" href="students.php">Clear</a> <a class="btn edit" href="export_students.php?q=<?= urlencode($q) ?>&department=<?= urlencode($departmentFilter) ?>">Export CSV</a></p></form></div>
<div class="panel"><h2>Student Records</h2><p class="muted">Found <?= $total ?> record(s). Showing page <?= min($page,$totalPages) ?> of <?= $totalPages ?>.</p>
<div class="tablewrap"><table><thead><tr><th>ID</th><th>Full Name</th><th>Email</th><th>Course / Department</th><th>Actions</th></tr></thead><tbody>
<?php if ($students->num_rows === 0): ?><tr><td colspan="5">No students found.</td></tr><?php else: while($s=$students->fetch_assoc()): ?>
<tr><td><?= (int)$s["student_id"] ?></td><td><?= h($s["full_name"]) ?></td><td><?= h($s["email"]) ?></td><td><?= h($s["department"]) ?></td><td class="actions"><a class="btn edit" href="edit_student.php?id=<?= (int)$s["student_id"] ?>">Edit</a> <a class="btn delete" href="delete_student.php?id=<?= (int)$s["student_id"] ?>" onclick="return confirm('Are you sure you want to delete this student?')">Delete</a></td></tr>
<?php endwhile; endif; ?></tbody></table></div>
<div class="pagination"><?php for($i=1;$i<=$totalPages;$i++): ?><a class="<?= $i===$page?'current':'' ?>" href="?q=<?= urlencode($q) ?>&department=<?= urlencode($departmentFilter) ?>&page=<?= $i ?>"><?= $i ?></a><?php endfor; ?></div>
</div></div></body></html>
