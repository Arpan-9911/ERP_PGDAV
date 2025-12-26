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

$selectedCourse = $_GET['course'] ?? '';
$selectedAcademicYear = $_GET['academicYear'] ?? '';
$selectedSemester = $_GET['semester'] ?? '';

if(empty($selectedCourse) || empty($selectedAcademicYear) || empty($selectedSemester)) {
  $_SESSION['error'] = "Invalid parameters for course reports.";
  header("Location: dashboard.php");
  exit();
}

// Fetch attendance / monthly_attendance / society_benefit / ia / ca / practical
$students = [];
$attendanceMap = [];
$benefitMap = [];
$iaMap = [];
$caMap = [];
$practicalMap = [];

// Fetch all students
$sql = "SELECT * FROM enrollment WHERE course = ? AND academicYear = ? AND semester = ? AND nodalId = ? ORDER BY universityRoll ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $selectedCourse, $selectedAcademicYear, $selectedSemester, $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $subjects = [];
    for ($i = 1; $i <= 10; $i++) {
      if (!empty($row["subject$i"])) {
        $subjects[] = $row["subject$i"];
        unset($row["subject$i"]);
      }
    }
    $row['subjects'] = $subjects;
    $students[] = $row;
  }
}

// Fetch all attendance
$sql = "SELECT * FROM attendance WHERE course = ? AND academicYear = ? AND semester = ? AND nodalId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $selectedCourse, $selectedAcademicYear, $selectedSemester, $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    if(!isset($attendanceMap[$row['rollNo']][$row['semester']][$row['subject']])){
      $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']] = [
        'totalClasses' => 1,
        'present' => $row['present'] == 'P' ? 1 : 0,
      ];
    } else {
      $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['totalClasses']++;
      $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['present'] += $row['present'] == 'P' ? 1 : 0;
    }
  }
}

// Fetch all monthly_attendance
$sql = "SELECT * FROM monthly_attendance WHERE course = ? AND academicYear = ? AND semester = ? AND nodalId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $selectedCourse, $selectedAcademicYear, $selectedSemester, $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    if(!isset($attendanceMap[$row['rollNo']][$row['semester']][$row['subject']])){
      $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']] = [
        'totalClasses' => $row['totalClasses'],
        'present' => $row['present'],
      ];
    } else {
      $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['totalClasses'] += $row['totalClasses'];
      $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['present'] += $row['present'];
    }
  }
}

// Fetch all society_benefit
$sql = "SELECT * FROM society_benefit WHERE course = ? AND academicYear = ? AND semester = ? AND nodalId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $selectedCourse, $selectedAcademicYear, $selectedSemester, $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $benefitMap[$row['rollNo']][$row['semester']][$row['subject']] = $row['benefit'];
  }
}

// Fetch all ia
$sql = "SELECT * FROM ia WHERE course = ? AND academicYear = ? AND semester = ? AND nodalId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $selectedCourse, $selectedAcademicYear, $selectedSemester, $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $iaMap[$row['rollNo']][$row['semester']][$row['subject']] = [
      'ia_max' => $row['attendance_max']+$row['assignment_max']+$row['test_max'],
      'ia' => $row['attendance']+$row['assignment']+$row['test'],
    ];
  }
}

// Fetch all ca
$sql = "SELECT * FROM ca WHERE course = ? AND academicYear = ? AND semester = ? AND nodalId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $selectedCourse, $selectedAcademicYear, $selectedSemester, $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $caMap[$row['rollNo']][$row['semester']][$row['subject']] = [
      'ca_max' => $row['ca_max'],
      'ca' => $row['ca'],
    ];
  }
}

// Fetch all practical
$sql = "SELECT * FROM practical WHERE course = ? AND academicYear = ? AND semester = ? AND nodalId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $selectedCourse, $selectedAcademicYear, $selectedSemester, $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $practicalMap[$row['rollNo']][$row['semester']][$row['subject']] = [
      'practical_max' => $row['practical_max'],
      'practical' => $row['practical'],
    ];
  }
}

require_once '../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Course Report");

