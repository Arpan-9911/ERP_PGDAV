<?php
session_start();
include "../includes/db.php";

if(!isset($_SESSION['fp_email'])) {
  echo "Session expired";
  exit;
}

$email = $_SESSION['fp_email'];
$role = $_SESSION['fp_role'];
$pass = $_POST['pass'];
$hashed = password_hash($pass, PASSWORD_DEFAULT);

$tables = [
  "admin" => "admin",
  "nodal" => "nodals",
  "staff" => "faculty",
  "student" => "students"
];

$table = $tables[$role];

$sql = "UPDATE $table SET password='$hashed' WHERE email='$email'";

if($conn->query($sql)){
  unset($_SESSION['fp_email'], $_SESSION['fp_role'], $_SESSION['fp_otp']);
  echo "OK";
} else {
  echo "Something went wrong";
}
