<?php
session_start();
if(!isset($_SESSION['nodal'])){
  header("Location: ../index.php");
  exit();
}
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

include_once '../includes/db.php';
$nodalId = $_SESSION['nodal'];
$subjectFilter = $_GET['subjectFilter'] ?? '';
$courseFilter  = $_GET['courseFilter'] ?? '';
$studentSearch = $_GET['student'] ?? '';
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page   = max(1, $page);

// Handle file upload
require '../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
$errors = [];
$success = false;

// --- Load valid subjects ---
$validSubjects = [];
$res = mysqli_query($conn, "SELECT name, subjectCode FROM subjects");
while ($row = mysqli_fetch_assoc($res)) {
  $validSubjects[] = strtoupper("(" . trim($row['subjectCode']) . ") " . trim($row['name']));
}

if(isset($_POST['upload']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $file = $_FILES['file']['tmp_name'];
  if(empty($file)) {
    $_SESSION['error'] = "File not uploaded properly.";
    header("Location: enrollment.php");
    exit();
  }
  $spreadsheet = IOFactory::load($file);
  $sheet = $spreadsheet->getActiveSheet();
  $rows = $sheet->toArray();

  $uniqueStudent = [];
  $toInsert = [];

  for ($i = 1; $i < count($rows); $i++) {
    $line = array_map(fn($v) => trim((string)$v), array_slice($rows[$i], 1));
    $lineNumber = $i + 1;
    if (
      empty($line[0]) || empty($line[1]) ||
      empty($line[3]) || !is_numeric($line[3]) ||
      empty($line[4])
    ) {
      $errors[] = "Row $lineNumber: Missing required fields.";
      continue;
    }

    $name           = strtoupper($line[0]);
    $rollNo         = strtoupper($line[1]);
    $universityRoll = $line[2];
    $semester       = $line[3];
    $course         = strtoupper($line[4]);
    $section        = $line[5] ?? '';
    $mobile         = $line[16] ?? '';

    $uniqueKey = strtolower($rollNo) . '-' . strtolower($semester);
    if (isset($uniqueStudent[$uniqueKey])) {
      $errors[] = "Row $lineNumber: Duplicate roll no. + semester.";
      continue;
    }
    $uniqueStudent[$uniqueKey] = true;

    $subjects = array_slice($line, 6);
    $filtered = [];
    $invalid  = [];

    foreach ($subjects as $sub) {
      if ($sub === "") continue;
      $sub = strtoupper(trim($sub));
      if (!in_array($sub, $validSubjects)) {
        $invalid[] = $sub;
      } else {
        $filtered[] = $sub;
      }
    }

    if ($invalid) {
      $errors[] = "Row $lineNumber: Invalid subjects → " . implode(", ", $invalid);
      continue;
    }
    $filtered = array_pad($filtered, 10, "");

    $toInsert[] = [
      $name, $rollNo, $universityRoll, $semester, $course, $section,
      ...$filtered, $mobile
    ];
  }

  if(empty($errors)){
    $rowAcad = $conn->query("SELECT academicYear FROM semesters WHERE status='Current'")->fetch_assoc();
    $academicYear = $rowAcad['academicYear'];

    $stmt = $conn->prepare(
    "INSERT INTO enrollment 
    (nodalId, name, rollNo, universityRoll, semester, course, section,
      subject1, subject2, subject3, subject4, subject5, subject6, subject7, subject8, subject9, subject10, mobile, academicYear) 
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );
    $conn->begin_transaction();
    try {
      foreach ($toInsert as $s) {
        $check = $conn->query("SELECT id FROM enrollment 
          WHERE rollNo='{$s[1]}' AND semester='{$s[3]}' AND status='Current'"
        );
        if ($check->num_rows) continue;
        $stmt->bind_param(
          "isssissssssssssssss",
          $nodalId,
          $s[0], $s[1],
          $s[2], $s[3],
          $s[4], $s[5],
          $s[6], $s[7], $s[8], $s[9], $s[10],
          $s[11], $s[12], $s[13], $s[14], $s[15],
          $s[16], $academicYear
        );
        if (!$stmt->execute()) {
          throw new Exception($stmt->error);
        }
      }
      $conn->commit();
      $success = true;
    } catch (Exception $e) {
      $conn->rollback();
      $errors[] = "Import failed. Transaction rolled back.";
    }
    $stmt->close();
  }
}

// handle delete all enrollment
if (isset($_GET['action']) && $_GET['action'] === 'deleteEnrollment') {
  $conn->query("DELETE FROM enrollment WHERE nodalId='$nodalId' AND status='Current'");
  $_SESSION['success'] = "All enrollments deleted successfully.";
  header("Location: enrollment.php");
  exit();
}

// handle delete single enrollment
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
  $id = intval($_GET['id']);
  $conn->query("DELETE FROM enrollment WHERE id='$id' AND nodalId='$nodalId'");
  $_SESSION['success'] = "Enrollment deleted successfully.";
  header("Location: enrollment.php?subjectFilter=$subjectFilter&courseFilter=$courseFilter&student=$studentSearch&page=$page");
  exit();
}

