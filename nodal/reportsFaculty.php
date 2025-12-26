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

// Get all faculty
$faculties = [];
$res = $conn->query("SELECT id, name, department FROM faculty ORDER BY name");
while ($row = $res->fetch_assoc()) {
  $faculties[$row['id']] = [
    'name' => $row['name'],
    'department' => $row['department']
  ];
}

// Get selected faculty and the subjects
$teacherId = $_GET['faculty'] ?? '';
if($teacherId != ''){
  $sql = "SELECT * FROM teacher_subjects WHERE teacherId = ? AND status = 'CURRENT' ORDER BY subject";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $teacherId);
  $stmt->execute();
  $result = $stmt->get_result();
  $subjects = $result->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | REPORTS | FACULTY</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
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
      <?php include_once '../includes/nodalSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">REPORTS</li>
        <li class="breadcrumb-item active" aria-current="page">FACULTY</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div class="p-2 bg-white shadow-sm text-center">
              <form method="get" class="col-md-6 mx-auto d-flex align-items-center gap-4">
                <label for="chooseFaculty" class="form-label m-0 fw-bold fs-4">FACULTY:</label>
                <select name="faculty" id="chooseFaculty" class="form-select" onchange="this.form.submit()">
                  <option value="">-- SELECT FACULTY --</option>
                  <?php foreach ($faculties as $facultyId => $faculty) : ?>
                    <option value="<?= $facultyId ?>" <?= $teacherId == $facultyId ? 'selected' : '' ?> ><?= $faculty['name'] . ' (' . $faculty['department'] . ')' ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </div>
          </div>
          <?php
            if($teacherId != ''){
              if(empty($subjects)){
          ?>
          <div class="col-12 p-2">
            <div class="alert alert-warning alert-dismissible fade show col-12 mb-0" role="alert">
              No subjects found for this faculty.
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          </div>
          <?php      
              } else {
                foreach($subjects as $subject){
                  $sectionsArr = json_decode($subject['sections'], true);
                  $urlConditions = 
                    "faculty=" . rawurlencode($subject['teacherId']) .
                    "&subject=" . rawurlencode($subject['subject']) .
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
                  if (!empty($sectionsArr))  echo ' - Sec ' . implode(',', $sectionsArr);
                  if (!empty($subject['semester'])) echo ' - Sem ' . $subject['semester'];
                ?>
              </div>
              <div class="flex-1">
                <table class="table m-0 table-bordered text-center align-middle">
                  <tbody>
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
          <?php
                }
              }
            }
          ?>

        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script>
    $(document).ready(function() {
      $("#chooseFaculty").select2({
        placeholder: "-- SELECT FACULTY --",
        allowClear: true,
        theme: 'bootstrap-5'
      });
    });
  </script>
</body>
</html>