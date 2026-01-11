<?php
session_start();
if(!isset($_SESSION['admin'])){
  header("Location: ../index.php");
  exit();
}
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

include_once '../includes/db.php';
$subjectFilter = $_GET['subjectFilter'] ?? '';
$courseFilter  = $_GET['courseFilter'] ?? '';
$studentSearch = $_GET['student'] ?? '';
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page   = max(1, $page);

$subjects = [];
$courses  = [];
$sql = "SELECT * FROM enrollment WHERE status='Current'";
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) {
  for ($i = 1; $i <= 10; $i++) {
    $sf = 'subject'.$i;
    if (!empty($row[$sf]) && !in_array($row[$sf], $subjects)) {
      $subjects[] = $row[$sf];
    }
  }
  if ($row['course'] !== '' && !in_array($row['course'], $courses)) {
    $courses[] = $row['course'];
  }
}
sort($subjects);
sort($courses);

$limit  = 50;
$offset = ($page - 1) * $limit;
$where = "status='Current'";
if ($courseFilter !== '') {
  $where .= " AND course='$courseFilter'";
}
if ($subjectFilter !== '') {
  $where .= " AND (
    subject1='$subjectFilter' OR subject2='$subjectFilter' OR subject3='$subjectFilter' OR
    subject4='$subjectFilter' OR subject5='$subjectFilter' OR subject6='$subjectFilter' OR
    subject7='$subjectFilter' OR subject8='$subjectFilter' OR subject9='$subjectFilter' OR
    subject10='$subjectFilter'
  )";
}
if ($studentSearch !== '') {
  $where .= " AND (
    name LIKE '%$studentSearch%' OR
    rollNo LIKE '%$studentSearch%' OR
    universityRoll LIKE '%$studentSearch%'
  )";
}
/* ===== Total Records ===== */
$totalRes = $conn->query("SELECT COUNT(*) AS total FROM enrollment WHERE $where");
$totalRow = $totalRes->fetch_assoc();
$totalRecords = $totalRow['total'];
$totalPages = ceil($totalRecords / $limit);
/* ===== Fetch Page Data ===== */
$enrollments = [];
$sql = "SELECT * FROM enrollment
        WHERE $where
        ORDER BY CAST(universityRoll AS UNSIGNED)
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
  $enrollments[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | ENROLLMENTS</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/adminSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">ENROLLMENTS</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div>
              <form class="row g-3 align-items-end" method="get">
                <div class="col-md-4">
                  <select name="subjectFilter" id="subjectFilter" class="form-select filter-select">
                    <option value="" selected>-- Select a Subject --</option>
                    <?php foreach ($subjects as $subject) : ?>
                      <option value="<?= htmlspecialchars($subject); ?>" <?php if (isset($_GET['subjectFilter']) && $_GET['subjectFilter'] == $subject) echo 'selected'; ?>><?= htmlspecialchars($subject); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <select name="courseFilter" id="courseFilter" class="form-select filter-select">
                    <option value="" selected>-- Select a Course --</option>
                    <?php foreach ($courses as $course) : ?>
                      <option value="<?= htmlspecialchars($course); ?>" <?php if (isset($_GET['courseFilter']) && $_GET['courseFilter'] == $course) echo 'selected'; ?>><?= htmlspecialchars($course); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <input type="search" id="student" name="student" class="form-control filter-input" placeholder="Name or Roll No or University RolL No" value="<?= isset($_GET['student']) ? $_GET['student'] : '' ?>">
                </div>
                <div class="col-md-6 d-flex gap-2 justify-content-between">
                  <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                  <a href="enrollment.php<?= isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit' ? '?action=edit&id=' . $_GET['id'] : '' ?>" id="resetBtn" class="btn btn-secondary flex-grow-1">Reset</a>
                </div>
                <div class="col-md-6 d-flex gap-2 justify-content-end">
                  <a href="exportEnrollmentReport.php" class="btn btn-success flex-grow-1"><i class="fa fa-file-excel me-2"></i>Enrollment Report</a>
                </div>
              </form>
            </div>
            <div class="table-responsive border overflow-y-auto mt-3" style="max-height: 500px">
              <table class="table table-striped table-hover m-0" id="superAdminStudentTable">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Roll No</th>
                    <th>University Roll No</th>
                    <th>Semester</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Subject 1</th>
                    <th>Subject 2</th>
                    <th>Subject 3</th>
                    <th>Subject 4</th>
                    <th>Subject 5</th>
                    <th>Subject 6</th>
                    <th>Subject 7</th>
                    <th>Subject 8</th>
                    <th>Subject 9</th>
                    <th>Subject 10</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $i = 1;
                  foreach ($enrollments as $row) {
                  ?>
                    <tr>
                      <td><?= $i++; ?></td>
                      <td><?= $row['name']; ?></td>
                      <td><?= $row['rollNo']; ?></td>
                      <td><?= $row['universityRoll']; ?></td>
                      <td><?= $row['semester']; ?></td>
                      <td><?= $row['course']; ?></td>
                      <td><?= $row['section']; ?></td>
                      <td><?= $row['subject1']; ?></td>
                      <td><?= $row['subject2']; ?></td>
                      <td><?= $row['subject3']; ?></td>
                      <td><?= $row['subject4']; ?></td>
                      <td><?= $row['subject5']; ?></td>
                      <td><?= $row['subject6']; ?></td>
                      <td><?= $row['subject7']; ?></td>
                      <td><?= $row['subject8']; ?></td>
                      <td><?= $row['subject9']; ?></td>
                      <td><?= $row['subject10']; ?></td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
            <!-- ================= PAGINATION ================= -->
            <nav class="mt-1">
              <ul class="pagination pagination-sm justify-content-center">
                <?php if ($page > 1): ?>
                  <li class="page-item">
                    <a class="page-link" href="?subjectFilter=<?= $subjectFilter ?>&courseFilter=<?= $courseFilter ?>&student=<?= $studentSearch ?>&page=<?= $page - 1 ?>">Previous</a>
                  </li>
                <?php endif; ?>
                <?php
                $start = max(1, $page - 2);
                $end   = min($totalPages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                  <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?subjectFilter=<?= $subjectFilter ?>&courseFilter=<?= $courseFilter ?>&student=<?= $studentSearch ?>&page=<?= $i ?>"><?= $i ?></a>
                  </li>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                  <li class="page-item">
                    <a class="page-link" href="?subjectFilter=<?= $subjectFilter ?>&courseFilter=<?= $courseFilter ?>&student=<?= $studentSearch ?>&page=<?= $page + 1 ?>">Next</a>
                  </li>
                <?php endif; ?>
              </ul>
            </nav>
          </div>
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
      $("#subjectFilter").select2({
        placeholder: "-- Select a Subject --",
        allowClear: true,
        width: "100%",
        theme: 'bootstrap-5'
      });
      $("#courseFilter").select2({
        placeholder: "-- Select a Course --",
        allowClear: true,
        width: "100%",
        theme: 'bootstrap-5'
      });
    });
  </script>
</body>
</html>