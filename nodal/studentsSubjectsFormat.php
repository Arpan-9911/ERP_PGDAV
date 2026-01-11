<?php
session_start();
if(!isset($_SESSION['nodal'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$headers = ['S.No.', 'Name', 'Roll No.', 'University Roll No.', 'Semester', 'Course', 'Section'];
for ($i = 1; $i <= 10; $i++) {
  $headers[] = "Subject$i";
}
$headers[] = 'Mobile';

$sheet->fromArray($headers, null, 'A1');
$style = [
  'font' => ['bold' => true],
  'fill' => [
    'fillType' => Fill::FILL_SOLID,
    'startColor' => ['rgb' => 'D9E1F2']
  ]
];
$sheet->getStyle('A1:Q1')->applyFromArray($style);

foreach (range('A', 'Q') as $col) {
  $sheet->getColumnDimension($col)->setAutoSize(true);
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="students_enrollment_format.xlsx"');
header('Cache-Control: max-age=0');

// Output file
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
