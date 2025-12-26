<?php
session_start();
if(!isset($_SESSION['nodal'])){
  header("Location: ../index.php");
  exit();
}

ini_set('max_execution_time', 150);
ini_set('memory_limit', '256M');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
$nodalId = $_SESSION['nodal'];
$students = [];
$attendanceMap = [];
$benefitMap = [];
$iaMap = [];
$caMap = [];
$practicalMap = [];
$maxSubject = 0;

// Fetch all enrollment
$sql = "SELECT * FROM enrollment WHERE nodalId = ? AND status = 'Current' ORDER BY universityRoll ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nodalId);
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
    if($maxSubject < count($subjects)){
      $maxSubject = count($subjects);
    }
    $row['subjects'] = $subjects;
    $students[] = $row;
  }
}

// Fetch all attendance
$sql = "SELECT subject, semester, rollNo,
          COUNT(*) AS totalClasses,
          SUM(present = 'P') AS present
        FROM attendance
        WHERE nodalId = ? AND status = 'Current'
        GROUP BY subject, semester, rollNo";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $attendanceMap[$row['subject']][$row['semester']][$row['rollNo']] = [
      'totalClasses' => $row['totalClasses'],
      'present' => $row['present'],
    ];
  }
}

// Fetch all monthly_attendance
$sql = "SELECT subject, semester, rollNo,
          SUM(totalClasses) AS totalClasses,
          SUM(present) AS present
        FROM monthly_attendance
        WHERE nodalId = ? AND status = 'Current'
        GROUP BY subject, semester, rollNo";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    if (!isset($attendanceMap[$row['subject']][$row['semester']][$row['rollNo']])) {
      $attendanceMap[$row['subject']][$row['semester']][$row['rollNo']] = [
        'totalClasses' => $row['totalClasses'],
        'present' => $row['present'],
      ];
    } else {
      $attendanceMap[$row['subject']][$row['semester']][$row['rollNo']]['totalClasses'] += $row['totalClasses'];
      $attendanceMap[$row['subject']][$row['semester']][$row['rollNo']]['present'] += $row['present'];
    }
  }
}

// Fetch all society_benefit
$sql = "SELECT subject, semester, rollNo, benefit FROM society_benefit WHERE nodalId = ? AND status = 'Current'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $benefitMap[$row['subject']][$row['semester']][$row['rollNo']] = $row['benefit'];
  }
}

// Fetch all ia
$sql = "SELECT subject, semester, rollNo, 
        attendance, assignment, test, attendance_max, assignment_max, test_max
        FROM ia WHERE nodalId = ? AND status = 'Current'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $iaMap[$row['subject']][$row['semester']][$row['rollNo']] = [
      'ia_max' => $row['attendance_max']+$row['assignment_max']+$row['test_max'],
      'ia' => $row['attendance']+$row['assignment']+$row['test'],
    ];
  }
}

// Fetch all ca
$sql = "SELECT subject, semester, rollNo, ca_max, ca 
        FROM ca WHERE nodalId = ? AND status = 'Current'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $caMap[$row['subject']][$row['semester']][$row['rollNo']] = [
      'ca_max' => $row['ca_max'],
      'ca' => $row['ca'],
    ];
  }
}

