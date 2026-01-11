<?php
session_start();
if(!isset($_SESSION['nodal'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
$nodalId = $_SESSION['nodal'];

$sql = "SELECT * FROM nodals WHERE id = $_SESSION[nodalId]";
$result = $conn->query($sql);
$nodal = $result->fetch_assoc();

// Count total students
$sql = "SELECT COUNT(*) AS total_students FROM enrollment WHERE nodalId = $nodalId AND status = 'Current'";
$result = $conn->query($sql);
$totalStudents = $result->fetch_assoc()['total_students'];

// Get semester/academic year
$sql = "SELECT * FROM semesters WHERE status = 'Current'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$semester = $row['semesterType'];
$year = $row['academicYear'];

$pasword = '24BCH1470';
$hashed = password_hash($pasword, PASSWORD_DEFAULT);
echo $hashed;
// SELECT * FROM `students` WHERE rollNo = '1450' OR email = 'anshukumaribcha23@gmail.com'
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
      <?php include_once '../includes/nodalSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item active" aria-current="page">DASHBOARD</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div class="p-2 bg-white shadow-sm text-center">
              <h2 class="fw-bold"><?= strtoupper($nodal['name']); ?></h2>
              <h5><?= "DEALING WINDOW | " . strtoupper($nodal['email']); ?></h5>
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
              <h6 class="text-muted">Semesters / Academic Year</h6>
              <h4><?= $semester . " / " . $year; ?></h4>
            </div>
          </div>

          <?php if(isset($_SESSION['error'])){ ?>
          <div class="col-12 p-2">
            <div class="alert alert-danger alert-dismissible fade show col-12 mb-0" role="alert">
              <strong>Error!</strong> <?= $_SESSION['error']; ?></strong>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          </div>
          <?php } unset($_SESSION['error']);
            if(isset($_SESSION['success'])){ ?>
          <div class="col-12 p-2">
            <div class="alert alert-success alert-dismissible fade show col-12 mb-0" role="alert">
              <strong>Success!</strong> <?= $_SESSION['success']; ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          </div>
          <?php } unset($_SESSION['success']); ?>
          
        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
</body>
</html>