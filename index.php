<?php
include "includes/db.php";

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();

header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if(isset($_SESSION['admin'])){
  header("Location: admin/dashboard.php");
  exit();
} 
if(isset($_SESSION['nodal'])){
  header("Location: nodal/dashboard.php");
  exit();
}
if(isset($_SESSION['staff'])){
  header("Location: faculty/dashboard.php");
  exit();
} 
if(isset($_SESSION['student'])){
  header("Location: student/dashboard.php");
  exit();
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])){
  if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    die("Invalid request");
  }
  if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
  }
  if ($_SESSION['login_attempts'] >= 5 && (time() - $_SESSION['last_attempt_time']) < 300) {
    $error = "Too many login attempts. Try again after 5 minutes.";
  } else {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $error = "Invalid email or password";
    } else {
      $roles = [
        'admin'  => ['table' => 'admin',   'redirect' => 'admin/dashboard.php',   'session' => 'admin'],
        'nodal'  => ['table' => 'nodals',  'redirect' => 'nodal/dashboard.php',   'session' => 'nodal'],
        'staff'  => ['table' => 'faculty', 'redirect' => 'faculty/dashboard.php', 'session' => 'staff'],
        'student'=> ['table' => 'students','redirect' => 'student/dashboard.php', 'session' => 'student'],
      ];
      if(!isset($roles[$role])){
        $error = "Invalid role selected";
      } else {
        $table = $roles[$role]['table'];
        $stmt = $conn->prepare("SELECT * FROM $table WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $hash = $row['password'] ?? password_hash("dummy", PASSWORD_DEFAULT);
        if($row && password_verify($password, $hash)){
          session_regenerate_id(true);
          $_SESSION['login_attempts'] = 0;
          if($role === 'nodal'){
            $_SESSION['nodal'] = $row['year'];
            $_SESSION['nodalId'] = $row['id'];
          } else {
            $_SESSION[$roles[$role]['session']] = $row['id'];
          }
          header("Location: " . $roles[$role]['redirect']);
          exit();
        } else {
          $_SESSION['login_attempts']++;
          $_SESSION['last_attempt_time'] = time();
          $error = "Invalid email or password";
        }
        $stmt->close();
      }
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | LOGIN</title>
  <link rel="shortcut icon" href="assets/logoNew.jpg" type="image/*" />
  <link rel="stylesheet" href="css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
  <section class="bg-light d-lg-flex" style="height: 100dvh; overflow: hidden;">
    <div class="col-12 col-lg-6 p-4 d-flex flex-column justify-content-center align-items-center">
      <div class="d-flex align-items-center justify-content-between col-xl-6 col-md-8 col-12 mb-5">
        <img src="assets/logoNew.jpg" alt="logo" style="height: 80px; width: 80px;">
        <div class="d-flex flex-column align-items-end text-right">
          <h3>PGDAV College</h3>
          <h5>University Of Delhi</h5>
        </div>
      </div>
      <?php if(isset($error)){ ?>
        <div class="alert alert-danger alert-dismissible fade show col-xl-6 col-md-8 col-12 mb-2" role="alert">
          <strong>Error!</strong> <?= htmlspecialchars($error); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php } ?>
      <form class="col-xl-6 col-md-8 col-12" method="post">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
        <div class="form-group mb-3">
          <label for="email" class="form-label">Email</label>
          <div class="input-group d-flex">
            <span class="input-group-text"><i class="fa fa-envelope"></i></span>
            <input type="email" name="email" id="email" class="form-control" placeholder="Email" required autofocus autocomplete="off">
          </div>
        </div>
        <div class="form-group mb-3">
          <label for="role" class="form-label">Role</label>
          <div class="input-group d-flex">
            <span class="input-group-text"><i class="fa fa-user"></i></span>
            <select name="role" id="role" class="form-select" required>
              <option value="">Select Role</option>
              <option value="admin">Super Admin</option>
              <option value="nodal">Dealing Assistant</option>
              <option value="staff">Faculty</option>
              <option value="student">Student</option>
            </select>
          </div>
        </div>
        <div class="form-group mb-3">
          <label for="password" class="form-label">Password</label>
          <div class="input-group d-flex">
            <span class="input-group-text"><i class="fa fa-lock"></i></span>
            <input type="password" name="password" id="password" class="form-control" placeholder="Password" required autocomplete="off">
            <span class="input-group-text bg-white">
              <i class="fa fa-eye" id="togglePassword" role="button"></i>
            </span>
          </div>
        </div>
        <div class="text-end mb-3">
          <a href="#" data-bs-toggle="modal" data-bs-target="#forgotModal" class="text-decoration-none">
            Forgot Password?
          </a>
        </div>
        <div>
          <button type="submit" name="login" class="btn btn-primary px-5 py-2">Login</button>
        </div>
      </form>
    </div>
    <div class="col-12 col-lg-6 position-relative">
      <img src="assets/lockscreen-bg.jpg" alt="Background Image" class="w-100 h-100 object-fit-cover">
      <p class="w-100 position-absolute bottom-0 text-center mb-2 text-white">&copy; <?= date("Y"); ?> PGDAV College</p>
    </div>
  </section>
  
  <!-- Forgot Password Modal -->
  <div class="modal fade" id="forgotModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Forgot Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <!-- STEP 1: EMAIL + ROLE -->
          <div id="stepEmail">
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" id="fp_email" class="form-control" autocomplete="off">
            </div>
            <div class="mb-3">
              <label class="form-label">Role</label>
              <select id="fp_role" class="form-select">
                <option value="">Select Role</option>
                <option value="admin">Super Admin</option>
                <option value="nodal">Dealing Assistant</option>
                <option value="staff">Faculty</option>
                <option value="student">Student</option>
              </select>
            </div>
            <button class="btn btn-primary w-100" id="btnSendOtp">
              Send OTP
            </button>
          </div>
          <!-- STEP 2: OTP -->
          <div id="stepOtp" style="display:none;">
            <p class="text-muted">An OTP has been sent to your email.</p>
            <input type="text" id="fp_otp" class="form-control mb-3" placeholder="Enter OTP">
            <button class="btn btn-primary w-100" id="btnVerifyOtp">
              Verify OTP
            </button>
          </div>
          <!-- STEP 3: RESET PASSWORD -->
          <div id="stepReset" style="display:none;">
            <input type="password" id="fp_newpass" class="form-control mb-3" placeholder="New Password">
            <input type="password" id="fp_confpass" class="form-control mb-3" placeholder="Confirm Password">
            <button class="btn btn-success w-100" id="btnResetPassword">
              Reset Password
            </button>
          </div>
          <div id="fp_msg" class="mt-3 text-danger fw-bold"></div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');
    togglePassword.addEventListener('click', function (e) {
      const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
      password.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });
  </script>
  <script>
    function showMsg(msg, color="red") {
      document.getElementById('fp_msg').style.color = color;
      document.getElementById('fp_msg').innerHTML = msg;
    }
    // STEP 1 → Send OTP
    document.querySelector("#btnSendOtp").onclick = function() {
      let email = document.querySelector("#fp_email").value;
      let role = document.querySelector("#fp_role").value;
    
      if (!email || !role) return showMsg("Please enter email & role");

      fetch("forgot/sendOtp.php", {
        method: "POST",
        body: new URLSearchParams({ email, role })
      })
      .then(res => res.text())
      .then(data => {
        if(data === "OK"){
          showMsg("");
          document.getElementById("stepEmail").style.display = "none";
          document.getElementById("stepOtp").style.display = "block";
        } else {
          showMsg(data);
        }
      });
    };
    // STEP 2 → Verify OTP
    document.querySelector("#btnVerifyOtp").onclick = function() {
      let otp = document.querySelector("#fp_otp").value;
    
      fetch("forgot/verifyOtp.php", {
        method: "POST",
        body: new URLSearchParams({ otp })
      })
      .then(res => res.text())
      .then(data => {
        if(data === "OK"){
          showMsg("");
          document.getElementById("stepOtp").style.display = "none";
          document.getElementById("stepReset").style.display = "block";
        } else {
          showMsg(data);
        }
      });
    };
    // STEP 3 → Reset Password
    document.querySelector("#btnResetPassword").onclick = function() {
      let pass = document.querySelector("#fp_newpass").value;
      let cpass = document.querySelector("#fp_confpass").value;
    
      if(pass !== cpass) return showMsg("Passwords do not match");
    
      fetch("forgot/resetPassword.php", {
        method: "POST",
        body: new URLSearchParams({ pass })
      })
      .then(res => res.text())
      .then(data => {
        if(data === "OK"){
          showMsg("Password changed successfully!", "green");
          setTimeout(() => location.reload(), 1500);
        } else {
          showMsg(data);
        }
      });
    };
  </script>
</body>
</html>