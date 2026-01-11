<?php
if (php_sapi_name() !== 'cli') {
  exit("Access denied");
}
include "../includes/db.php";
$delete = $conn->query("DELETE FROM `draft` WHERE updatedAt < NOW() - INTERVAL 7 DAY");
?>