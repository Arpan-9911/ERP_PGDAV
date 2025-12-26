<?php
session_start();
include "../includes/db.php";
require "../vendor/autoload.php";

$email = $_POST['email'] ?? '';
$role = $_POST['role'] ?? '';

if($email == '' || $role == ''){
  echo "Email and Role is required.";
  exit;
}

$tables = [
  "admin" => "admin",
  "nodal" => "nodals",
  "staff" => "faculty",
  "student" => "students"
];

$table = $tables[$role];

$sql = "SELECT * FROM $table WHERE email='$email'";
$res = $conn->query($sql);

if(!$res || $res->num_rows == 0){
  echo "Email not found";
  exit;
}

$otp = str_pad(rand(0, 999999), 6, "0", STR_PAD_LEFT);
$_SESSION['fp_email'] = $email;
$_SESSION['fp_role'] = $role;
$_SESSION['fp_otp'] = $otp;

$mail = new PHPMailer\PHPMailer\PHPMailer(true);

try {
  $mail->isSMTP();
  $mail->Host = 'smtp.gmail.com';
  $mail->SMTPAuth = true;
  $mail->Username = 'portal@pgdav.du.ac.in';
  $mail->Password = 'pyhnhtrqojtlpvqc';
  $mail->SMTPSecure = 'tls';
  $mail->Port = 587;

  $mail->setFrom('pgdavattendance@gmail.com', 'PGDAV ERP');
  $mail->addAddress($email);

  $mail->isHTML(true);
  $mail->Subject = "Password Reset OTP";
  $mail->Body = "<p>Your OTP is: <strong>$otp</strong></p>";

  $mail->send();

  echo "OK";
} catch (Exception $e) {
  echo "Error sending OTP";
}