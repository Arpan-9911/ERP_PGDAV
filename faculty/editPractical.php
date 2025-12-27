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
include_once '../includes/checkEditingStatus.php';
$teacherId = $_SESSION['staff'];
$subject = $_GET['subject'] ?? '';
$semester = $_GET['semester'] ?? '';
$course = $_GET['course'] ?? '';
$sectionsGET = $_GET['section'] ?? '';
$sections = !empty($sectionsGET) ? json_decode($sectionsGET, true) : [];

$courseFilter = !empty($course) ? " AND course = ?" : "";
$semesterFilter = !empty($semester) ? " AND semester = ?" : "";
$sectionFilter = "";
$sectionParams = [];
if(!empty($sections)){
  $placeholders = implode(',', array_fill(0, count($sections), '?'));
  $sectionFilter = " AND section IN ($placeholders)";
  $sectionParams = $sections;
}

// Fetch All students
$students = [];
$subjectCondition = implode(' OR ', array_map(fn($i) => "subject$i = ?", range(1,10)));
$params = array_fill(0, 10, $subject);
$types = str_repeat('s', 10);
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
$sql = "SELECT * FROM enrollment WHERE ($subjectCondition) $semesterFilter $courseFilter $sectionFilter AND status = 'Current' ORDER BY semester, course, LENGTH(rollNo), rollNo";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  $students = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch past details
$records = [];
$maxMarks = [];
$sql = "SELECT * FROM practical WHERE teacherId = ? AND subject = ? AND status = 'Current' $semesterFilter $courseFilter $sectionFilter";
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
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    if(empty($maxMarks)){
      $maxMarks = [
        'practical_max' => $row['practical_max']
      ];
    }
    $records[$row['rollNo']][$row['semester']] = $row['practical'];
  }
}

