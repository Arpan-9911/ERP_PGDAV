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

// Fetch All ia records
$IaMap = [];
$maxMarks = [];
$params = [$teacherId, $subject];
$types = "is";
if (!empty($semester)) {
  $params[] = $semester;
  $types .= "s";
}
if (!empty($course)) {
  $params[] = $course;
  $types .= "s";
}
if (!empty($sectionParams)) {
  foreach ($sectionParams as $sec) {
    $params[] = $sec;
    $types .= "s";
  }
}
$params[] = $nodalId;
$types .= "i";
$sql = "SELECT * FROM ia
        WHERE teacherId = ?
          AND subject = ?
          AND status = 'Current'
          $semesterFilter $courseFilter $sectionFilter
          AND nodalId = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
while ($row = $result->fetch_assoc()) {
  if (empty($maxMarks)) {
    $maxMarks = [
      'attendance_max' => $row['attendance_max'],
      'assignment_max' => $row['assignment_max'],
      'test_max' => $row['test_max'],
      'total_max' =>
        $row['attendance_max'] +
        $row['assignment_max'] +
        $row['test_max']
    ];
  }
  $IaMap[$row['rollNo']][$row['semester']] = [
    'attendance' => $row['attendance'],
    'assignment' => $row['assignment'],
    'test' => $row['test'],
    'total' => $row['attendance'] + $row['assignment'] + $row['test']
  ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | VIEW IA</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    td,th{
      padding: 2px !important;
      text-wrap: nowrap;
      vertical-align: middle;
    }
    th a{
      font-size: 10px !important;
      padding: 1px 4px !important;
    }
    .sticky-roll {
      position: sticky;
      left: -0.5px;
      z-index: 3;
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
        <li class="breadcrumb-item active" aria-current="page">VIEW IA</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div>
              <div class="fw-bold text-center">
                <?php
                    echo $subject;
                    if (!empty($course))   echo ' - ' . $course;
                    if (!empty($sections))  echo ' - SEC ' . implode(',', $sections);
                    if (!empty($semester)) echo ' - SEM ' . $semester;
                  ?>
              </div>

              <?php if(!empty($IaMap)){ ?>
              <div class="text-center mt-2">
                <a href="editIA.php?<?= http_build_query($_GET); ?>" class="btn btn-warning py-0">EDIT</a>
                <a href="exportIA.php?<?= http_build_query($_GET); ?>" class="btn btn-dark py-0">EXPORT</a>
              </div>
              <?php } ?>

            </div>
            <div class="table-responsive mt-2">
              <table class="table table-bordered table-striped m-0">
                <thead>
                  <tr>
                    <th>S.No.</th>
                    <th>Name</th>
                    <th class="sticky-roll">Roll No.</th>
                    <th>University Roll No.</th>
                    <th>Semester</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Attendance (<?= $maxMarks['attendance_max'] ?? '-'; ?>)</th>
                    <th>Assignment (<?= $maxMarks['assignment_max'] ?? '-'; ?>)</th>
                    <th>Test (<?= $maxMarks['test_max'] ?? '-'; ?>)</th>
                    <th>Total (<?= $maxMarks['total_max'] ?? '-'; ?>)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $i = 1; foreach ($students as $student) { ?>
                    <tr>
                      <td><?= $i++; ?></td>
                      <td><?= strtoupper($student['name']); ?></td>
                      <td class="sticky-roll"><?= strtoupper($student['rollNo']); ?></td>
                      <td><?= $student['universityRoll']; ?></td>
                      <td><?= $student['semester']; ?></td>
                      <td><?= strtoupper($student['course']); ?></td>
                      <td><?= $student['section']; ?></td>
                      <td><?= $IaMap[$student['rollNo']][$student['semester']]['attendance'] ?? '-' ?></td>
                      <td><?= $IaMap[$student['rollNo']][$student['semester']]['assignment'] ?? '-' ?></td>
                      <td><?= $IaMap[$student['rollNo']][$student['semester']]['test'] ?? '-' ?></td>
                      <td><?= $IaMap[$student['rollNo']][$student['semester']]['total'] ?? '-' ?></td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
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