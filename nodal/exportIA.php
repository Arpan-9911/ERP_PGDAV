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

require_once '../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("IA Report");

$headers = [
  'S.No.', 'Name', 'Roll No.', 'University Roll No.',
  'Semester', 'Course', 'Section',
  'Attendance ('. ($maxMarks['attendance_max'] ?? "-") .')',
  'Assignment ('. ($maxMarks['assignment_max'] ?? "-") .')',
  'Test ('. ($maxMarks['test_max'] ?? "-") .')',
  'Total ('. ($maxMarks['total_max'] ?? "-") .')',
];

$lastCol = 'K';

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
$sheet->setCellValue('A4', "IA REPORT");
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
  $sheet->setCellValue("H{$row}", $IaMap[$student['rollNo']][$student['semester']]['attendance'] ?? '-');
  $sheet->setCellValue("I{$row}", $IaMap[$student['rollNo']][$student['semester']]['assignment'] ?? '-');
  $sheet->setCellValue("J{$row}", $IaMap[$student['rollNo']][$student['semester']]['test'] ?? '-');
  $sheet->setCellValue("K{$row}", $IaMap[$student['rollNo']][$student['semester']]['total'] ?? '-');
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

$spreadsheet->getActiveSheet()->setSelectedCell('A1');
$writer = new Xlsx($spreadsheet);
$filename = strtoupper($subject)."_IA_Report.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=' . $filename);
header('Cache-Control: max-age=0');
$writer->save('php://output');

?>
