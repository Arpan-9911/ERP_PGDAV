<?php
session_start();
if(!isset($_SESSION['staff'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
$teacherId = $_SESSION['staff'];

$sql = "SELECT * FROM faculty WHERE id = $teacherId";
$result = $conn->query($sql);
$teacher = $result->fetch_assoc();

if(isset($_POST['editProfile']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $name = $_POST['name'];
  $email = $_POST['email'];
  $contact = $_POST['contact'];

  $sql = "UPDATE faculty SET name = ?, email = ?, contact = ? WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sssi", $name, $email, $contact, $teacherId);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = "Profile updated successfully.";
  header("Location: profile.php");
  exit();
}

if(isset($_POST['changePassword']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $newPassword = $_POST['new_password'];
  $confirmPassword = $_POST['confirm_password'];

  if($newPassword === $confirmPassword){
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $sql = "UPDATE faculty SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $hashedPassword, $teacherId);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = "Password changed successfully.";
    header("Location: profile.php");
    exit();
  } else {
    $_SESSION['error'] = "Passwords do not match.";
    header("Location: profile.php");
    exit();
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | PROFILE</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    table td{
      padding: 0px !important;
    }
    table td a, table td span {
      font-size: 14px !important;
      font-weight: 500 !important;
    }
    .card-header {
      font-size: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
    }
  </style>
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/facultySidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">PROFILE</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">

            <?php if(isset($_SESSION['success'])){ ?>
              <div class="alert alert-success alert-dismissible fade show col-12 mb-3" role="alert">
                <strong>Success!</strong> <?= $_SESSION['success']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['success']); } else if(isset($_SESSION['error'])){ ?>
              <div class="alert alert-danger alert-dismissible fade show col-12 mb-3" role="alert">
                <strong>Error!</strong> <?= $_SESSION['error']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['error']); } ?>

            <div class="p-2 bg-white shadow-sm text-center">
              <h1 style="font-size: 100px;"><i class="fa-solid fa-user"></i></h1>
              <h2 class="fw-bold mb-4"><?= strtoupper($teacher['name']); ?></h2>
              <h6 class="text-muted mb-2"><?= strtoupper($teacher['department']) . " | " . strtoupper($teacher['designation'] ?? "FACULTY"); ?></h6>
              <h6 class="text-muted mb-2"><?= strtoupper($teacher['email']); ?></h6>
              <div class="d-flex justify-content-center gap-2">
                <button class="btn btn-primary py-0" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profile</button>
                <button class="btn btn-info py-0" data-bs-toggle="modal" data-bs-target="#changePasswordModal">Change Password</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Edit Profile Modal -->
  <div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" id="editProfileForm" method="post">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="fa-solid fa-user-pen me-1"></i> Edit Profile
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label m-0">Name</label>
            <input type="text" name="name" class="form-control" value="<?= $teacher['name'] ?? ''; ?>" required>
          </div>
          <div class="mb-2">
            <label class="form-label m-0">Email</label>
            <input type="email" name="email" class="form-control" value="<?= $teacher['email']; ?>" required>
          </div>
          <div class="">
            <label class="form-label m-0">Contact</label>
            <input type="number" name="contact" class="form-control" value="<?= $teacher['contact']; ?>" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="editProfile" class="btn btn-primary">Save</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Change Password Modal -->
  <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" id="changePasswordForm" method="post">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="fa-solid fa-key me-1"></i> Change Password
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label m-0">New Password</label>
            <div class="input-group d-flex">
              <input type="password" id="new_password" name="new_password" class="form-control" required>
              <span class="input-group-text bg-white">
                <i class="fa fa-eye" id="togglePassword" role="button"></i>
              </span>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label m-0">Confirm Password</label>
            <div class="input-group d-flex">
              <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
              <span class="input-group-text bg-white">
                <i class="fa fa-eye" id="togglePassword2" role="button"></i>
              </span>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="changePassword" class="btn btn-info">Update</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script>
    const editProfileModal = document.getElementById('editProfileModal');
    const changePasswordModal = document.getElementById('changePasswordModal');

    editProfileModal.addEventListener('hide.bs.modal', () => {
      document.activeElement.blur();
    })
    editProfileModal.addEventListener('hidden.bs.modal', () => {
      document.getElementById('editProfileForm').reset();
    });
    changePasswordModal.addEventListener('hide.bs.modal', () => {
      document.activeElement.blur();
    })
    changePasswordModal.addEventListener('hidden.bs.modal', () => {
      document.getElementById('changePasswordForm').reset();
    });

    const newPass = document.getElementById('new_password');
    const confirmPass = document.getElementById('confirm_password');

    if (newPass && confirmPass) {
      confirmPass.addEventListener('input', function () {
        if (this.value !== newPass.value) {
          this.classList.add('is-invalid');
          this.setCustomValidity('Passwords do not match');
        } else {
          this.classList.remove('is-invalid');
          this.setCustomValidity('');
        }
      });
    }

    document.getElementById('togglePassword').addEventListener('click', function (e) {
      const type = newPass.getAttribute('type') === 'password' ? 'text' : 'password';
      newPass.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });
    document.getElementById('togglePassword2').addEventListener('click', function (e) {
      const type = confirmPass.getAttribute('type') === 'password' ? 'text' : 'password';
      confirmPass.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });
  </script>
</body>
</html>