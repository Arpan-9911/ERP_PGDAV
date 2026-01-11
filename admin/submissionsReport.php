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

/* -------------------------------------------------
   HELPER: GET SEMESTERS FOR A SUBJECT
--------------------------------------------------*/
function getSubjectSemesters(mysqli $conn, string $subject): string {
  $semesters = [];

  // FROM FORMS
  $res = $conn->query("SELECT semester, data FROM forms");
  while ($r = $res->fetch_assoc()) {
    $data = json_decode($r['data'], true);
    if (!$data) continue;

    foreach ($data as $list) {
      if (in_array($subject, $list, true)) {
        $semesters[] = (int)$r['semester'];
        break;
      }
    }
  }

  // FROM SUBMISSIONS
  $stmt = $conn->prepare("
    SELECT semester
    FROM submissions
    WHERE JSON_SEARCH(data,'one', ?) IS NOT NULL
  ");
  $stmt->bind_param("s", $subject);
  $stmt->execute();
  $res = $stmt->get_result();

  while ($r = $res->fetch_assoc()) {
    $semesters[] = (int)$r['semester'];
  }

  $semesters = array_unique($semesters);
  sort($semesters, SORT_NUMERIC);

  return implode(',', $semesters);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | SUBMISSIONS REPORT</title>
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
      <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
      <li class="breadcrumb-item active">SUBMISSIONS REPORTS</li>
    </ol>

    <div class="container-fluid p-0">
      <div class="row px-2">

        <!-- FILTER FORM -->
        <form method="GET" class="row g-2 align-items-end mb-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Department</label>
            <select name="department" class="form-select" required>
              <option value="">Select Department</option>
              <?php
              $deptRes = $conn->query("SELECT name FROM departments ORDER BY name");
              while($d = $deptRes->fetch_assoc()){
                $sel = ($_GET['department'] ?? '') === $d['name'] ? 'selected' : '';
                echo "<option value='{$d['name']}' $sel>{$d['name']}</option>";
              }
              ?>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label fw-semibold">Semester</label>
            <select name="semester" class="form-select">
              <option value="">All Semesters</option>
              <?php
              for($i=1;$i<=8;$i++){
                $sel = ($_GET['semester'] ?? '') == $i ? 'selected' : '';
                echo "<option value='$i' $sel>Semester $i</option>";
              }
              ?>
            </select>
          </div>

          <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fa fa-filter"></i> Filter
            </button>
          </div>
        </form>

        <?php
        if (!empty($_GET['department'])) {

          $department = $_GET['department'];
          $semester   = !empty($_GET['semester']) ? (int)$_GET['semester'] : null;

          /* -------------------------------
            COLLECT SUBJECTS
          --------------------------------*/
          $subjects = [];

          // FROM FORMS
          $formSql = "SELECT data FROM forms";
          if ($semester !== null) $formSql .= " WHERE semester = $semester";

          $formRes = $conn->query($formSql);
          while($f = $formRes->fetch_assoc()){
            $formData = json_decode($f['data'], true);
            if(!$formData) continue;

            foreach ($formData as $course => $list) {
              foreach ($list as $subject) {
                if (strpos($subject, "[$department]") !== false) {
                  $subjects[$subject] = $course;
                }
              }
            }
          }

          // FROM SUBMISSIONS
          if ($semester !== null) {
            $stmt = $conn->prepare("SELECT data FROM submissions WHERE semester = ?");
            $stmt->bind_param("i", $semester);
          } else {
            $stmt = $conn->prepare("SELECT data FROM submissions");
          }

          $stmt->execute();
          $res = $stmt->get_result();

          while ($row = $res->fetch_assoc()) {
            $data = json_decode($row['data'], true);
            if(!$data) continue;

            foreach ($data as $course => $subject) {
              if ($subject && strpos($subject, "[$department]") !== false) {
                $subjects[$subject] = $course;
              }
            }
          }

          // SORT
          $rows = [];
          foreach ($subjects as $subject => $course) {
            $rows[] = ['course'=>$course,'subject'=>$subject];
          }

          usort($rows, fn($a,$b) =>
            strcasecmp($a['course'],$b['course'])
            ?: strcasecmp($a['subject'],$b['subject'])
          );

          // COUNT QUERY
          if ($semester !== null) {
            $countStmt = $conn->prepare("
              SELECT COUNT(*) total,
                    SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) approved
              FROM submissions
              WHERE semester = ?
              AND JSON_SEARCH(data,'one', ?) IS NOT NULL
            ");
          } else {
            $countStmt = $conn->prepare("
              SELECT COUNT(*) total,
                    SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) approved
              FROM submissions
              WHERE JSON_SEARCH(data,'one', ?) IS NOT NULL
            ");
          }
        ?>

        <h5 class="fw-bold mt-3 d-flex align-items-center justify-content-between">
          <span>
            <?= htmlspecialchars($department) ?>
            <?= $semester ? "— Semester $semester" : "— All Semesters" ?>
          </span>
          <a 
            href="exportSubmissionsReport.php?department=<?= urlencode($department) ?>&semester=<?= $semester ?>" 
            class="btn btn-success btn-sm"
          >
            <i class="fa fa-file-excel"></i> Export Excel
          </a>
        </h5>

        <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle">
          <thead class="table-dark">
            <tr>
              <th>Course</th>
              <th>Subject</th>
              <th class="text-center">Semesters</th>
              <th class="text-center">Total</th>
              <th class="text-center">Approved</th>
            </tr>
          </thead>
          <tbody>

        <?php
        foreach ($rows as $r) {

          if ($semester !== null) {
            $countStmt->bind_param("is", $semester, $r['subject']);
          } else {
            $countStmt->bind_param("s", $r['subject']);
          }

          $countStmt->execute();
          $c = $countStmt->get_result()->fetch_assoc();

          $semList = getSubjectSemesters($conn, $r['subject']);
          $shortCourse = strtok($r['course'], ' ');

          echo "
            <tr>
              <td class='fw-semibold'>".htmlspecialchars($shortCourse)."</td>
              <td>{$r['subject']}</td>
              <td class='text-center'>{$semList}</td>
              <td class='text-center'>".($c['total'] ?? 0)."</td>
              <td class='text-center text-success fw-semibold'>".($c['approved'] ?? 0)."</td>
            </tr>
          ";
        }
        ?>

          </tbody>
        </table>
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
