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

$sql = "SELECT * FROM faculty WHERE id = $teacherId";
$result = $conn->query($sql);
$teacher = $result->fetch_assoc();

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

$classType = 'Theory';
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
        WHERE teacherId = ? AND classType = ?
          AND subject = ? AND status = 'Current'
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
        $semesterFilter $courseFilter $sectionFilter AND nodalId = ?";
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

require_once '../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Theory Attendance");

$headers = ['S.No.', 'Name', 'Roll No.', 'University Roll No.', 'Semester', 'Course', 'Section'];
foreach ($dates as $dateEntry) {
  $date = $dateEntry['date'];
  $headers[] = date('d-m-Y', strtotime($date));
}
$headers[] = 'Total';
$headers[] = 'Percentage';
$headers[] = 'Society Benefit';
$headers[] = 'Final Percentage';

$lastCol = Coordinate::stringFromColumnIndex(count($headers));

// Faculty Details
$sheet->setCellValue('A1', strtoupper($teacher['name']));
$sheet->mergeCells("A1:{$lastCol}1");
$sheet->setCellValue('A2', strtoupper($teacher['department'])." | ".strtoupper($teacher['designation'] ?? "FACULTY"));
$sheet->mergeCells("A2:{$lastCol}2");
$sheet->setCellValue('A3', strtoupper($subject)
  . (!empty($course) ? ' - ' . strtoupper($course) : '')
  . (!empty($sections) ? ' - SEC ' . implode(',', $sections) : '')
  . (!empty($semester) ? ' - SEM ' . $semester : ''));
$sheet->mergeCells("A3:{$lastCol}3");
$sheet->setCellValue('A4', "THEORY ATTENDANCE REPORT");
$sheet->mergeCells("A4:{$lastCol}4");
$sheet->getStyle("A1:{$lastCol}4")->getFont()->setBold(true);
$sheet->getStyle("A1:{$lastCol}4")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A1:{$lastCol}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBBDEFB');

