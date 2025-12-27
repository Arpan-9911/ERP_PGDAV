<?php
session_start();
if(!isset($_SESSION['admin'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';

// Handle Add Semester
if(isset($_POST['addSemester']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $academicYear = $_POST['academicYear'];
  $semesterType = $_POST['semesterType'];
  
  $check = "SELECT * FROM semesters WHERE academicYear = '$academicYear' AND semesterType = '$semesterType'";
  $result = $conn->query($check);
  if($result->num_rows > 0){
    $_SESSION['error'] = 'Semester Already Exists';
    header("Location: semesters.php");
    exit();
  }
  
  $update = "UPDATE semesters SET status = 'Past' WHERE status = 'Current'";
  $conn->query($update);

  $updateEnrollment = "UPDATE enrollment SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updateEnrollment);

  $updateTeacherSubjects = "UPDATE teacher_subjects SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updateTeacherSubjects);

  $updateAttendance = "UPDATE attendance SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updateAttendance);

  $updateMonthlyAttendance = "UPDATE monthly_attendance SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updateMonthlyAttendance);
  
  $updateIA = "UPDATE ia SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updateIA);
  
  $updateCA = "UPDATE ca SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updateCA);
  
  $updatePratical = "UPDATE practical SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updatePratical);
  
  $updateBenefit = "UPDATE society_benefit SET status = 'Past' WHERE status = 'Current'";
  $conn->query($updateBenefit);

  $truncateSubmissions = "TRUNCATE TABLE submissions";
  $conn->query($truncateSubmissions);

  $sql = "INSERT INTO semesters (academicYear, semesterType) VALUES (?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('ss', $academicYear, $semesterType);
  $res = $stmt->execute();
  $stmt->close();
  if($res){
    $_SESSION['success'] = 'Semester Added Successfully';
    header("Location: semesters.php");
    exit();
  } else {
    $_SESSION['error'] = 'Semester Not Added. Please Try Again';
    header("Location: semesters.php");
    exit();
  }
}

// Handle Delete Semester
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] == 'GET'){
  $id = $_GET['id'];
  $sql = "DELETE FROM semesters WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $res = $stmt->execute();
  if($res){
    $_SESSION['success'] = 'Semester Deleted Successfully';
    header("Location: semesters.php");
    exit();
  } else {
    $_SESSION['error'] = 'Semester Not Deleted. Please Try Again';
    header("Location: semesters.php");
    exit();
  }
}

// Handle Close Entries
if(isset($_GET['action']) && $_GET['action'] == 'closed' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] == 'GET'){
  $id = $_GET['id'];
  $sql = "UPDATE semesters SET entries = 'Closed' WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $res = $stmt->execute();
  if($res){
    $_SESSION['success'] = 'Entries Closed Successfully';
    header("Location: semesters.php");
    exit();
  } else {
    $_SESSION['error'] = 'Entries Not Closed. Please Try Again';
    header("Location: semesters.php");
    exit();
  }
}

// Handle Activate Entries
if(isset($_GET['action']) && $_GET['action'] == 'activate' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] == 'GET'){
  $id = $_GET['id'];
  $sql = "UPDATE semesters SET entries = 'Active' WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $res = $stmt->execute();
  if($res){
    $_SESSION['success'] = 'Entries Activated Successfully';
    header("Location: semesters.php");
    exit();
  } else {
    $_SESSION['error'] = 'Entries Not Activated. Please Try Again';
    header("Location: semesters.php");
    exit();
  }
}

// Handle Close Editing
if(isset($_GET['action']) && $_GET['action'] == 'closedEditing' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] == 'GET'){
  $id = $_GET['id'];
  $sql = "UPDATE semesters SET editing = 'Closed' WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $res = $stmt->execute();
  if($res){
    $_SESSION['success'] = 'Editing Closed Successfully';
    header("Location: semesters.php");
    exit();
  } else {
    $_SESSION['error'] = 'Editing Not Closed. Please Try Again';
    header("Location: semesters.php");
    exit();
  }
}

// Handle Activate Editing
if(isset($_GET['action']) && $_GET['action'] == 'activateEditing' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] == 'GET'){
  $id = $_GET['id'];
  $sql = "UPDATE semesters SET editing = 'Active' WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $res = $stmt->execute();
  if($res){
    $_SESSION['success'] = 'Editing Activated Successfully';
    header("Location: semesters.php");
    exit();
  } else {
    $_SESSION['error'] = 'Editing Not Activated. Please Try Again';
    header("Location: semesters.php");
    exit();
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | CURRENT SEMESTER</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/adminSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">SEMESTER</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-md-6 p-2">
            <h5>Add New Semester</h5>

            <?php if(isset($_SESSION['success'])){ ?>
              <div class="alert alert-success alert-dismissible fade show col-12 mb-2" role="alert">
                <strong>Success!</strong> <?= $_SESSION['success']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['success']); } else if(isset($_SESSION['error'])){ ?>
              <div class="alert alert-danger alert-dismissible fade show col-12 mb-2" role="alert">
                <strong>Error!</strong> <?= $_SESSION['error']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['error']); } ?>

            <form method="post">
              <div class="form-group mb-2">
                <label for="academicYear" class="form-label m-0">Academic Year</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                  <input type="text" class="form-control" id="academicYear" name="academicYear" placeholder="20XX-XX" required autocomplete="off">
                </div>
              </div>
              <div class="form-group mb-3">
                <label for="semesterType" class="form-label m-0">Semester Type</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                  <select name="semesterType" class="form-select" id="semesterType" required>
                    <option value="" disabled selected>SELECT</option>
                    <option value="Odd Semesters">Odd Semesters</option>
                    <option value="Even Semesters">Even Semesters</option>
                  </select>
                </div>
              </div>
              <button name="addSemester" type="submit" class="btn btn-primary">Add Semester</button>
            </form>
          </div>
          <div class="col-md-6 p-2">
            <h5>Manage Semesters</h5>
            <div class="table-responsive border overflow-y-auto" style="max-height: 400px;">
              <table class="table table-striped table-hover m-0">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Academic Year</th>
                    <th>Semester Type</th>
                    <th>Entries</th>
                    <th>Editing</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>

                  <?php
                  $sql = "SELECT * FROM semesters ORDER BY id DESC";
                  $result = $conn->query($sql);
                  $i = 0;
                  while($row = $result->fetch_assoc()) {
                    $i++;
                  ?>
                    <tr>
                      <td><?= $i; ?></td>
                      <td><?= $row['academicYear']; ?></td>
                      <td><?= $row['semesterType']; ?></td>
                      <td><?= $row['entries']; ?></td>
                      <td><?= $row['editing']; ?></td>
                      <td><?= $row['status']; ?></td>
                      <td>
                        <div>
                          <?= $row['entries'] == 'Active' ?
                            '<a href="?action=closed&id=' . $row['id'] . '" class="btn btn-sm py-0 btn-warning">Close Entries</a>' :
                            '<a href="?action=activate&id=' . $row['id'] . '" class="btn btn-sm py-0 btn-success">Activate Entries</a>'
                          ?>
                          <?= $row['editing'] == 'Active' ?
                            '<a href="?action=closedEditing&id=' . $row['id'] . '" class="btn btn-sm py-0 btn-warning">Close Editing</a>' :
                            '<a href="?action=activateEditing&id=' . $row['id'] . '" class="btn btn-sm py-0 btn-success">Activate Editing</a>'
                          ?>
                          <a href="?action=delete&id=<?= $row['id']; ?>" class="btn btn-sm py-0 btn-danger">Delete</a>
                        </div>
                      </td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
</body>
</html>