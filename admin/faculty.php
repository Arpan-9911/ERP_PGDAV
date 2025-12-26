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

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../vendor/autoload.php';

// Add Faculty
if(isset($_POST['addFaculty']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $name = $_POST['name'];
  $email = $_POST['email'];
  $contact = $_POST['contact'];
  $department = $_POST['department'];
  $designation = $_POST['designation'];

  $check = "SELECT * FROM faculty WHERE email = ?";
  $stmt = $conn->prepare($check);
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    $_SESSION['error'] = "Faculty with this email already exists.";
    header("Location: faculty.php");
    exit();
  }

  $plainPassword = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
  $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

  $sql = "INSERT INTO faculty (name, email, contact, department, designation, password) VALUES (?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('ssssss', $name, $email, $contact, $department, $designation, $hashedPassword);
  $res = $stmt->execute();
  $stmt->close();
  if($res){
    $mail = new PHPMailer(true);
    try {
      //Server settings
      $mail->isSMTP();
      $mail->Host       = 'smtp.gmail.com';
      $mail->SMTPAuth   = true;
      $mail->Username = 'portal@pgdav.du.ac.in';
      $mail->Password = 'pyhnhtrqojtlpvqc';
      $mail->SMTPSecure = 'tls';
      $mail->Port = 587;

      //Recipients
      $mail->setFrom('portal@pgdav.du.ac.in', 'PGDAV ERP');
      $mail->addAddress($email, $name);

      // Content
      $mail->isHTML(true);
      $mail->Subject = 'PGDAV ERP - Faculty Login Credentials';
      $mail->Body    = "
        <p>Dear <strong>$name</strong>,</p>
        <p>Your account has been created. Please use the following credentials to log in:</p>
        <ul>
          <li><strong>Email:</strong> $email</li>
          <li><strong>Password:</strong> $plainPassword</li>
        </ul>
        <p><em>Note: Please change your password after login.Login at https://pgdav.du.ac.in/erp/index.php </em></p>
        <p>Regards,<br>PGDAV ERP Admin</p>
      ";

      $mail->send();
      $_SESSION['success'] = "Faculty added successfully and email sent.";
      header("Location: faculty.php");
      exit();
    } catch (Exception $e) {
      $_SESSION['error'] = "Faculty added but email could not be sent. Mailer Error: {$mail->ErrorInfo}";
      header("Location: faculty.php");
      exit();
    }
  }
}

// Delete Faculty
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "DELETE FROM faculty WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $id);
  $res = $stmt->execute();
  $stmt->close();
  if($res){
    $_SESSION['success'] = "Faculty deleted successfully.";
  } else {
    $_SESSION['error'] = "Error deleting faculty.";
  }
  header("Location: faculty.php");
  exit();
}

// Edit Faculty - Fetch Data
if(isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "SELECT * FROM faculty WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows == 1){
    $facultyToEdit = $result->fetch_assoc();
  } else {
    $_SESSION['error'] = 'Faculty Not Found';
    header("Location: faculty.php");
    exit();
  }
}

// Update Faculty
if(isset($_POST['updateFaculty']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $id = $_POST['id'];
  $name = $_POST['name'];
  $email = $_POST['email'];
  $contact = $_POST['contact'];
  $department = $_POST['department'];
  $designation = $_POST['designation'];

  $sql = "UPDATE faculty SET name = ?, email = ?, contact = ?, department = ?, designation = ?, updatedAt = CURRENT_TIMESTAMP WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('sssssi', $name, $email, $contact, $department, $designation, $id);
  $res = $stmt->execute();
  $stmt->close();
  if($res){
    $_SESSION['success'] = "Faculty updated successfully.";
  } else {
    $_SESSION['error'] = "Error updating faculty.";
  }
  header("Location: faculty.php");
  exit();
}

// Fetch all departments for display
$departments = [];
$sql = "SELECT * FROM departments";
$result = $conn->query($sql);
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $departments[] = $row;
  }
}

