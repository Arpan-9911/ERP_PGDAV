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

require_once '../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$sql = "SELECT * FROM enrollment WHERE status = 'Current' AND nodalId = '$nodalId' ORDER BY CAST(universityRoll AS UNSIGNED)";
$res = mysqli_query($conn, $sql);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Enrollment Data');

/* Headers */
$headers = [
  '#', 'Name', 'Roll No', 'University Roll No', 'Semester',
  'Course', 'Section', 'Mobile',
  'Subject 1', 'Subject 2', 'Subject 3', 'Subject 4', 'Subject 5',
  'Subject 6', 'Subject 7', 'Subject 8', 'Subject 9', 'Subject 10'
];
$col = 'A';
foreach ($headers as $header) {
  $sheet->setCellValue($col . '1', $header);
  $col++;
}
$sheet->getStyle('A1:S1')->applyFromArray([
  'font' => ['bold' => true],
  'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
  'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
]);

$rowNum = 2;
$i = 1;
while ($row = mysqli_fetch_assoc($res)) {
  $sheet->setCellValue("A$rowNum", $i++);
  $sheet->setCellValue("B$rowNum", $row['name']);
  $sheet->setCellValue("C$rowNum", $row['rollNo']);
  $sheet->setCellValue("D$rowNum", $row['universityRoll']);
  $sheet->setCellValue("E$rowNum", $row['semester']);
  $sheet->setCellValue("F$rowNum", $row['course']);
  $sheet->setCellValue("G$rowNum", $row['section']);
  $sheet->setCellValue("H$rowNum", $row['mobile']);
  for ($s = 1; $s <= 10; $s++) {
    $sheet->setCellValue(chr(72 + $s) . $rowNum, $row["subject$s"]);
  }
  $rowNum++;
}
foreach (range('A', 'S') as $col) {
  $sheet->getColumnDimension($col)->setAutoSize(true);
}

$sheet2 = $spreadsheet->createSheet();
$sheet2->setTitle('Subjects Summary');
$headers = [
  'A1' => 'Department',
  'B1' => 'Semester',
  'C1' => 'Type',
  'D1' => 'Subject Code',
  'E1' => 'Subject Name',
  'F1' => 'No. of Students'
];
foreach ($headers as $cell => $value) {
  $sheet2->setCellValue($cell, $value);
  $sheet2->getStyle($cell)->getFont()->setBold(true);
}
$collection = [];
for( $i = 1; $i <= 10; $i++ ) {
	$sql = "SELECT semester, subject$i AS subject, COUNT(*) AS studentCount
					FROM enrollment
					WHERE subject$i IS NOT NULL AND TRIM(subject$i) != '' AND status = 'Current' AND nodalId = '$nodalId'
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
	$sheet2->setCellValue("A$rowNum", $r['department']);
	$sheet2->setCellValue("B$rowNum", $r['semester']);
	$sheet2->setCellValue("C$rowNum", $r['type']);
	$sheet2->setCellValue("D$rowNum", $r['subjectCode']);
	$sheet2->setCellValue("E$rowNum", $r['subjectName']);
	$sheet2->setCellValue("F$rowNum", $r['studentCount']);
	$rowNum++;
}
foreach (range('A', 'F') as $col) {
  $sheet2->getColumnDimension($col)->setAutoSize(true);
}

$spreadsheet->getActiveSheet()->setSelectedCell('A1');
$spreadsheet->setActiveSheetIndex(0);
$spreadsheet->getActiveSheet()->setSelectedCell('A1');
$writer = new Xlsx($spreadsheet);
$filename = "Enrollment.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=' . $filename);
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit();
?>