$sheet->setCellValue('A1', "S.No.");
$sheet->mergeCells("A1:A2");
$sheet->setCellValue('B1', "Name");
$sheet->mergeCells("B1:B2");
$sheet->setCellValue('C1', "Roll No.");
$sheet->mergeCells("C1:C2");
$sheet->setCellValue('D1', "University Roll No.");
$sheet->mergeCells("D1:D2");
$sheet->setCellValue('E1', "Semester");
$sheet->mergeCells("E1:E2");
$sheet->setCellValue('F1', "Course");
$sheet->mergeCells("F1:F2");
$sheet->setCellValue('G1', "Section");
$sheet->mergeCells("G1:G2");
$sheet->setCellValue('H1', "Subject");
$sheet->mergeCells("H1:H2");
$sheet->setCellValue('I1', "Attendance(%)");
$sheet->mergeCells("I1:I2");
$sheet->setCellValue('J1', "IA");
$sheet->mergeCells("J1:K1");
$sheet->setCellValue('L1', "CA");
$sheet->mergeCells("L1:M1");
$sheet->setCellValue('N1', "Practical");
$sheet->mergeCells("N1:O1");

$sheet->setCellValue('J2', "Max");
$sheet->setCellValue('K2', "Obtained");
$sheet->setCellValue('L2', "Max");
$sheet->setCellValue('M2', "Obtained");
$sheet->setCellValue('N2', "Max");
$sheet->setCellValue('O2', "Obtained");

$sheet->getStyle("A1:O2")->getFont()->setBold(true);
$sheet->getStyle("A1:O2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBBDEFB');

$sno = 1;
$row = 3;
foreach($students as $student){
  foreach($student['subjects'] as $subject){
    $attendanceRecord = $attendanceMap[$student['rollNo']][$student['semester']][$subject] ?? '';
    $benefit = $benefitMap[$student['rollNo']][$student['semester']][$subject] ?? 0;
    $ia = $iaMap[$student['rollNo']][$student['semester']][$subject] ?? '';
    $ca = $caMap[$student['rollNo']][$student['semester']][$subject] ?? '';
    $practical = $practicalMap[$student['rollNo']][$student['semester']][$subject] ?? '';

    $attendance = empty($attendanceRecord) ? '-' :
      number_format(min((($attendanceRecord['present'] / $attendanceRecord['totalClasses']) * 100) + (int)$benefit, 100), 2) . '%';
    
    $sheet->setCellValue('A' . $row, $sno++);
    $sheet->setCellValue('B' . $row, strtoupper($student['name']));
    $sheet->setCellValue('C' . $row, $student['rollNo']);
    $sheet->setCellValue('D' . $row, $student['universityRoll']);
    $sheet->setCellValue('E' . $row, $student['semester']);
    $sheet->setCellValue('F' . $row, strtoupper($student['course']));
    $sheet->setCellValue('G' . $row, $student['section']);
    $sheet->setCellValue('H' . $row, $subject);
    $sheet->setCellValue('I' . $row, $attendance);
    $sheet->setCellValue('J' . $row, empty($ia) ? '-' : $ia['ia_max']);
    $sheet->setCellValue('K' . $row, empty($ia) ? '-' : $ia['ia']);
    $sheet->setCellValue('L' . $row, empty($ca) ? '-' : $ca['ca_max']);
    $sheet->setCellValue('M' . $row, empty($ca) ? '-' : $ca['ca']);
    $sheet->setCellValue('N' . $row, empty($practical) ? '-' : $practical['practical_max']);
    $sheet->setCellValue('O' . $row, empty($practical) ? '-' : $practical['practical']);
    $row++;
  }
}

$sheet->getStyle("A1:O".($row - 1))
      ->getBorders()
      ->getAllBorders()
      ->setBorderStyle(Border::BORDER_THIN);

$sheet->getStyle("A1:O2")
      ->getAlignment()
      ->setHorizontal(Alignment::HORIZONTAL_CENTER)
      ->setVertical(Alignment::VERTICAL_CENTER);


foreach (range('A', 'O') as $column) {
  $sheet->getColumnDimension($column)->setAutoSize(true);
}

$footerRow = $row+1;
$sheet->setCellValue("A{$footerRow}", "This is a system generated file and does not require signature.");
$sheet->mergeCells("A{$footerRow}:O{$footerRow}");
$sheet->getStyle("A{$footerRow}:O{$footerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A{$footerRow}:O{$footerRow}")->getFont()->setItalic(true)->getColor()->setARGB('777777');

$spreadsheet->getActiveSheet()->setSelectedCell('A1');
$writer = new Xlsx($spreadsheet);
$filename = strtoupper($selectedCourse)."_Report.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=' . $filename);
header('Cache-Control: max-age=0');
$writer->save('php://output');
?>