// Set Headers
$sheet->fromArray($headers, null, 'A5');
$sheet->getStyle("A5:{$lastCol}5")->getFont()->setBold(true);
$sheet->getStyle("A5:{$lastCol}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBBDEFB');

// Set Attendance Records
$row = 6;
foreach ($students as $student) {
  $sheet->setCellValue("A{$row}", $row - 5);
  $sheet->setCellValue("B{$row}", strtoupper($student['name']));
  $sheet->setCellValue("C{$row}", $student['rollNo']);
  $sheet->setCellValue("D{$row}", $student['universityRoll']);
  $sheet->setCellValue("E{$row}", $student['semester']);
  $sheet->setCellValue("F{$row}", strtoupper($student['course']));
  $sheet->setCellValue("G{$row}", $student['section']);

  $col = 'H';
  $totalClasses = $totalPresent = 0;
  foreach ($dates as $dateInfo) {
    $date = $dateInfo['date'];
    $createdAt = $dateInfo['createdAt'];
    if (isset($attendanceMap[$student['rollNo']][$student['semester']][$date][$createdAt])) {
      $present = $attendanceMap[$student['rollNo']][$student['semester']][$date][$createdAt];
      $sheet->setCellValue($col.$row, $present);
      $totalClasses++;
      if ($present === 'P') $totalPresent++;
    } else {
      $sheet->setCellValue($col.$row, '-');
    }
    $col++;
  }
  $sheet->setCellValue($col++ .$row, $totalClasses == 0 ? '-' : ($totalPresent . " / " . $totalClasses));
  $sheet->setCellValue($col++ .$row, $totalClasses == 0 ? '-' : number_format(($totalClasses == 0 ? 0 : $totalPresent / $totalClasses) * 100, 2)."%");

  $benefit = $totalClasses > 0 ? ($benefitMap[$student['rollNo']][$student['semester']] ?? null) : null;
  $finalPercentage = min(($totalClasses == 0 ? 0 : ($totalPresent / $totalClasses) * 100) + ($benefit ?? 0), 100);
  $sheet->setCellValue($col++ .$row, isset($benefit) ? $benefit . "%" : '-');
  $sheet->setCellValue($col++ .$row, $totalClasses == 0 && !isset($benefit) ? '-' : number_format($finalPercentage, 2)."%");

  $row++;
}

// Auto-resize and border
$sheet->getStyle("A1:{$lastCol}".($row - 1))
      ->getBorders()
      ->getAllBorders()
      ->setBorderStyle(Border::BORDER_THIN);

foreach (range('A', $lastCol) as $column) {
  $sheet->getColumnDimension($column)->setAutoSize(true);
}

$footerRow = $row+1;
$sheet->setCellValue("A{$footerRow}", "This is a system generated file and does not require signature.");
$sheet->mergeCells("A{$footerRow}:{$lastCol}{$footerRow}");
$sheet->getStyle("A{$footerRow}:{$lastCol}{$footerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A{$footerRow}:{$lastCol}{$footerRow}")->getFont()->setItalic(true)->getColor()->setARGB('777777');


// Change to Sheet 2
$sheet = $spreadsheet->createSheet();
$sheet->setTitle('Practical_Tutorial Attendance');

$classType = 'Prac/tut';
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

$headers = ['S.No.', 'Name', 'Roll No.', 'University Roll No.', 'Semester', 'Course', 'Section'];
foreach ($dates as $dateEntry) {
  $date = $dateEntry['date'];
  $headers[] = date('d-m-Y', strtotime($date));
}
$headers[] = 'Total';
$headers[] = 'Percentage';
$headers[] = 'Society Benefit';
$headers[] = 'Final Percentage';

$lastCol = Coordinate::stringFromColumnIndex(count($headers));

// Faculty Details
$sheet->setCellValue('A1', strtoupper($teacher['name']));
$sheet->mergeCells("A1:{$lastCol}1");
$sheet->setCellValue('A2', strtoupper($teacher['department'])." | ".strtoupper($teacher['designation'] ?? "FACULTY"));
$sheet->mergeCells("A2:{$lastCol}2");
$sheet->setCellValue('A3', strtoupper($subject)
  . (!empty($course) ? ' - ' . strtoupper($course) : '')
  . (!empty($sections) ? ' - SEC ' . implode(',', $sections) : '')
  . (!empty($semester) ? ' - SEM ' . $semester : ''));
$sheet->mergeCells("A3:{$lastCol}3");
$sheet->setCellValue('A4', "PRACTICAL/TUTORIAL ATTENDANCE REPORT");
$sheet->mergeCells("A4:{$lastCol}4");
$sheet->getStyle("A1:{$lastCol}4")->getFont()->setBold(true);
$sheet->getStyle("A1:{$lastCol}4")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A1:{$lastCol}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBBDEFB');

// Set Headers
$sheet->fromArray($headers, null, 'A5');
$sheet->getStyle("A5:{$lastCol}5")->getFont()->setBold(true);
$sheet->getStyle("A5:{$lastCol}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBBDEFB');

// Set Attendance Records
$row = 6;
foreach ($students as $student) {
  $sheet->setCellValue("A{$row}", $row - 5);
  $sheet->setCellValue("B{$row}", strtoupper($student['name']));
  $sheet->setCellValue("C{$row}", $student['rollNo']);
  $sheet->setCellValue("D{$row}", $student['universityRoll']);
  $sheet->setCellValue("E{$row}", $student['semester']);
  $sheet->setCellValue("F{$row}", strtoupper($student['course']));
  $sheet->setCellValue("G{$row}", $student['section']);

  $col = 'H';
  $totalClasses = $totalPresent = 0;
  foreach ($dates as $dateInfo) {
    $date = $dateInfo['date'];
    $createdAt = $dateInfo['createdAt'];
    if (isset($attendanceMap[$student['rollNo']][$student['semester']][$date][$createdAt])) {
      $present = $attendanceMap[$student['rollNo']][$student['semester']][$date][$createdAt];
      $sheet->setCellValue($col.$row, $present);
      $totalClasses++;
      if ($present === 'P') $totalPresent++;
    } else {
      $sheet->setCellValue($col.$row, '-');
    }
    $col++;
  }
  $sheet->setCellValue($col++ .$row, $totalClasses == 0 ? '-' : ($totalPresent . " / " . $totalClasses));
  $sheet->setCellValue($col++ .$row, $totalClasses == 0 ? '-' : number_format(($totalClasses == 0 ? 0 : $totalPresent / $totalClasses) * 100, 2)."%");

  $benefit = $totalClasses > 0 ? ($benefitMap[$student['rollNo']][$student['semester']] ?? null) : null;
  $finalPercentage = min(($totalClasses == 0 ? 0 : ($totalPresent / $totalClasses) * 100) + ($benefit ?? 0), 100);
  $sheet->setCellValue($col++ .$row, isset($benefit) ? $benefit . "%" : '-');
  $sheet->setCellValue($col++ .$row, $totalClasses == 0 && !isset($benefit) ? '-' : number_format($finalPercentage, 2)."%");

  $row++;
}

// Auto-resize and border
$sheet->getStyle("A1:{$lastCol}".($row - 1))
      ->getBorders()
      ->getAllBorders()
      ->setBorderStyle(Border::BORDER_THIN);

foreach (range('A', $lastCol) as $column) {
  $sheet->getColumnDimension($column)->setAutoSize(true);
}

$footerRow = $row+1;
$sheet->setCellValue("A{$footerRow}", "This is a system generated file and does not require signature.");
$sheet->mergeCells("A{$footerRow}:{$lastCol}{$footerRow}");
$sheet->getStyle("A{$footerRow}:{$lastCol}{$footerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A{$footerRow}:{$lastCol}{$footerRow}")->getFont()->setItalic(true)->getColor()->setARGB('777777');

$spreadsheet->setActiveSheetIndex(0);
$spreadsheet->getActiveSheet()->setSelectedCell('A1');
$writer = new Xlsx($spreadsheet);
$filename = strtoupper($subject)."_Attendance_Report.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=' . $filename);
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit();
?>
