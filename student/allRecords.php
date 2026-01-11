<?php
$enrollment = [];
// Get Enrollment Details
$sql = "SELECT * FROM enrollment WHERE rollNo = '$student[rollNo]' AND status = 'CURRENT'";
$result = $conn->query($sql);
$enrollment = $result->fetch_assoc();

$subjects = [];
if(!empty($enrollment)){
  for($i = 1; $i <= 10; $i++){
    if(!empty($enrollment['subject'.$i]) && !in_array($enrollment['subject'.$i], $subjects)){
      $subjects[] = $enrollment['subject'.$i];
    }
  }
}

// Attendance Record
$attendance = [];
$sql = "SELECT subject, COUNT(*) AS totalClasses, SUM(present = 'P') AS present
        FROM attendance
        WHERE rollNo = '$student[rollNo]' AND status = 'Current'
        GROUP BY subject";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()){
  $attendance[$row['subject']] = [
    'totalClasses' => $row['totalClasses'],
    'present' => $row['present'],
  ];
}

// Monthly Attendance Record
$sql = "SELECT subject, SUM(totalClasses) AS totalClasses, SUM(present) AS present
        FROM monthly_attendance
        WHERE rollNo = '$student[rollNo]' AND status = 'Current'
        GROUP BY subject";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()){
  if(isset($attendance[$row['subject']])){
    $attendance[$row['subject']]['totalClasses'] += $row['totalClasses'];
    $attendance[$row['subject']]['present'] += $row['present'];
  } else {
    $attendance[$row['subject']] = [
      'totalClasses' => $row['totalClasses'],
      'present' => $row['present'],
    ];
  }
}

// Society Benefit
$benefit = [];
$sql = "SELECT subject, benefit
        FROM society_benefit
        WHERE rollNo = '$student[rollNo]' AND status = 'Current'";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()){
  $benefit[$row['subject']] = $row['benefit'];
}

// IA Record
$ia = [];
$sql = "SELECT subject, attendance, assignment, test, attendance_max, assignment_max, test_max
        FROM ia
        WHERE rollNo = '$student[rollNo]' AND status = 'Current'";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()){
  $ia[$row['subject']] = [
    'test' => $row['test'],
    'assignment' => $row['assignment'],
    'attendance' => $row['attendance'],
    'test_max' => $row['test_max'],
    'assignment_max' => $row['assignment_max'],
    'attendance_max' => $row['attendance_max'],
    'ia_max' => $row['attendance_max']+$row['assignment_max']+$row['test_max'],
    'ia' => $row['attendance']+$row['assignment']+$row['test'],
  ];
}

// handle password change
if(isset($_POST['changePassword']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $newPassword = $_POST['new_password'];
  $confirmPassword = $_POST['confirm_password'];

  if($newPassword === $confirmPassword){
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $sql = "UPDATE students SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $hashedPassword, $studentId);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = "Password changed successfully.";
    header("Location: dashboard.php");
    exit();
  } else {
    $_SESSION['error'] = "Passwords do not match.";
    header("Location: dashboard.php");
    exit();
  }
}

// handle submit subject selection
if(isset($_POST['subjectSelection']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $subjectsPasses = $_POST['subjects'] ?? [];
  $data = json_encode($subjectsPasses);
  $submissionId = $_POST['submissionId'] ?? '';
  if(!empty($submissionId)){
    if($_POST['partialId'] === $submissionId){
      $sql = "UPDATE submissions SET data = ?, status = 'Partial Submitted' WHERE id = ?";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("si", $data, $submissionId);
      $stmt->execute();
      $stmt->close();
      header("Location: dashboard.php");
      exit();
    }
    $sql = "UPDATE submissions SET data = ?, status = 'Submitted' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $data, $submissionId);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php");
    exit();
  }
  $sql = "INSERT INTO submissions (name, rollNo, universityRoll, semester, course, section, data) VALUES (?, ?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sssisss", $enrollment['name'], $enrollment['rollNo'], $enrollment['universityRoll'], $enrollment['semester'], $enrollment['course'], $enrollment['section'], $data);
  $stmt->execute();
  $stmt->close();
  header("Location: dashboard.php");
  exit();
}

$form = null;
$submission = null;
$canOpenForm = false;
$partialOpen = false;
$message = null;
if (!empty($enrollment)) {
  $semester = $enrollment['semester'];
  $rollNo   = $enrollment['rollNo'];
  $stmt = $conn->prepare("
    SELECT * FROM forms
    WHERE semester = ? AND status = 'Active'
    LIMIT 1
  ");
  $stmt->bind_param("i", $semester);
  $stmt->execute();
  $formRes = $stmt->get_result();
  $form = $formRes->fetch_assoc();
  $stmt->close();
  if (!$form || empty($form) || $form['status'] !== 'Active') {
    return;
  } else {
    $stmt = $conn->prepare("
      SELECT * FROM submissions
      WHERE rollNo = ? AND semester = ?
      LIMIT 1
    ");
    $stmt->bind_param("si", $rollNo, $semester);
    $stmt->execute();
    $subRes = $stmt->get_result();
    if ($subRes->num_rows === 0) {
      $message = [
        'type' => 'success',
        'text' => 'Please fill the subject selection form.'
      ];
      $canOpenForm = true;
    } else {
      $submission = $subRes->fetch_assoc();
      if ($submission['status'] === 'Submitted') {
        $message = [
          'type' => 'warning',
          'text' => 'Form already submitted. Waiting for admin approval. Click to Edit.'
        ];
        $canOpenForm = true;
      } else if ($submission['status'] === 'Partial'){
        $message = [
          'type' => 'warning',
          'text' => 'Form partially Approved. Choose your rejected subjects.'
        ];
        $partialOpen = true;
        $canOpenForm = true;
      } else if ($submission['status'] === 'Rejected') {
        $message = [
          'type' => 'danger',
          'text' => 'Your submission was rejected. Please re-submit the form.'
        ];
        $canOpenForm = true;
      } else if ($submission['status'] === 'Partial Submitted') {
        $message = [
          'type' => 'warning',
          'text' => 'Waiting for admin approval. No editing after partial submission.'
        ];
      }
    }
    $stmt->close();
  }
}
?>