// handle edit enrollment - Fetch data
if(isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
  $id = intval($_GET['id']);
  $res = $conn->query("SELECT * FROM enrollment WHERE id='$id' AND nodalId='$nodalId'");
  if($res->num_rows){
    $student = $res->fetch_assoc();
  } else {
    $_SESSION['error'] = "Enrollment not found.";
    header("Location: enrollment.php?subjectFilter=$subjectFilter&courseFilter=$courseFilter&student=$studentSearch&page=$page");
    exit();
  }
}

// handle edit enrollment - Update data
if (isset($_POST['update']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = intval($_POST['id']);
  $name = strtoupper($_POST['name']);
  $rollNo = strtoupper($_POST['rollNo']);
  $universityRoll = $_POST['universityRoll'];
  $semester = $_POST['semester'];
  $course = strtoupper($_POST['course']);
  $section = $_POST['section'];
  $mobile = $_POST['mobile'];

  $subjects = [];
  for ($i = 1; $i <= 10; $i++) {
    $subjects[$i] = strtoupper($_POST['subject' . $i]);
    if ($subjects[$i] !== '' && !in_array($subjects[$i], $validSubjects)) {
      $_SESSION['error'] = "Invalid Subject: " . $subjects[$i];
      header("Location: enrollment.php?action=edit&id=$id&subjectFilter=$subjectFilter&courseFilter=$courseFilter&student=$studentSearch&page=$page");
      exit();
    }
  }

  $sql = "UPDATE enrollment SET 
            name = ?,
            rollNo = ?,
            universityRoll = ?,
            semester = ?,
            course = ?,
            section = ?,
            subject1 = ?,
            subject2 = ?,
            subject3 = ?,
            subject4 = ?,
            subject5 = ?,
            subject6 = ?,
            subject7 = ?,
            subject8 = ?,
            subject9 = ?,
            subject10 = ?,
            mobile = ?
        WHERE id = ? AND nodalId = ?";

  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    die("Prepare failed: " . $conn->error);
  }
  $stmt->bind_param(
    "sssssssssssssssssii",
    $name,
    $rollNo,
    $universityRoll,
    $semester,
    $course,
    $section,
    $subjects[1],
    $subjects[2],
    $subjects[3],
    $subjects[4],
    $subjects[5],
    $subjects[6],
    $subjects[7],
    $subjects[8],
    $subjects[9],
    $subjects[10],
    $mobile,
    $id,
    $nodalId
  );
  if ($stmt->execute()) {
    $_SESSION['success'] = "Enrollment updated successfully.";
  } else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
  }
  $stmt->close();
  header("Location: enrollment.php?subjectFilter=$subjectFilter&courseFilter=$courseFilter&student=$studentSearch&page=$page");
  exit();
}

// Fetch subjects and courses for filters
$subjects = [];
$courses  = [];
$sql = "SELECT * FROM enrollment WHERE status='Current' AND nodalId='$nodalId'";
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

