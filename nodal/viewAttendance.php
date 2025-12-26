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
$classType = $_GET['classType'] ?? 'Theory';
$semester = $_GET['semester'] ?? '';
$course = $_GET['course'] ?? '';
$sectionsGET = $_GET['section'] ?? '';
$sections = !empty($sectionsGET) ? json_decode($sectionsGET, true) : [];

if(empty($teacherId) || empty($subject)){
  $_SESSION['error'] = 'Please select a faculty and subject';
  header("Location: dashboard.php");
  exit();
}

$queryTheory = $_GET;
$queryTheory['classType'] = 'Theory';
$queryPrac = $_GET;
$queryPrac['classType'] = 'Prac/Tut';
$queryExport = ($classType == 'Theory') ? $queryTheory : $queryPrac;
$queryEdit = ($classType == 'Theory') ? $queryTheory : $queryPrac;
$queryDelete = ($classType == 'Theory') ? $queryTheory : $queryPrac;
$queryBenefit = ($classType == 'Theory') ? $queryTheory : $queryPrac;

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

// Fetch All attendance dates
$dates = [];
$params = [$subject, $teacherId, $classType];
$types = "sss";
if(!empty($semester)) {
  $params[] = $semester;
  $types .= "s";
}
if(!empty($course)) {
  $params[] = $course;
  $types .= "s";
}
if(!empty($sectionParams)) {
  foreach($sectionParams as $sec) {
    $params[] = $sec;
    $types .= "s";
  }
}
$params[] = $nodalId;
$types .= "i";
$sql = "SELECT DISTINCT date, createdAt FROM attendance 
          WHERE subject = ? AND teacherId = ? 
            AND classType = ? AND status = 'Current'
            $semesterFilter $courseFilter $sectionFilter
            AND nodalId = ?
          ORDER BY date ASC, createdAt ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $dates[] = [
      'date' => $row['date'],
      'createdAt' => $row['createdAt']
    ];
  }
}

// Fetch All attendance records
$attendanceMap = [];
$params = [$teacherId, $classType, $subject];
$types = "iss";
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
$sql = "SELECT rollNo, semester, date, createdAt, present
        FROM attendance
        WHERE teacherId = ?
          AND classType = ?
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
  $attendanceMap[$row['rollNo']][$row['semester']][$row['date']][$row['createdAt']] = $row['present'];
}

// Fetch Society Benefit
$benefitMap = [];
$sql = "SELECT rollNo, semester, benefit FROM society_benefit
        WHERE teacherId = ? AND subject = ? AND status = 'Current'
        $semesterFilter $courseFilter $sectionFilter
        AND nodalId = ?";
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
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
while ($row = $result->fetch_assoc()) {
  $benefitMap[$row['rollNo']][$row['semester']] = $row['benefit'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | VIEW ATTENDANCE</title>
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
        <li class="breadcrumb-item active" aria-current="page">VIEW ATTENDANCE</li>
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
              <div class="text-center d-flex gap-2 justify-content-center align-items-center mt-2">
                <div class="pe-2 border-end border-dark">
                  <a href="?<?= http_build_query($queryTheory); ?>" class="btn <?= $classType == 'Theory' ? 'btn-primary' : 'btn-outline-primary'; ?> py-0">Theory</a>
                  <a href="?<?= http_build_query($queryPrac); ?>" class="btn <?= $classType == 'Prac/Tut' ? 'btn-primary' : 'btn-outline-primary'; ?> py-0">Prac/Tut</a>
                </div>
                <a href="exportAttendance.php?<?= http_build_query($queryExport); ?>" class="btn btn-dark py-0">EXPORT</a>
              </div>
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
                    <?php foreach ($dates as $dateInfo) { 
                      $date = $dateInfo['date'];
                      $createdAt = $dateInfo['createdAt'];
                      $displayDate = date("d-m-Y", strtotime($date));
                    ?>
                      <th><?= $displayDate; ?></th>
                    <?php } ?>
                    <th>Total</th>
                    <th>Percentage</th>
                    <th>Benefit</th>
                    <th>Final Percentage</th>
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
                      <?php
                        $totalClasses = $totalPresent = 0;
                        foreach ($dates as $dateInfo) {
                          $date = $dateInfo['date'];
                          $createdAt = $dateInfo['createdAt'];
                          if (isset($attendanceMap[$student['rollNo']][$student['semester']][$date][$createdAt])) {
                            $present = $attendanceMap[$student['rollNo']][$student['semester']][$date][$createdAt];
                            echo "<td>" . ($present === 'P' ? 'P' : 'A') . "</td>";
                            $totalClasses++;
                            if ($present === 'P') $totalPresent++;
                          } else {
                            echo "<td>-</td>";
                          }
                        }
                        echo "<td>" . ($totalClasses == 0 ? '-' : ($totalPresent . " / " . $totalClasses)) . "</td>";
                        echo "<td>" . ($totalClasses == 0 ? '-' : number_format(($totalClasses == 0 ? 0 : $totalPresent / $totalClasses) * 100, 2)."%") . "</td>";

                        $benefit = $totalClasses > 0 ? ($benefitMap[$student['rollNo']][$student['semester']] ?? null) : null;
                        $finalPercentage = min(($totalClasses == 0 ? 0 : ($totalPresent / $totalClasses) * 100) + ($benefit ?? 0), 100);
                        echo "<td>" . (isset($benefit) ? $benefit . "%" : '-') . "</td>";
                        echo "<td>" . ($totalClasses == 0 && !isset($benefit) ? '-' : number_format($finalPercentage, 2)."%") . "</td>";
                      ?>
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