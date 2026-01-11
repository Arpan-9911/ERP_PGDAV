<?php
session_start();
if (!isset($_SESSION['admin'])) {
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../vendor/autoload.php';
include_once '../includes/db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/* -----------------------------------------
   HELPER: GET SEMESTERS FOR A SUBJECT
------------------------------------------*/
function getSubjectSemesters(mysqli $conn, string $subject): string {
  $semesters = [];

  // FROM FORMS
  $res = $conn->query("SELECT semester, data FROM forms");
  while ($r = $res->fetch_assoc()) {
    $data = json_decode($r['data'], true);
    if (!$data) continue;

    foreach ($data as $list) {
      if (in_array($subject, $list, true)) {
        $semesters[] = (int)$r['semester'];
        break;
      }
    }
  }

  // FROM SUBMISSIONS
  $stmt = $conn->prepare("
    SELECT semester
    FROM submissions
    WHERE JSON_SEARCH(data,'one', ?) IS NOT NULL
  ");
  $stmt->bind_param("s", $subject);
  $stmt->execute();
  $res = $stmt->get_result();

  while ($r = $res->fetch_assoc()) {
    $semesters[] = (int)$r['semester'];
  }

  $semesters = array_unique($semesters);
  sort($semesters, SORT_NUMERIC);

  return implode(',', $semesters);
}

/* -----------------------------------------
   INPUTS
------------------------------------------*/
$department = $_GET['department'] ?? '';
$semester   = !empty($_GET['semester']) ? (int)$_GET['semester'] : null;

if ($department === '') {
  die("Department is required");
}

/* -----------------------------------------
   COLLECT SUBJECTS
------------------------------------------*/
$subjects = [];

// FROM FORMS
$formSql = "SELECT semester, data FROM forms";
if ($semester !== null) $formSql .= " WHERE semester = $semester";

$formRes = $conn->query($formSql);
while ($f = $formRes->fetch_assoc()) {
  $formData = json_decode($f['data'], true);
  if (!$formData) continue;

  foreach ($formData as $course => $list) {
    foreach ($list as $subject) {
      if (strpos($subject, "[$department]") !== false) {
        $subjects[$subject] = $course;
      }
    }
  }
}

// FROM SUBMISSIONS
if ($semester !== null) {
  $stmt = $conn->prepare("SELECT data FROM submissions WHERE semester = ?");
  $stmt->bind_param("i", $semester);
} else {
  $stmt = $conn->prepare("SELECT data FROM submissions");
}

$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
  $data = json_decode($row['data'], true);
  if (!$data) continue;

  foreach ($data as $course => $subject) {
    if ($subject && strpos($subject, "[$department]") !== false) {
      $subjects[$subject] = $course;
    }
  }
}

/* -----------------------------------------
   SORT
------------------------------------------*/
$rows = [];
foreach ($subjects as $subject => $course) {
  $rows[] = ['course' => $course, 'subject' => $subject];
}

usort($rows, fn($a, $b) =>
  strcasecmp($a['course'], $b['course'])
  ?: strcasecmp($a['subject'], $b['subject'])
);

/* -----------------------------------------
   COUNT QUERY
------------------------------------------*/
if ($semester !== null) {
  $countStmt = $conn->prepare("
    SELECT COUNT(*) total,
           SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) approved
    FROM submissions
    WHERE semester = ?
    AND JSON_SEARCH(data,'one', ?) IS NOT NULL
  ");
} else {
  $countStmt = $conn->prepare("
    SELECT COUNT(*) total,
           SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) approved
    FROM submissions
    WHERE JSON_SEARCH(data,'one', ?) IS NOT NULL
  ");
}

/* -----------------------------------------
   CREATE EXCEL
------------------------------------------*/
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->fromArray(
  ['Course', 'Subject', 'Semesters', 'Total', 'Approved'],
  null,
  'A1'
);

$rowNo = 2;

foreach ($rows as $r) {

  if ($semester !== null) {
    $countStmt->bind_param("is", $semester, $r['subject']);
  } else {
    $countStmt->bind_param("s", $r['subject']);
  }

  $countStmt->execute();
  $c = $countStmt->get_result()->fetch_assoc();
  $shortCourse = strtok($r['course'], ' ');

  $sheet->fromArray([
    $shortCourse,
    $r['subject'],
    getSubjectSemesters($conn, $r['subject']),
    $c['total'] ?? 0,
    $c['approved'] ?? 0
  ], null, "A{$rowNo}", true);

  $rowNo++;
}

/* -----------------------------------------
   DOWNLOAD
------------------------------------------*/
$filename = "Submissions_Report_{$department}";
if ($semester) $filename .= "_Sem{$semester}";
$filename .= ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
