<?php
session_start();
if (!isset($_SESSION['admin'])) {
	header("Location: ../index.php");
	exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/* ---------------- FETCH ENROLLMENT DATA ---------------- */

$sql = "
SELECT semester, subject, COUNT(*) AS studentCount
FROM (
  SELECT semester, subject1 AS subject FROM enrollment 
    WHERE status='Current' AND subject1 IS NOT NULL AND TRIM(subject1)!=''
  UNION ALL
  SELECT semester, subject2 FROM enrollment 
    WHERE status='Current' AND subject2 IS NOT NULL AND TRIM(subject2)!=''
  UNION ALL
  SELECT semester, subject3 FROM enrollment 
    WHERE status='Current' AND subject3 IS NOT NULL AND TRIM(subject3)!=''
  UNION ALL
  SELECT semester, subject4 FROM enrollment 
    WHERE status='Current' AND subject4 IS NOT NULL AND TRIM(subject4)!=''
  UNION ALL
  SELECT semester, subject5 FROM enrollment 
    WHERE status='Current' AND subject5 IS NOT NULL AND TRIM(subject5)!=''
  UNION ALL
  SELECT semester, subject6 FROM enrollment 
    WHERE status='Current' AND subject6 IS NOT NULL AND TRIM(subject6)!=''
  UNION ALL
  SELECT semester, subject7 FROM enrollment 
    WHERE status='Current' AND subject7 IS NOT NULL AND TRIM(subject7)!=''
  UNION ALL
  SELECT semester, subject8 FROM enrollment 
    WHERE status='Current' AND subject8 IS NOT NULL AND TRIM(subject8)!=''
  UNION ALL
  SELECT semester, subject9 FROM enrollment 
    WHERE status='Current' AND subject9 IS NOT NULL AND TRIM(subject9)!=''
  UNION ALL
  SELECT semester, subject10 FROM enrollment 
    WHERE status='Current' AND subject10 IS NOT NULL AND TRIM(subject10)!=''
) t
GROUP BY semester, subject
";

$result = $conn->query($sql);
/* ---------------- CREATE EXCEL ---------------- */

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Subject Enrollment');
$headers = [
	'A1' => 'Department',
	'B1' => 'Semester',
	'C1' => 'Type',
	'D1' => 'Subject Code',
	'E1' => 'Subject Name',
	'F1' => 'No. of Students'
];
foreach ($headers as $cell => $value) {
	$sheet->setCellValue($cell, $value);
	$sheet->getStyle($cell)->getFont()->setBold(true);
}
$dataRows = [];

if ($result && $result->num_rows > 0) {
	while ($row = $result->fetch_assoc()) {
		$subjectRaw = $row['subject'];
		preg_match('/\(([^)]+)\)/', $subjectRaw, $m);
		$subjectCode = isset($m[1]) ? trim($m[1]) : '';
		$subjectNameRaw = trim(preg_replace('/^\([^)]+\)/', '', $subjectRaw));
		$department  = 'N/A';
		$subjectName = $subjectNameRaw;
		if ($subjectCode !== '') {
			$subjectCode = $conn->real_escape_string($subjectCode);
			$q = $conn->query("
				SELECT type, department, name
				FROM subjects
				WHERE subjectCode = '$subjectCode' AND name = '" . $conn->real_escape_string($subjectNameRaw) . "'
				LIMIT 1
			");
			if ($q && $q->num_rows > 0) {
				$s = $q->fetch_assoc();
				$department  = $s['department'];
				$subjectName = $s['name'];
				$type				 = $s['type'];
			}
		}
		$dataRows[] = [
			'department'   => $department,
			'semester'     => $row['semester'],
			'type'         => $type,
			'subjectCode'  => $subjectCode,
			'subjectName'  => $subjectName,
			'studentCount' => $row['studentCount']
		];
	}
}
// Sort array by department, then semester, then subjectName
usort($dataRows, function ($a, $b) {
	// Compare department (string)
	$cmp = strcmp($a['department'], $b['department']);
	if ($cmp !== 0) return $cmp;
	// Compare semester (numeric)
	$cmp = intval($a['semester']) <=> intval($b['semester']);
	if ($cmp !== 0) return $cmp;
	// Compare subject name (string)
	return strcmp($a['subjectName'], $b['subjectName']);
});
// Write to Excel
$rowNum = 2;
foreach ($dataRows as $r) {
	$sheet->setCellValue("A$rowNum", $r['department']);
	$sheet->setCellValue("B$rowNum", $r['semester']);
	$sheet->setCellValue("C$rowNum", $r['type']);
	$sheet->setCellValue("D$rowNum", $r['subjectCode']);
	$sheet->setCellValue("E$rowNum", $r['subjectName']);
	$sheet->setCellValue("F$rowNum", $r['studentCount']);
	$rowNum++;
}
/* ---------------- FORMAT ---------------- */
foreach (range('A', 'F') as $col) {
	$sheet->getColumnDimension($col)->setAutoSize(true);
}
/* ---------------- DOWNLOAD ---------------- */

$filename = "Enrollment_Subject_Report_" . date('Y-m-d') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
