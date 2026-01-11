<?php
include '../includes/db.php';

$roll = $_POST['rollNo'] ?? '';
$semester = $_POST['semester'] ?? '';
$subject = $_POST['subject'] ?? '';
$course = $_POST['course'] ?? '';
$year = $_POST['academicYear'] ?? '';

if(empty($roll) || empty($semester) || empty($subject) || empty($course) || empty($year)) {
  echo 'error';
  exit();
}

$attendance = $_POST['attendance'] ?? 0;
$test = $_POST['test'] ?? 0;
$assignment = $_POST['assignment'] ?? 0;

$stmt = $conn->prepare("
  UPDATE ia 
  SET attendance = ?, test = ?, assignment = ?
  WHERE rollNo = ? AND subject = ? AND semester = ? AND academicYear = ?
");
$stmt->bind_param(
  "dddssis",
  $attendance,
  $test,
  $assignment,
  $roll,
  $subject,
  $semester,
  $year
);
$stmt->execute();
$stmt->close();

$ca = $_POST['ca'] ?? 0;

$stmt = $conn->prepare("
  UPDATE ca 
  SET ca = ?
  WHERE rollNo = ? AND subject = ? AND semester = ? AND academicYear = ?
");
$stmt->bind_param("dssis", $ca, $roll, $subject, $semester, $year);
$stmt->execute();
$stmt->close();

$practical = $_POST['practical'] ?? 0;

$stmt = $conn->prepare("
  UPDATE practical 
  SET practical = ?
  WHERE rollNo = ? AND subject = ? AND semester = ? AND academicYear = ?
");
$stmt->bind_param("dssis", $practical, $roll, $subject, $semester, $year);
$stmt->execute();
$stmt->close();

echo 'success';