// Fetch All faculty
$faculty = [];
$sql = "SELECT * FROM faculty";
$result = $conn->query($sql);
if($result && $result->num_rows > 0){
  while($row = $result->fetch_assoc()){
    $faculty[] = $row;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | MANAGE FACULTY</title>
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
        <li class="breadcrumb-item active" aria-current="page">MANAGE FACULTY</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-md-6 p-2">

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

            <h5><?= isset($nodalToEdit) ? 'EDIT' : 'ADD' ?> FACULTY</h5>
            <form method="post">
              <div class="form-group mb-2">
                <label for="name" class="form-label mb-0">Name</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-user"></i></span>
                  <input type="text" class="form-control" id="name" name="name" placeholder="Name of the Faculty" required autocomplete="off" value="<?= isset($facultyToEdit) ? $facultyToEdit['name'] : '' ?>">
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="email" class="form-label mb-0">Email</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                  <input type="email" class="form-control" id="email" name="email" placeholder="Email of the Faculty" required autocomplete="off" value="<?= isset($facultyToEdit) ? $facultyToEdit['email'] : '' ?>">
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="department" class="form-label mb-0">Department</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-building"></i></span>
                  <select class="form-select" id="department" name="department" required>
                    <option value="">Select Department</option>

                    <?php
                    foreach($departments as $dept){
                      $selected = (isset($facultyToEdit) && strtoupper($facultyToEdit['department']) == $dept['name']) ? 'selected' : '';
                      echo '<option value="' . $dept['name'] . '" ' . $selected . '>' . $dept['name'] . '</option>';
                    }
                    ?>

                  </select>
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="designation" class="form-label mb-0">Designation</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-briefcase"></i></span>
                  <input type="text" class="form-control" id="designation" name="designation" placeholder="Designation of the Faculty" required autocomplete="off" value="<?= isset($facultyToEdit) ? $facultyToEdit['designation'] : '' ?>">
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="contact" class="form-label mb-0">Contact</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-phone"></i></span>
                  <input type="text" class="form-control" id="contact" name="contact" placeholder="Contact of the Faculty" required autocomplete="off" value="<?= isset($facultyToEdit) ? $facultyToEdit['contact'] : '' ?>">
                </div>
              </div>

              <?php if(isset($facultyToEdit)) { ?>
                <input type="hidden" name="id" value="<?= $facultyToEdit['id'] ?>">
                <button type="submit" name="updateFaculty" class="btn btn-primary mt-2">UPDATE FACULTY</button>
              <?php } else { ?>
                <button type="submit" name="addFaculty" class="btn btn-primary mt-2">ADD FACULTY</button>
              <?php } ?>

            </form>
          </div>
          <div class="col-md-6 p-2">
            <h5>MANAGE FACULTY</h5>
            <input type="text" id="filterInput" class="form-control py-1" placeholder="Search faculty...">
            <div class="table-responsive mt-3" style="max-height: 400px;">
              <table class="table table-striped table-hover m-0 border">
                <thead>
                  <tr class="table-primary">
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Contact</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $counter = 1;
                  foreach($faculty as $row){ {
                      echo '<tr>
                        <td>' . $counter . '</td>
                        <td>' . $row['name'] . '</td>
                        <td>' . $row['email'] . '</td>
                        <td>' . $row['department'] . '</td>
                        <td>' . $row['designation'] . '</td>
                        <td>' . $row['contact'] . '</td>
                        <td>
                          <div class="d-flex gap-1">
                            <a href="?action=edit&id=' . $row['id'] . '" class="btn btn-sm btn-warning">Edit</a>
                            <a href="?action=delete&id=' . $row['id'] . '" class="btn btn-sm btn-danger">Delete</a>
                          </div>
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
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script>
    const filterInput = document.getElementById('filterInput');
    const tbody = document.querySelector('tbody');

    filterInput.addEventListener('input', function() {
      const filterValue = this.value.toLowerCase();
      const rows = tbody.querySelectorAll('tr');
      rows.forEach(row => {
        const name = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
        if (name.includes(filterValue)) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
      let counter = 1;
      rows.forEach(row => {
        if(row.style.display !== 'none'){
          row.querySelector('td:nth-child(1)').textContent = counter;
          counter++;
        }
      });
    });
  </script>
</body>
</html>