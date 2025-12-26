<?php
session_start();
if(!isset($_SESSION['admin'])){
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
use PhpOffice\PhpSpreadsheet\Style\Border;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$headings = ["S.No", "Name", "Roll No", "Email", "Course", "Section"];
$sheet->fromArray($headings, NULL, 'A1');

$sheet->getStyle('A1:F1')->applyFromArray([
  'font' => [
    'bold' => true,
    'color' => ['rgb' => 'FFFFFF']
  ],
  'fill' => [
    'fillType' => Fill::FILL_SOLID,
    'color' => ['rgb' => '1E90FF']
  ],
  'borders' => [
    'allBorders' => [
      'borderStyle' => Border::BORDER_THIN,
      'color' => ['rgb' => '000000']
    ]
  ]
]);

foreach (range('A', 'F') as $columnID) {
  $sheet->getColumnDimension($columnID)->setAutoSize(true);
}

$filename = "students_upload_format.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>