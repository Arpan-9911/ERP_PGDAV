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
$teacherId = $_GET['faculty'] ?? '';
$subject = $_GET['subject'] ?? '';
$semester = $_GET['semester'] ?? '';
$course = $_GET['course'] ?? '';
$sectionsGET = $_GET['section'] ?? '';
$sections = !empty($sectionsGET) ? json_decode($sectionsGET, true) : [];

if(empty($teacherId) || empty($subject)){
  $_SESSION['error'] = 'Please select a faculty and subject';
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
$params[] = $nodalId;
$types .= "i";
$sql = "SELECT * FROM enrollment WHERE ($subjectCondition) $semesterFilter $courseFilter $sectionFilter AND status = 'Current' AND nodalId = ? ORDER BY semester, course, LENGTH(rollNo), rollNo";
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
$sql = "SELECT * FROM ia WHERE teacherId = ? AND subject = ? AND status = 'Current' $semesterFilter $courseFilter $sectionFilter AND nodalId = ?";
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
$params[] = $nodalId;
$types .= "i";
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    if(empty($maxMarks)){
      $maxMarks = [
        'attendance_max' => $row['attendance_max'],
        'assignment_max' => $row['assignment_max'],
        'test_max' => $row['test_max']
      ];
    }
    $records[$row['rollNo']][$row['semester']] = [
      'attendance' => $row['attendance'],
      'assignment' => $row['assignment'],
      'test' => $row['test']
    ];
  }
}

// Handle form submission
if(isset($_POST['submitIA']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $attendanceData = $_POST['attendance'] ?? [];
  $assignmentData = $_POST['assignment'] ?? [];
  $testData = $_POST['test'] ?? [];
  $attendance_max = $_POST['attendance_max'] ?? 0;
  $assignment_max = $_POST['assignment_max'] ?? 0;
  $test_max = $_POST['test_max'] ?? 0;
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
  $updateSql = "UPDATE ia SET attendance_max = ?, attendance = ?, assignment_max = ?, assignment = ?, test_max = ?, test = ?, updatedAt = CURRENT_TIMESTAMP WHERE teacherId = ? AND subject = ? AND rollNo = ? AND semester = ? AND status = 'Current'";
  $updateStmt = $conn->prepare($updateSql);

  // Insert attendance records
  $insertSql = "INSERT INTO ia (teacherId, nodalId, subject, course, semester, section, studentName, rollNo, universityRoll, attendance_max, attendance, assignment_max, assignment, test_max, test, academicYear) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
  $insertStmt = $conn->prepare($insertSql);

  $conn->begin_transaction();
  try {
    foreach ($studentIds as $studentId) {
      if(!isset($studentsById[$studentId])) continue;
      $student = $studentsById[$studentId];
      $attendance = isset($attendanceData[$studentId]) ? $attendanceData[$studentId] : 0;
      $assignment = isset($assignmentData[$studentId]) ? $assignmentData[$studentId] : 0;
      $test = isset($testData[$studentId]) ? $testData[$studentId] : 0;

      // Check if record exists
      if(isset($records[$student['rollNo']][$student['semester']])) {
        // Update existing record
        $updateStmt->bind_param(
          "ddddddisss",
          $attendance_max,
          $attendance,
          $assignment_max,
          $assignment,
          $test_max,
          $test,
          $teacherId,
          $subject,
          $student['rollNo'],
          $student['semester']
        );
        $updateStmt->execute();
      } else {
        $insertStmt->bind_param(
          "iisssssssdddddds",
          $teacherId,
          $student['nodalId'],
          $subject,
          $student['course'],
          $student['semester'],
          $student['section'],
          $student['name'],
          $student['rollNo'],
          $student['universityRoll'],
          $attendance_max,
          $attendance,
          $assignment_max,
          $assignment,
          $test_max,
          $test,
          $academicYear,
        );
        $insertStmt->execute();
      }
    }
    $conn->commit();
    $insertStmt->close();
    $updateStmt->close();
  } catch (Exception $e) {
    $conn->rollback();
    $insertStmt->close();
    $updateStmt->close();
  }
  header("Location: viewIA.php?".http_build_query($_GET));
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | EDIT IA</title>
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
      <?php include_once '../includes/nodalSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item"><a href="reportsFaculty.php?faculty=<?= $teacherId; ?>">REPORTS</a></li>
        <li class="breadcrumb-item active" aria-current="page">EDIT IA</li>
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
                <div class="form-group m-0 col-md-4">
                  <label for="attendance_max" class="form-label m-0">Attendance (Max)</label>
                  <input type="number" step="any" id="attendance_max" name="attendance_max" class="form-control" value="<?= $maxMarks['attendance_max'] ?? '' ?>" required>
                </div>
                <div class="form-group m-0 col-md-4">
                  <label for="assignment_max" class="form-label m-0">Assignment (Max)</label>
                  <input type="number" step="any" id="assignment_max" name="assignment_max" class="form-control" value="<?= $maxMarks['assignment_max'] ?? '' ?>" required>
                </div>
                <div class="form-group m-0 col-md-4">
                  <label for="test_max" class="form-label m-0">Test (Max)</label>
                  <input type="number" step="any" id="test_max" name="test_max" class="form-control" value="<?= $maxMarks['test_max'] ?? '' ?>" required>
                </div>
              </div>
              <div class="table-responsive mb-2">
                <table class="table table-bordered table-striped m-0">
                  <thead>
                    <tr>
                      <th>S.No.</th>
                      <th>Name</th>
                      <th>Roll No.</th>
                      <th>Attendance</th>
                      <th>Assignment</th>
                      <th>Test</th>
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
                          <input type="number" step="any" name="attendance[<?= $student['id']; ?>]" class="form-control" value="<?= $records[$student['rollNo']][$student['semester']]['attendance'] ?? '' ?>">
                        </td>
                        <td class="text-center">
                          <input type="number" step="any" name="assignment[<?= $student['id']; ?>]" class="form-control" value="<?= $records[$student['rollNo']][$student['semester']]['assignment'] ?? '' ?>">
                        </td>
                        <td class="text-center">
                          <input type="number" step="any" name="test[<?= $student['id']; ?>]" class="form-control" value="<?= $records[$student['rollNo']][$student['semester']]['test'] ?? '' ?>">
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
              <button name="submitIA" type="submit" class="btn btn-primary">Mark IA</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script>
    const attendanceMax = document.getElementById('attendance_max');
    const assignemntMax = document.getElementById('assignment_max');
    const testMax = document.getElementById('test_max');
    const attendanceInputs = document.querySelectorAll('input[name^="attendance"]');
    const assignemntInputs = document.querySelectorAll('input[name^="assignment"]');
    const testInputs = document.querySelectorAll('input[name^="test"]');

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
    attendanceInputs.forEach(input => {
      input.addEventListener('input', () => validateInput(input, attendanceMax));
    });
    assignemntInputs.forEach(input => {
      input.addEventListener('input', () => validateInput(input, assignemntMax));
    });
    testInputs.forEach(input => {
      input.addEventListener('input', () => validateInput(input, testMax));
    });
  </script>
</body>
</html>