/* ===========================
   FILTER + SEARCH + PAGINATION
=========================== */
$limit  = 50;
$offset = ($page - 1) * $limit;
$where = "status='Current' AND nodalId='$nodalId'";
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
      <?php include_once '../includes/nodalSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">ENROLLMENTS</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">

            <?php if(isset($success) && $success){ ?>
              <div class="alert alert-success alert-dismissible fade show col-12 mb-2" role="alert">
                <strong>Success!</strong> Students Subjects List uploaded successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php } else if(isset($errors) && !empty($errors)){ ?>
              <div class="alert alert-danger alert-dismissible fade show col-12 mb-2" role="alert">
                <?= implode('<br>', $errors); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php } ?>

            <?php if(isset($_SESSION['error'])){ ?>
              <div class="alert alert-danger alert-dismissible fade show col-12 mb-2" role="alert">
                <?= $_SESSION['error']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['error']); } else if(isset($_SESSION['success'])){ ?>
              <div class="alert alert-success alert-dismissible fade show col-12 mb-2" role="alert">
                <?= $_SESSION['success']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['success']); } ?>

            <?php if(isset($student) && !empty($student)){ ?>
              <h5>Edit Student</h5>
              <form method="post" class="row">
                <input type="hidden" name="id" value="<?= $student['id']; ?>">
                <div class="col-md-4 mb-2">
                  <label for="name" class="form-label mb-0">Name</label>
                  <input type="text" class="form-control" id="name" name="name" value="<?= $student['name']; ?>" required>
                </div>
                <div class="col-md-4 mb-2">
                  <label for="rollNo" class="form-label mb-0">Roll Number</label>
                  <input type="text" class="form-control" id="rollNo" name="rollNo" value="<?= $student['rollNo']; ?>" required>
                </div>
                <div class="col-md-4 mb-2">
                  <label for="universityRoll" class="form-label mb-0">University Roll Number</label>
                  <input type="text" class="form-control" id="universityRoll" name="universityRoll" value="<?= $student['universityRoll']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="semester" class="form-label mb-0">Semester</label>
                  <input type="text" class="form-control" id="semester" name="semester" value="<?= $student['semester']; ?>" required>
                </div>
                <div class="col-md-4 mb-2">
                  <label for="course" class="form-label mb-0">Course</label>
                  <input type="text" class="form-control" id="course" name="course" value="<?= $student['course']; ?>" required>
                </div>
                <div class="col-md-4 mb-2">
                  <label for="section" class="form-label mb-0">Section</label>
                  <input type="text" class="form-control" id="section" name="section" value="<?= $student['section']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="mobile" class="form-label mb-0">Mobile</label>
                  <input type="text" class="form-control" id="mobile" name="mobile" required value="<?= $student['mobile']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject1" class="form-label mb-0">Subject 1</label>
                  <input type="text" class="form-control" id="subject1" name="subject1" value="<?= $student['subject1']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject2" class="form-label mb-0">Subject 2</label>
                  <input type="text" class="form-control" id="subject2" name="subject2" value="<?= $student['subject2']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject3" class="form-label mb-0">Subject 3</label>
                  <input type="text" class="form-control" id="subject3" name="subject3" value="<?= $student['subject3']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject4" class="form-label mb-0">Subject 4</label>
                  <input type="text" class="form-control" id="subject4" name="subject4" value="<?= $student['subject4']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject5" class="form-label mb-0">Subject 5</label>
                  <input type="text" class="form-control" id="subject5" name="subject5" value="<?= $student['subject5']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject6" class="form-label mb-0">Subject 6</label>
                  <input type="text" class="form-control" id="subject6" name="subject6" value="<?= $student['subject6']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject7" class="form-label mb-0">Subject 7</label>
                  <input type="text" class="form-control" id="subject7" name="subject7" value="<?= $student['subject7']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject8" class="form-label mb-0">Subject 8</label>
                  <input type="text" class="form-control" id="subject8" name="subject8" value="<?= $student['subject8']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject9" class="form-label mb-0">Subject 9</label>
                  <input type="text" class="form-control" id="subject9" name="subject9" value="<?= $student['subject9']; ?>">
                </div>
                <div class="col-md-4 mb-2">
                  <label for="subject10" class="form-label mb-0">Subject 10</label>
                  <input type="text" class="form-control" id="subject10" name="subject10" value="<?= $student['subject10']; ?>">
                </div>
                <div class="col-md-4 d-flex justify-content-end align-items-center gap-2">
                  <a href="enrollment.php?subjectFilter=<?= $subjectFilter ?>&courseFilter=<?= $courseFilter ?>&student=<?= $studentSearch ?>&page=<?= $page ?>" type="button" class="btn btn-danger">Cancel</a>
                  <button type="submit" name="update" class="btn btn-primary">Update</button>
                </div>
              </form>
            <?php } else { ?>
              <h5>Upload Students Subjects List</h5>
              <form method="post" enctype="multipart/form-data">
                <input type="file" name="file" class="form-control mb-2" accept=".xlsx, .xls" required>
                <div class="d-flex flex-md-row flex-column justify-content-between gap-1">
                  <div>
                    <button type="submit" name="upload" class="btn btn-primary">Upload</button>
                    <a href="studentsSubjectsFormat.php" class="btn btn-dark">Download Format</a>
                  </div>
                  <div>
                    <a href="exportEnrollment.php" class="btn btn-success"><i class="fa fa-file-excel"></i> Export Enrollment</a>
                    <a href="?action=deleteEnrollment" onclick="return confirm('Are you sure to delete the enrollment?')" class="btn btn-danger">DELETE</a>
                  </div>
                </div>
              </form>
            <?php } ?>

          </div>
          <div class="col-12 p-2 border-top">
            <div>
              <form class="row g-3 align-items-end" method="get">
                <?php
                if(isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
                  echo '<input type="hidden" name="action" value="edit">';
                  echo '<input type="hidden" name="id" value="'.htmlspecialchars($_GET['id']).'">';
                }
                ?>
                <div class="col-md-3">
                  <select name="subjectFilter" id="subjectFilter" class="form-select filter-select">
                    <option value="" selected>-- Select a Subject --</option>
                    <?php foreach ($subjects as $subject) : ?>
                      <option value="<?= htmlspecialchars($subject); ?>" <?php if (isset($_GET['subjectFilter']) && $_GET['subjectFilter'] == $subject) echo 'selected'; ?>><?= htmlspecialchars($subject); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <select name="courseFilter" id="courseFilter" class="form-select filter-select">
                    <option value="" selected>-- Select a Course --</option>
                    <?php foreach ($courses as $course) : ?>
                      <option value="<?= htmlspecialchars($course); ?>" <?php if (isset($_GET['courseFilter']) && $_GET['courseFilter'] == $course) echo 'selected'; ?>><?= htmlspecialchars($course); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <input type="search" id="student" name="student" class="form-control filter-input" placeholder="Name or Roll No or University RolL No" value="<?= isset($_GET['student']) ? $_GET['student'] : '' ?>">
                </div>
                <div class="col-md-3 d-flex gap-2 justify-content-between">
                  <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                  <a href="enrollment.php<?= isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit' ? '?action=edit&id=' . $_GET['id'] : '' ?>" id="resetBtn" class="btn btn-secondary flex-grow-1">Reset</a>
                </div>
              </form>
            </div>
            <div class="table-responsive border overflow-y-auto mt-3" style="max-height: 400px">
              <table id="superAdminStudentTable" class="table table-striped table-hover m-0">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Roll No</th>
                    <th>University Roll No</th>
                    <th>Semester</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Mobile</th>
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
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $i = 1;
                  foreach ($enrollments as $row) {
                  ?>
                    <tr>
                      <td><?= $offset + $i++; ?></td>
                      <td><?= $row['name']; ?></td>
                      <td><?= $row['rollNo']; ?></td>
                      <td><?= $row['universityRoll']; ?></td>
                      <td><?= $row['semester']; ?></td>
                      <td><?= $row['course']; ?></td>
                      <td><?= $row['section']; ?></td>
                      <td><?= $row['mobile']; ?></td>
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
                      <td>
                        <div class="d-flex gap-1">
                          <a href="enrollment.php?action=edit&id=<?= $row['id']; ?>&subjectFilter=<?= $subjectFilter ?>&courseFilter=<?= $courseFilter ?>&student=<?= $studentSearch ?>&page=<?= $page ?>" class="btn btn-warning">Edit</a>
                          <a href="enrollment.php?action=delete&id=<?= $row['id']; ?>&subjectFilter=<?= $subjectFilter ?>&courseFilter=<?= $courseFilter ?>&student=<?= $studentSearch ?>&page=<?= $page ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this enrollment?');">Delete</a>
                        </div>
                      </td>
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