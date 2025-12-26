<?php
session_start();
if(!isset($_SESSION['admin'])){
  header("Location: ../index.php");
  exit();
}
include_once '../includes/db.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// Handle file upload
if(isset($_POST['uploadStudents']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  if(isset($_FILES['excelFile']) && $_FILES['excelFile']['error'] == 0){
    $fileTmpPath = $_FILES['excelFile']['tmp_name'];
    $fileName = $_FILES['excelFile']['name'];
    $fileSize = $_FILES['excelFile']['size'];
    $fileType = $_FILES['excelFile']['type'];
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    $allowedExtensions = array('xls', 'xlsx');
    if(in_array($fileExtension, $allowedExtensions)){
      $spreadsheet = IOFactory::load($fileTmpPath);
      $worksheet = $spreadsheet->getActiveSheet();
      $rows = $worksheet->toArray();
      $conn->begin_transaction();
      try{
        foreach($rows as $index => $row){
          if($index == 0) continue;
          $name = $row[1];
          $rollNo = $row[2];
          $email = $row[3];
          $course = $row[4];
          $section = $row[5];
          $password = password_hash($rollNo, PASSWORD_DEFAULT);

          $checkStmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
          $checkStmt->bind_param("s", $email);
          $checkStmt->execute();
          $res = $checkStmt->get_result();
          $checkStmt->close();
          if($res && $res->num_rows > 0){
            continue;
          }

          $stmt = $conn->prepare("INSERT INTO students (name, email, password, rollNo, course, section) VALUES (?, ?, ?, ?, ?, ?)");
          $stmt->bind_param("ssssss", $name, $email, $password, $rollNo, $course, $section);
          $stmt->execute();
        }
        $_SESSION['success'] = "Students uploaded successfully.";
      } catch (Exception $e){
        $conn->rollback();
        $_SESSION['error'] = "Error uploading students: " . $e->getMessage();
      }
      $conn->commit();
    } else {
      $_SESSION['error'] = "Invalid file type. Please upload an Excel file.";
    }
  } else {
    $_SESSION['error'] = "Error uploading file.";
  }
  header("Location: students.php");
  exit();
}

// Handle search
$filteredStudents = [];
if(isset($_POST['search']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $inputSearch = trim($_POST['inputSearch']);
  if(empty($inputSearch)){
    $filteredStudents = [];
  } else {
    $stmt = $conn->prepare("SELECT * FROM students WHERE name LIKE ? OR email LIKE ? OR rollNo LIKE ? OR course LIKE ? OR section LIKE ?");
    $likeSearch = "%" . $inputSearch . "%";
    $stmt->bind_param("sssss", $likeSearch, $likeSearch, $likeSearch, $likeSearch, $likeSearch);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()){
      $filteredStudents[] = $row;
    }
    $stmt->close();
  }
}

// Handle delete
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])){
  $studentId = intval($_GET['id']);
  $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
  $stmt->bind_param("i", $studentId);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = "Student deleted successfully.";
  header("Location: students.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | STUDENTS</title>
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
        <li class="breadcrumb-item active" aria-current="page">STUDENTS</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            
            <?php
            if(isset($_SESSION['error'])){
              echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> ' . $_SESSION['error'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
              unset($_SESSION['error']);
            }
            if(isset($_SESSION['success'])){
              echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> ' . $_SESSION['success'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
              unset($_SESSION['success']);
            }
            ?>

            <?php
            if(isset($studentToEdit)){
            ?>

            <div>
              <h5>EDIT STUDENTS</h5>
              <form method="post">
                <input type="hidden" name="id" value="<?= $studentToEdit['id'] ?>">
                <div class="row gx-3 gy-2 align-items-center mb-3">
                  <div class="form-group col-md-4 col-sm-6">
                    <label for="name" class="form-label mb-0">Name</label>
                    <div class="input-group d-flex">
                      <span class="input-group-text"><i class="fa fa-user"></i></span>
                      <input type="text" class="form-control" id="name" name="name" required autocomplete="off" value="<?= $studentToEdit['name'] ?>">
                    </div>
                  </div>
                  <div class="form-group col-md-4 col-sm-6">
                    <label for="email" class="form-label mb-0">Email</label>
                    <div class="input-group d-flex">
                      <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                      <input type="email" class="form-control" id="email" name="email" required autocomplete="off" value="<?= $studentToEdit['email'] ?>">
                    </div>
                  </div>
                  <div class="form-group col-md-4 col-sm-6">
                    <label for="rollNo" class="form-label mb-0">Roll No.</label>
                    <div class="input-group d-flex">
                      <span class="input-group-text"><i class="fa fa-book"></i></span>
                      <input type="text" class="form-control" id="rollNo" name="rollNo" required autocomplete="off" value="<?= $studentToEdit['rollNo'] ?>">
                    </div>
                  </div>
                  <div class="form-group col-md-4 col-sm-6">
                    <label for="course" class="form-label mb-0">Course</label>
                    <div class="input-group d-flex">
                      <span class="input-group-text"><i class="fa fa-graduation-cap"></i></span>
                      <input type="text" class="form-control" id="course" name="course" required autocomplete="off" value="<?= $studentToEdit['course'] ?>">
                    </div>
                  </div>
                  <div class="form-group col-md-4 col-sm-6">
                    <label for="section" class="form-label mb-0">Section</label>
                    <div class="input-group d-flex">
                      <span class="input-group-text"><i class="fa fa-building"></i></span>
                      <input type="text" class="form-control" id="section" name="section" required autocomplete="off" value="<?= $studentToEdit['section'] ?>">
                    </div>
                  </div>
                </div>
                <div>
                  <button type="submit" name="updateStudent" class="btn btn-primary">Update Student</button>
                  <a href="students.php" class="btn btn-secondary">Cancel</a>
                </div>
              </form>
            </div>

            <?php
            } else {
            ?>

            <div>
              <h5>UPLOAD STUDENTS</h5>
              <form method="post" enctype="multipart/form-data">
                <div class="mb-3">
                  <label for="excelFile" class="form-label">Select Excel File</label>
                  <input class="form-control" type="file" id="excelFile" name="excelFile" accept=".xls,.xlsx" required>
                </div>
                <div class="d-flex gap-2">
                  <button type="submit" name="uploadStudents" class="btn btn-primary">Upload Students</button>
                  <a href="studentsFormat.php" class="btn btn-dark">Download Format</a>
                </div>
              </form>
            </div>

            <?php
            }
            ?>

          </div>
          <div class="col-12 p-2 border-top">
            <form method="post" class="input-group d-flex">
              <input type="text" name="inputSearch"class="form-control" id="inputSearch" placeholder="Search Students...">
              <button class="btn btn-outline-primary" name="search">Search</button>
            </form>
            <div class="mt-3">
              <div class="table-responsive">
                <table class="table table-striped table-hover m-0 border">
                  <thead class="table-primary">
                    <tr>
                      <th scope="col">#</th>
                      <th scope="col">Name</th>
                      <th scope="col">Email</th>
                      <th scope="col">Roll No.</th>
                      <th scope="col">Course</th>
                      <th scope="col">Section</th>
                      <th scope="col">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if(isset($filteredStudents) && !empty($filteredStudents)){
                      $counter = 1;
                      foreach($filteredStudents as $student){
                        echo '<tr>
                          <td>' . $counter . '</td>
                          <td>' . $student['name'] . '</td>
                          <td>' . $student['email'] . '</td>
                          <td>' . $student['rollNo'] . '</td>
                          <td>' . $student['course'] . '</td>
                          <td>' . $student['section'] . '</td>
                          <td>
                            <a href="?action=delete&id=' . $student['id'] . '" class="btn btn-sm btn-danger">Delete</a>
                          </td>
                        </tr>';
                        $counter++;
                      }
                    }
                    ?>
                  </tbody>
                </table>
              </div>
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