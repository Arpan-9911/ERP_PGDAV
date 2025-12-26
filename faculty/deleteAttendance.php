<?php
session_start();
if(!isset($_SESSION['staff'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
include_once '../includes/checkStatus.php';
$teacherId = $_SESSION['staff'];

// Handle deletion of attendance records
$date = $_GET['date'] ?? '';
$createdAt = $_GET['createdAt'] ?? '';
$subject = $_GET['subject'] ?? '';
$classType = $_GET['classType'] ?? 'Theory';
$semester = $_GET['semester'] ?? '';
$course = $_GET['course'] ?? '';
$sectionsGET = $_GET['section'] ?? '';
$sections = !empty($sectionsGET) ? json_decode($sectionsGET, true) : [];

if(empty($date) || empty($createdAt) || empty($subject) || empty($classType)) {
  $_SESSION['error'] = "Invalid parameters for deletion.";
  header("Location: dashboard.php");
  exit();
}

$courseFilter = !empty($course) ? " AND course = ?" : "";
$semesterFilter = !empty($semester) ? " AND semester = ?" : "";
$sectionFilter = "";
$sectionParams = [];
if(!empty($sections)){
  $placeholders = implode(',', array_fill(0, count($sections), '?'));
  $sectionFilter = " AND section IN ($placeholders)";
  $sectionParams = $sections;
}

// Prepare the SQL to delete attendance records
$sql = "DELETE FROM attendance
        WHERE teacherId = ? AND subject = ? AND classType = ? AND date = ? AND createdAt = ? AND status = 'Current' $semesterFilter $courseFilter $sectionFilter";
$stmt = $conn->prepare($sql);
$params = [$teacherId, $subject, $classType, $date, $createdAt];
$types = "issss";
if(!empty($semester)){
  $params[] = $semester;
  $types .= "s";
}
if(!empty($course)){
  $params[] = $course;
  $types .= "s";
}
if(!empty($sections)){
  foreach ($sections as $sec) {
    $params[] = $sec;
    $types .= "s";
  }
}
$stmt->bind_param($types, ...$params);
if($stmt->execute()){
  $_SESSION['success'] = "Attendance records deleted successfully.";
} else {
  $_SESSION['error'] = "Error deleting attendance records: " . $stmt->error;
}
$stmt->close();
header("Location: dashboard.php");
exit();
?>