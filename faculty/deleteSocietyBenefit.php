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
$subject = $_GET['subject'] ?? '';
$semester = $_GET['semester'] ?? '';
$course = $_GET['course'] ?? '';
$sectionsGET = $_GET['section'] ?? '';
$sections = !empty($sectionsGET) ? json_decode($sectionsGET, true) : [];

if(empty($subject)) {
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
$sql = "DELETE FROM society_benefit
        WHERE teacherId = ? AND subject = ? AND status = 'Current' $semesterFilter $courseFilter $sectionFilter";
$stmt = $conn->prepare($sql);
$params = [$teacherId, $subject];
$types = "is";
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
  $_SESSION['success'] = "Benefits records deleted successfully.";
} else {
  $_SESSION['error'] = "Error deleting benefit records: " . $stmt->error;
}
$stmt->close();
header("Location: dashboard.php");
exit();
?>