<?php
session_start();
if (!isset($_SESSION['nodal'])) {
  header("Location: ../index.php");
  exit();
}

require '../vendor/autoload.php';
include_once '../includes/db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ---------------- NODAL → SEMESTERS ----------------
$nodalId = $_SESSION['nodal'];
if ($nodalId == 1) $semesters = [1,2];
elseif ($nodalId == 2) $semesters = [3,4];
elseif ($nodalId == 3) $semesters = [5,6];
else $semesters = [7,8];

// ---------------- FETCH DATA ----------------
$sql = "
  SELECT name, rollNo, universityRoll, semester, course, section, data, updatedAt
  FROM submissions
  WHERE status = 'Approved'
  AND semester IN (" . implode(',', $semesters) . ")
";
$result = $conn->query($sql);

// ---------------- COLLECT JSON KEYS ----------------
$rows = [];
$jsonKeys = [];

while ($row = $result->fetch_assoc()) {
  $json = json_decode($row['data'], true);

  if (is_array($json)) {
    foreach ($json as $key => $value) {
      $jsonKeys[$key] = true; // unique keys
    }
  }

  $row['json'] = $json;
  $rows[] = $row;
}

$jsonKeys = array_keys($jsonKeys);
sort($jsonKeys); // optional (nice ordering)

// ---------------- CREATE EXCEL ----------------
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ---------------- HEADERS ----------------
$headers = [
  'Name', 'Roll No', 'University Roll',
  'Semester', 'Course', 'Section'
];

foreach ($jsonKeys as $key) {
  $headers[] = strtoupper($key);
}

$headers[] = 'UPDATED AT';

$sheet->fromArray($headers, NULL, 'A1');

// ---------------- DATA ROWS ----------------
$rowNum = 2;

foreach ($rows as $row) {

  $rowData = [
    $row['name'],
    $row['rollNo'],
    $row['universityRoll'],
    $row['semester'],
    $row['course'],
    $row['section']
  ];

  foreach ($jsonKeys as $key) {
    $value = $row['json'][$key] ?? '';
    // clean subject prefix if any
    $value = preg_replace('/^\[[^\]]+\]\s*/', '', $value);
    $rowData[] = $value;
  }

  $rowData[] = $row['updatedAt'];

  $sheet->fromArray($rowData, NULL, 'A' . $rowNum);
  $rowNum++;
}

// ---------------- AUTO WIDTH ----------------
$lastCol = $sheet->getHighestColumn();
foreach (range('A', $lastCol) as $col) {
  $sheet->getColumnDimension($col)->setAutoSize(true);
}

// ---------------- DOWNLOAD ----------------
$filename = "Approved_Submissions_With_JSON_Keys.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
