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
include_once '../includes/checkStatus.php';
$teacherId = $_SESSION['staff'];
$subject = $_GET['subject'] ?? '';
$semester = $_GET['semester'] ?? '';
$course = $_GET['course'] ?? '';
$sectionsGET = $_GET['section'] ?? '';
$sections = !empty($sectionsGET) ? json_decode($sectionsGET, true) : [];

// Fetch All students
$students = [];
$subjectCondition = "";
$params = [];
$types = "";
for ($i = 1; $i <= 10; $i++) {
  $subjectCondition .= "subject$i = ?";
  $params[] = $subject;
  $types .= "s"; 
  if ($i < 10) $subjectCondition .= " OR ";
}
$sql = "SELECT * FROM enrollment WHERE status = 'Current' AND ($subjectCondition)";
if(!empty($semester)){
  $sql .= " AND semester = ?";
  $params[] = $semester;
  $types .= "s";
}
if(!empty($course)){
  $sql .= " AND course = ?";
  $params[] = $course;
  $types .= "s";
}
if(!empty($sections)){
  $placeholders = implode(',', array_fill(0, count($sections), '?'));
  $sql .= " AND section IN ($placeholders)";
  foreach ($sections as $sec) {
    $params[] = $sec;
    $types .= "s";
  }
}
$sql .= " ORDER BY semester, course, LENGTH(rollNo), rollNo";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  $students = $result->fetch_all(MYSQLI_ASSOC);
}

// Handle form submission
if(isset($_POST['submitAttendance']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $date = $_POST['date'] ?? date('Y-m-d');
  $classType = $_POST['classType'] ?? 'Theory';
  $attendanceData = $_POST['attendance'] ?? [];
  $studentIds = $_POST['studentIds'] ?? [];
  $createdAt = date('Y-m-d H:i:s');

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

  // Insert attendance records
  $insertSql = "INSERT INTO attendance (teacherId, nodalId, subject, course, semester, section, date, classType, studentName, rollNo, universityRoll, present, academicYear, createdAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
  $insertStmt = $conn->prepare($insertSql);

  $conn->begin_transaction();
  try {
    foreach ($studentIds as $studentId) {
      if(!isset($studentsById[$studentId])) continue;
      $student = $studentsById[$studentId];
      $present = isset($attendanceData[$studentId]) ? 'P' : 'A';

      $insertStmt->bind_param(
        "iissssssssssss",
        $teacherId,
        $student['nodalId'],
        $subject,
        $student['course'],
        $student['semester'],
        $student['section'],
        $date,
        $classType,
        $student['name'],
        $student['rollNo'],
        $student['universityRoll'],
        $present,
        $academicYear,
        $createdAt
      );
      $insertStmt->execute();
    }
    $conn->commit();
    $insertStmt->close();
    $_SESSION['success'] = "Attendance marked successfully for " . count($studentIds) . " students.";
  } catch (Exception $e) {
    $conn->rollback();
    $insertStmt->close();
    $_SESSION['error'] = "Error marking attendance: " . $e->getMessage();
  }
  header("Location: dashboard.php");
  exit();
}

$lastAttendance = [];
if (!empty($_GET['copyLast'])) {
  $sql = "
    SELECT a.rollNo, a.semester, a.present
    FROM attendance a
    JOIN (
      SELECT rollNo, semester, MAX(createdAt) AS maxCreated
      FROM attendance
      WHERE teacherId = ?
        AND subject = ?
      GROUP BY rollNo, semester
    ) last
      ON a.rollNo = last.rollNo
    AND a.semester = last.semester
    AND a.createdAt = last.maxCreated
    WHERE a.teacherId = ?
      AND a.subject = ?
  ";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("isis", $teacherId, $subject, $teacherId, $subject);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($row = $res->fetch_assoc()) {
    $lastAttendance[$row['rollNo']][$row['semester']] = $row['present'];
  }
  $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | MARK ATTENDANCE</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    td,th{
      padding: 2px !important;
      text-wrap: nowrap;
    }
    input[type="checkbox"] {
      width: 36px;
      height: 18px;
      border: 1px solid blue;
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
        <li class="breadcrumb-item active" aria-current="page">MARK ATTENDANCE</li>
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
                <div class="form-group m-0 col-md-6">
                  <label for="date" class="form-label m-0">Date</label>
                  <input type="date" id="date" name="date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group m-0 col-md-6">
                  <label for="classType" class="form-label m-0">Class Type</label>
                  <select id="classType" name="classType" class="form-select" required>
                    <option value="Theory">Theory</option>
                    <option value="Prac/Tut">Practical/Tutorial</option>
                  </select>
                </div>
                <div class="form-check mt-2 d-flex align-items-center gap-2">
                  <input class="form-check-input" type="checkbox" id="copyLast" name="copyLast" value="1" <?= !empty($lastAttendance) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="copyLast">
                    Copy attendance from last class (today)
                  </label>
                </div>
              </div>
              <div class="table-responsive mb-2">
                <table class="table table-bordered table-striped m-0">
                  <thead>
                    <tr>
                      <th>S.No.</th>
                      <th>Name</th>
                      <th>Roll No.</th>
                      <th>Present</th>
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
                          <input 
                            type="checkbox" 
                            name="attendance[<?= $student['id']; ?>]" 
                            class="form-check-input"
                            <?= isset($lastAttendance[$student['rollNo']][$student['semester']]) && $lastAttendance[$student['rollNo']][$student['semester']] == 'P' ? 'checked' : '' ?>
                          >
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
              <button name="submitAttendance" type="submit" class="btn btn-primary">Mark Attendance</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script>
  document.getElementById('copyLast').addEventListener('change', function(){
    const url = new URL(window.location.href);
    if(this.checked){
      url.searchParams.set('copyLast', 1);
    } else {
      url.searchParams.delete('copyLast');
    }
    window.location.href = url.toString();
  });
  </script>
</body>
</html>