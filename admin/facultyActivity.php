<?php
session_start();
if(!isset($_SESSION['admin'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
$teachers = [];
$sql = $conn->query("SELECT id, name, department FROM faculty WHERE id NOT IN (1,2) ORDER BY department, name");
while ($row = $sql->fetch_assoc()) {
  $teachers[$row['id']] = [
    'name' => $row['name'],
    'department' => $row['department']
  ];
}

$subjectsMap = [];
$sql = $conn->query("SELECT DISTINCT teacherId, subject FROM teacher_subjects WHERE status = 'Current'");
while ($row = $sql->fetch_assoc()) {
  $subjectsMap[$row['teacherId']][] = $row['subject'];
}

function fetchMarked($conn, $table) {
  $data = [];
  $q = $conn->query("
    SELECT DISTINCT teacherId, subject
    FROM $table WHERE status = 'Current'
  ");
  while ($row = $q->fetch_assoc()) {
    $data[$row['teacherId']][$row['subject']] = true;
  }
  return $data;
}
$iaMap        = fetchMarked($conn, 'ia');
$caMap        = fetchMarked($conn, 'ca');
$practicalMap = fetchMarked($conn, 'practical');

$rows = [];
$sno = 1;
foreach ($teachers as $id => $teacher) {
  if(empty($subjectsMap[$id])) {
    $rows[] = [
      'sno'         => $sno++,
      'name'        => $teacher['name'],
      'department'  => $teacher['department'],
      'subject'     => '-',
      'ia'          => '-',
      'ca'          => '-',
      'practical'   => '-',
    ];
    continue;
  }
  foreach ($subjectsMap[$id] as $subject) {
    $rows[] = [
      'sno'         => $sno++,
      'name'        => $teacher['name'],
      'department'  => $teacher['department'],
      'subject'     => $subject,
      'ia'          => isset($iaMap[$id][$subject]) ? '✔' : '✘',
      'ca'          => isset($caMap[$id][$subject]) ? '✔' : '✘',
      'practical'   => isset($practicalMap[$id][$subject]) ? '✔' : '✘',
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
$sheet->setTitle("FACULTY ACTIVITY");

// Headings
$sheet->fromArray(
  ['S.No.', 'Teacher', 'Department', 'Subject', 'IA', 'CA', 'Practical'],
  null,
  'A1'
);

// Data
$rowNo = 2;
foreach ($rows as $row) {
  $sheet->fromArray(
    [$row['sno'], $row['name'], $row['department'], $row['subject'], $row['ia'], $row['ca'], $row['practical']],
    null,
    'A'.$rowNo++,
    true
  );
}

$lastRow = $rowNo - 1;
$sheet->getStyle("A1:G{$lastRow}")
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

foreach(range('A', 'G') as $c){
  $sheet->getColumnDimension($c)->setAutoSize(true);
}

$writer = new Xlsx($spreadsheet);
$filename = "Faculty_Activity.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=' . $filename);
header('Cache-Control: max-age=0');
$writer->save('php://output');

?>
