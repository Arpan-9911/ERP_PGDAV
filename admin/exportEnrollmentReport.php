<?php
session_start();
if (!isset($_SESSION['admin'])) {
	header("Location: ../index.php");
	exit();
}

ini_set('memory_limit', '512M');
set_time_limit(0);

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/* ---------------- FETCH ENROLLMENT DATA ---------------- */
$collection = [];
for( $i = 1; $i <= 10; $i++ ) {
	$sql = "SELECT semester, subject$i AS subject, COUNT(*) AS studentCount
					FROM enrollment
					WHERE subject$i IS NOT NULL AND TRIM(subject$i) != '' AND status = 'Current'
					GROUP BY semester, subject$i";
	$result = $conn->query($sql);
	while ($row = $result->fetch_assoc()) {
		if(isset($collection[$row["semester"]][$row["subject"]])) {
			$collection[$row["semester"]][$row["subject"]] += $row["studentCount"];
		} else {
			$collection[$row["semester"]][$row["subject"]] = $row["studentCount"];
		}
	}
}
// echo mysqli_num_rows($result);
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
if (count($collection) > 0) {
	$subjectsMap = [];
	$res = $conn->query("SELECT subjectCode, name, department, type FROM subjects");
	while ($r = $res->fetch_assoc()) {
		$key = trim($r['subjectCode']).'|'.trim($r['name']);
		$subjectsMap[$key] = $r;
	}
	foreach ($collection as $semester => $subjects) {
		foreach ($subjects as $subject => $studentCount) {
			$subjectRaw = $subject;
			preg_match('/\(([^)]+)\)/', $subjectRaw, $m);
			$subjectCode = isset($m[1]) ? trim($m[1]) : '';
			$subjectNameRaw = trim(preg_replace('/^\([^)]+\)/', '', $subjectRaw));
			$department  = 'N/A';
			$subjectName = $subjectNameRaw;
			$type        = 'N/A';
			$key 				 = trim($subjectCode).'|'.trim($subjectNameRaw);
			if (isset($subjectsMap[$key])) {
				$department  = $subjectsMap[$key]['department'];
				$subjectName = $subjectsMap[$key]['name'];
				$type        = $subjectsMap[$key]['type'];
			}
			$dataRows[] = [
				'department'   => $department,
				'semester'     => $semester,
				'type'         => $type,
				'subjectCode'  => $subjectCode,
				'subjectName'  => $subjectName,
				'studentCount' => $studentCount
			];
		}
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
/* ---------------- DOWNLOAD ---------------- */
$writer = new Xlsx($spreadsheet);
$filename = "Enrollment_Subject_Report_" . date('Y-m-d') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit();
?>