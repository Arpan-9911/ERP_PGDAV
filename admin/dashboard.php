<?php
session_start();
if(!isset($_SESSION['admin'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';

$sql = "SELECT * FROM admin WHERE id = 1";
$result = $conn->query($sql);
$admin = $result->fetch_assoc();

// Count total students
$sql = "SELECT COUNT(*) AS total_students FROM enrollment WHERE status = 'Current'";
$result = $conn->query($sql);
$totalStudents = $result->fetch_assoc()['total_students'];

// Get semester/academic year
$sql = "SELECT * FROM semesters WHERE status = 'Current'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$semester = $row['semesterType'];
$year = $row['academicYear'];

// Count total faculty
$sql = "SELECT COUNT(*) AS total_faculty FROM faculty WHERE id NOT IN (1,2)";
$result = $conn->query($sql);
$totalFaculty = $result->fetch_assoc()['total_faculty'];

// Count total subjects
$sql = "SELECT COUNT(*) AS total_subjects FROM subjects";
$result = $conn->query($sql);
$totalSubjects = $result->fetch_assoc()['total_subjects'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | DASHBOARD</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/adminSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item active" aria-current="page">DASHBOARD</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div class="p-2 bg-white shadow-sm text-center">
              <h2 class="fw-bold"><?= strtoupper($admin['name']); ?></h2>
              <h5><?= "SUPER ADMIN | " . strtoupper($admin['email']); ?></h5>
            </div>
          </div>
          <div class="col-md-6 p-2">
            <div class="p-2 bg-white shadow-sm">
              <h6 class="text-muted">Total Students</h6>
              <h4><?= $totalStudents; ?></h4>
            </div>
          </div>
          <div class="col-md-6 p-2">
            <div class="p-2 bg-white shadow-sm">
              <h6 class="text-muted">Total Teachers</h6>
              <h4><?= $totalFaculty; ?></h4>
            </div>
          </div>
          <div class="col-md-6 p-2">
            <div class="p-2 bg-white shadow-sm">
              <h6 class="text-muted">Semesters / Academic Year</h6>
              <h4><?= $semester . " / " . $year; ?></h4>
            </div>
          </div>
          <div class="col-md-6 p-2">
            <div class="p-2 bg-white shadow-sm">
              <h6 class="text-muted">Total Subjects</h6>
              <h4><?= $totalSubjects; ?></h4>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
</body>
</html>