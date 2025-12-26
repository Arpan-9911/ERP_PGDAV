<?php
$sql = "SELECT entries FROM semesters WHERE status = 'Current'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$entries = $row['entries'];
if($entries != 'Active'){
  $_SESSION['error'] = "Semester Closed. Changes are not allowed.";
  header("Location: dashboard.php");
  exit();
}
?>