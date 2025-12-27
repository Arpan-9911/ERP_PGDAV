<?php
$sql = "SELECT editing FROM semesters WHERE status = 'Current'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$editing = $row['editing'];
if($editing != 'Active'){
  $_SESSION['error'] = "Semester Closed. Changes are not allowed.";
  header("Location: dashboard.php");
  exit();
}
?>