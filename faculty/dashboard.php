<?php
session_start();
if(!isset($_SESSION['staff'])){
  header("Location: ../index.php");
  exit();
}

// $_SESSION['staff'] = 1;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
$teacherId = $_SESSION['staff'];

$sql = "SELECT * FROM faculty WHERE id = $teacherId";
$result = $conn->query($sql);
$teacher = $result->fetch_assoc();

// Get all the subjects
$sql = "SELECT * FROM teacher_subjects WHERE teacherId = ? AND status = 'CURRENT' ORDER BY subject";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();
$subjects = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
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
  <style>
    table td{
      padding: 0px !important;
    }
    table td a, table td span {
      font-size: 14px !important;
      font-weight: 500 !important;
    }
    .card-header {
      font-size: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
    }
  </style>
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/facultySidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item active" aria-current="page">DASHBOARD</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div class="p-2 bg-white shadow-sm text-center">
              <h2 class="fw-bold m-0"><?= strtoupper($teacher['name']); ?></h2>
              <h6 class="text-muted m-0"><?= strtoupper($teacher['department']) . " | " . strtoupper($teacher['designation'] ?? "FACULTY"); ?></h6>
              <h6 class="text-muted m-0"><?= strtoupper($teacher['email']); ?></h6>
            </div>

            <?php if(isset($_SESSION['success'])){ ?>
              <div class="alert alert-success alert-dismissible fade show col-12 mt-3 mb-0" role="alert">
                <strong>Success!</strong> <?= $_SESSION['success']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['success']); } else if(isset($_SESSION['error'])){ ?>
              <div class="alert alert-danger alert-dismissible fade show col-12 mt-3 mb-0" role="alert">
                <strong>Error!</strong> <?= $_SESSION['error']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['error']); } ?>

          </div>
          <?php
            foreach($subjects as $subject){
              $sectionsArr = json_decode($subject['sections'], true);
              $urlConditions = 
                "subject=" . rawurlencode($subject['subject']) .
                "&course=" . rawurlencode($subject['course']) .
                "&section=" . rawurlencode($subject['sections']) .
                "&semester=" . rawurlencode($subject['semester']);
          ?>
          <div class="col-md-4 d-flex p-2">
            <div class="card flex-fill shadow-sm d-flex flex-column">
              <div class="card-header fw-semibold p-1 flex-grow-1">
                <?php
                  echo $subject['subject'];
                  if (!empty($subject['course']))   echo ' - ' . $subject['course'];
                  if (!empty($sectionsArr))  echo ' - SEC ' . implode(',', $sectionsArr);
                  if (!empty($subject['semester'])) echo ' - SEM ' . $subject['semester'];
                ?>
              </div>
              <div class="flex-1">
                <table class="table m-0 table-bordered text-center align-middle">
                  <tbody>
                    <tr>
                      <td rowspan="2"><span><i class="fa-solid fa-calendar-check fa-fw"></i> Mark</span></td>
                      <td><a href="<?= $subject['attendanceType'] == 'Daily' ? "markAttendance.php" : "markAttendanceMonthly.php" ?>?<?= $urlConditions ?>" class="text-decoration-none text-muted">Attendance</a></td>
                      <td colspan="2"><a href="markSocietyBenefit.php?<?= $urlConditions ?>" class="text-decoration-none text-muted">Society Benefit</a></td>
                    </tr>
                    <tr>
                      <td><a href="markIA.php?<?= $urlConditions ?>" class="text-decoration-none text-muted">IA</a></td>
                      <td><a href="markCA.php?<?= $urlConditions ?>" class="text-decoration-none text-muted">CA</a></td>
                      <td><a href="markPractical.php?<?= $urlConditions ?>" class="text-decoration-none text-muted">Practical</a></td>
                    </tr>
                    <tr>
                      <td rowspan="2"><span><i class="fa-solid fa-eye fa-fw"></i> View</span></td>
                      <td colspan="3"><a href="<?= $subject['attendanceType'] == 'Daily' ? "viewAttendance.php" : "viewAttendanceMonthly.php" ?>?<?= $urlConditions ?>" class="text-decoration-none text-muted">Total Attendance</a></td>
                    </tr>
                    <tr>
                      <td><a href="viewIA.php?<?= $urlConditions ?>" class="text-decoration-none text-muted">IA</a></td>
                      <td><a href="viewCA.php?<?= $urlConditions ?>" class="text-decoration-none text-muted">CA</a></td>
                      <td><a href="viewPractical.php?<?= $urlConditions ?>" class="text-decoration-none text-muted">Practical</a></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <?php } ?>
        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
</body>
</html>