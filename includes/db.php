<?php
$conn = new mysqli("localhost", "root", "admin", database: "erp_new");
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>