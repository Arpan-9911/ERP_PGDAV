<?php
session_start();

if($_POST['otp'] == $_SESSION['fp_otp']){
  echo "OK";
} else {
  echo "Invalid OTP";
}