// Fetch all practical
$sql = "SELECT subject, semester, rollNo, practical_max, practical
        FROM practical WHERE nodalId = ? AND status = 'Current'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nodalId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $practicalMap[$row['subject']][$row['semester']][$row['rollNo']] = [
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
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Attendance Report");

$headers = ['S.No.', 'Name', 'Roll No.', 'University Roll No.', 'Semester', 'Course', 'Section'];
for($i = 0; $i < $maxSubject; $i++){
  $headers[] = 'Subject ' . ($i + 1);
}
$headers[] = 'Average Percentage';
$lastCol = Coordinate::stringFromColumnIndex(count($headers));
$sheet->fromArray($headers, null, 'A1');
$sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
$sheet->getStyle("A1:{$lastCol}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A1:{$lastCol}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBBDEFB');

$sno = 1;
$row = 2;
foreach($students as $student){
  $sheet->setCellValue('A' . $row, $sno++);
  $sheet->setCellValue('B' . $row, strtoupper($student['name']));
  $sheet->setCellValue('C' . $row, $student['rollNo']);
  $sheet->setCellValue('D' . $row, $student['universityRoll']);
  $sheet->setCellValue('E' . $row, $student['semester']);
  $sheet->setCellValue('F' . $row, strtoupper($student['course']));
  $sheet->setCellValue('G' . $row, $student['section']);

  $col = 'H';
  $total = 0;
  $divisor = 0;
  foreach($student['subjects'] as $subject){
    $attendanceRecord = $attendanceMap[$subject][$student['semester']][$student['rollNo']] ?? '';
    $benefit = $benefitMap[$subject][$student['semester']][$student['rollNo']] ?? 0;
    $attendance = empty($attendanceRecord) ? '' :
      number_format(min((($attendanceRecord['present'] / $attendanceRecord['totalClasses']) * 100) + (int)$benefit, 100), 2);
    if(!empty($attendance)){
      $total += $attendance;
      $divisor++;
    }
    $toPrint = $subject . " (" . (!empty($attendance) ? ($attendance . '%') : 'Not Marked') . ")";;
    $sheet->setCellValue($col.$row, $toPrint);
    $col++;
  }
  $sheet->setCellValue($col.$row, empty($divisor) ? 'Not Marked' : number_format($total / $divisor, 2) . '%');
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

// =============== SHEET - 2 ===============
$sheet = $spreadsheet->createSheet();
$sheet->setTitle('IA_CA_PRACTICAL Report');

$headers = ['S.No.', 'Name', 'Roll No.', 'University Roll No.', 'Semester', 'Course', 'Section', 'Subject', 'IA(Max)', 'Obtained', 'CA(Max)', 'Obtained', 'Practical(Max)', 'Obtained'];
$lastCol = 'N';
$sheet->fromArray($headers, null, 'A1');
$sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
$sheet->getStyle("A1:{$lastCol}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A1:{$lastCol}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBBDEFB');

$sno = 1;
$row = 2;
foreach($students as $student){
  foreach($student['subjects'] as $subject){
    $iaRecord = $iaMap[$subject][$student['semester']][$student['rollNo']] ?? '';
    $caRecord = $caMap[$subject][$student['semester']][$student['rollNo']] ?? '';
    $practicalRecord = $practicalMap[$subject][$student['semester']][$student['rollNo']] ?? '';
    $sheet->setCellValue('A' . $row, $sno++);
    $sheet->setCellValue('B' . $row, strtoupper($student['name']));
    $sheet->setCellValue('C' . $row, $student['rollNo']);
    $sheet->setCellValue('D' . $row, $student['universityRoll']);
    $sheet->setCellValue('E' . $row, $student['semester']);
    $sheet->setCellValue('F' . $row, strtoupper($student['course']));
    $sheet->setCellValue('G' . $row, $student['section']);
    $sheet->setCellValue('H' . $row, $subject);
    if(!empty($iaRecord)){
      $sheet->setCellValue('I' . $row, $iaRecord['ia_max']);
      $sheet->setCellValue('J' . $row, $iaRecord['ia']);
    } else {
      $sheet->setCellValue('I' . $row, '-');
      $sheet->setCellValue('J' . $row, '-');
    }
    if(!empty($caRecord)){
      $sheet->setCellValue('K' . $row, $caRecord['ca_max']);
      $sheet->setCellValue('L' . $row, $caRecord['ca']);
    } else {
      $sheet->setCellValue('K' . $row, '-');
      $sheet->setCellValue('L' . $row, '-');
    }
    if(!empty($practicalRecord)){
      $sheet->setCellValue('M' . $row, $practicalRecord['practical_max']);
      $sheet->setCellValue('N' . $row, $practicalRecord['practical']);
    } else {
      $sheet->setCellValue('M' . $row, '-');
      $sheet->setCellValue('N' . $row, '-');
    }
    $row++;
  }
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
$filename = "Students_Overall_Report.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=' . $filename);
header('Cache-Control: max-age=0');
$writer->save('php://output');
?>