// Handle form submission
if(isset($_POST['submitPractical']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $practicalData = $_POST['practical'] ?? [];
  $practical_max = $_POST['practical_max'] ?? 0;
  $studentIds = $_POST['studentIds'] ?? [];

  $studentsById = [];
  foreach ($students as $s) {
    $studentsById[$s['id']] = $s;
  }

  // Get acadYear
  $sql = "SELECT academicYear FROM semesters WHERE status = 'CURRENT' LIMIT 1";
  $stmt = $conn->prepare($sql);
  $stmt->execute();
  $result = $stmt->get_result();
  $academicYear = $result->fetch_assoc()['academicYear'] ?? '';
  $stmt->close();

  // Update stmt
  $updateSql = "UPDATE practical SET practical_max = ?, practical = ?, updatedAt = CURRENT_TIMESTAMP WHERE teacherId = ? AND subject = ? AND rollNo = ? AND semester = ? AND status = 'Current'";
  $updateStmt = $conn->prepare($updateSql);

  // Insert attendance records
  $insertSql = "INSERT INTO practical (teacherId, nodalId, subject, course, semester, section, studentName, rollNo, universityRoll, practical_max, practical, academicYear) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
  $insertStmt = $conn->prepare($insertSql);

  $conn->begin_transaction();
  try {
    foreach ($studentIds as $studentId) {
      if(!isset($studentsById[$studentId])) continue;
      $student = $studentsById[$studentId];
      $practical = isset($practicalData[$studentId]) ? $practicalData[$studentId] : 0;

      // Check if record exists
      if(isset($records[$student['rollNo']][$student['semester']])) {
        // Update existing record
        $updateStmt->bind_param(
          "ddisss",
          $practical_max,
          $practical,
          $teacherId,
          $subject,
          $student['rollNo'],
          $student['semester']
        );
        $updateStmt->execute();
      } else {
        $insertStmt->bind_param(
          "iisssssssdds",
          $teacherId,
          $student['nodalId'],
          $subject,
          $student['course'],
          $student['semester'],
          $student['section'],
          $student['name'],
          $student['rollNo'],
          $student['universityRoll'],
          $practical_max,
          $practical,
          $academicYear,
        );
        $insertStmt->execute();
      }
    }
    $conn->commit();
    $insertStmt->close();
    $updateStmt->close();
    $_SESSION['success'] = "Practical updated successfully for " . count($studentIds) . " students.";
  } catch (Exception $e) {
    $conn->rollback();
    $insertStmt->close();
    $updateStmt->close();
    $_SESSION['error'] = "Error updating Practical: " . $e->getMessage();
  }
  header("Location: dashboard.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | EDIT PRACTICAL</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    td,th{
      padding: 2px !important;
      text-wrap: nowrap;
    }
    td input[type="number"] {
      width: 60px;
      height: 20px;
      border: 1px solid blue;
      border-radius: 2px;
      padding-right: 0;
      padding-left: 2px;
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
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">EDIT PRACTICAL</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div class="fw-bold text-center">
              <?php
                  echo $subject;
                  if (!empty($course))   echo ' - ' . $course;
                  if (!empty($sections))  echo ' - SEC ' . implode(',', $sections);
                  if (!empty($semester)) echo ' - SEM ' . $semester;
                ?>
            </div>
            <form method="post" class="mt-2">
              <div class="mb-2 row g-2">
                <div class="form-group m-0 col-12">
                  <label for="practical_max" class="form-label m-0">Practical (Max)</label>
                  <input type="number" step="any" id="practical_max" name="practical_max" class="form-control" value="<?= $maxMarks['practical_max'] ?? ''; ?>" required>
                </div>
              </div>
              <div class="table-responsive mb-2">
                <table class="table table-bordered table-striped m-0">
                  <thead>
                    <tr>
                      <th>S.No.</th>
                      <th>Name</th>
                      <th>Roll No.</th>
                      <th>Practical</th>
                      <th>Semester</th>
                      <th>Course</th>
                      <th>Section</th>
                      <th>University Roll No.</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $i = 1; foreach ($students as $student) { ?>
                      <tr>
                        <td><?= $i++; ?></td>
                        <td><?= strtoupper($student['name']); ?></td>
                        <td><?= strtoupper($student['rollNo']); ?></td>
                        <td class="text-center">
                          <input type="hidden" name="studentIds[]" value="<?= $student['id']; ?>">
                          <input type="number" step="any" name="practical[<?= $student['id']; ?>]" class="form-control" value="<?= $records[$student['rollNo']][$student['semester']] ?? '' ?>">
                        </td>
                        <td><?= $student['semester']; ?></td>
                        <td><?= strtoupper($student['course']); ?></td>
                        <td><?= $student['section']; ?></td>
                        <td><?= $student['universityRoll']; ?></td>
                      </tr>
                    <?php } ?>
                  </tbody>
                </table>
              </div>
              <button name="submitPractical" type="submit" class="btn btn-primary">Mark Practical</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script>
    const practicalMax = document.getElementById('practical_max');
    const practicalInputs = document.querySelectorAll('input[name^="practical"]');

    function validateInput(inputElement, MaxElement) {
      const totalVal = parseFloat(MaxElement.value) || 0;
      const currentVal = parseFloat(inputElement.value) || 0;

      if (currentVal > totalVal) {
        inputElement.classList.add('is-invalid-mark');
        inputElement.setCustomValidity('Input value (' + currentVal + ') cannot be more than total value (' + totalVal + ')');
        inputElement.reportValidity();
      } else if (currentVal < 0) {
        inputElement.classList.add('is-invalid-mark');
        inputElement.setCustomValidity('Input value (' + currentVal + ') cannot be less than 0');
        inputElement.reportValidity();
      } else {
        inputElement.classList.remove('is-invalid-mark');
        inputElement.setCustomValidity('');
      }
    }
    practicalInputs.forEach(input => {
      input.addEventListener('input', () => validateInput(input, practicalMax));
    });
  </script>
</body>
</html>