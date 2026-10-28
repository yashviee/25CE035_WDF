<?php
require_once "db_mysqli.php";
$q = trim($_GET["q"] ?? "");
$department = trim($_GET["department"] ?? "");
$where=[]; $params=[]; $types="";
if ($q !== "") { $where[]="(full_name LIKE ? OR email LIKE ? OR department LIKE ?)"; $like="%".$q."%"; array_push($params,$like,$like,$like); $types.="sss"; }
if ($department !== "") { $where[]="department = ?"; $params[]=$department; $types.="s"; }
$sql="SELECT student_id, full_name, email, department FROM students".($where?" WHERE ".implode(" AND ",$where):"")." ORDER BY full_name";
$stmt=$conn->prepare($sql); if($types!=="") $stmt->bind_param($types,...$params); $stmt->execute(); $result=$stmt->get_result();
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=studenthub_students.csv");
$out=fopen("php://output","w");
fputcsv($out,["Student ID","Full Name","Email","Course / Department"]);
while($row=$result->fetch_assoc()) fputcsv($out,$row);
fclose($out); exit;
