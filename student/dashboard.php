<?php
session_start();
if(!isset($_SESSION['student'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
$studentId = $_SESSION['student'];

$sql = "SELECT * FROM students WHERE id = '$studentId'";
$result = $conn->query($sql);
$student = $result->fetch_assoc();

include_once 'allRecords.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | DASHBOARD</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/studentSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item active" aria-current="page">DASHBOARD</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div class="p-2 bg-white shadow-sm text-center">
              <h2 class="fw-bold m-0"><?= strtoupper($student['name']); ?></h2>
              <h6 class="m-0 text-muted"><?= strtoupper($student['rollNo']) . " | " . strtoupper($student['course']); ?></h6>
              <h6 class="m-0 text-muted text-break"><?= strtoupper($student['email']); ?></h6>
              <button class="btn btn-info py-0" data-bs-toggle="modal" data-bs-target="#changePasswordModal">Reset Password</button>
            </div>

            <?php if(isset($_SESSION['success'])){ ?>
              <div class="alert alert-success alert-dismissible fade show col-12 mt-2 mb-0" role="alert">
                <strong>Success!</strong> <?= $_SESSION['success']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['success']); } else if(isset($_SESSION['error'])){ ?>
              <div class="alert alert-danger alert-dismissible fade show col-12 mt-2 mb-0" role="alert">
                <strong>Error!</strong> <?= $_SESSION['error']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php unset($_SESSION['error']); } ?>
            
          </div>

          <!-- Filling of subject forms -->
          <?php
          if($message){
          ?>
            <div class="col-12 p-2">
              <button
                class="col-12 btn <?= $message['type'] == 'success' ? 'btn-success' : ($message['type'] == 'danger' ? 'btn-danger' : 'btn-warning') ?>"
                <?= $canOpenForm ? 'data-bs-toggle="modal" data-bs-target="#subjectSelectionModal"' : '' ?>
              >
                <i class="fa fa-<?= $message['type'] == 'success' ? 'check' : ($message['type'] == 'danger' ? 'times' : 'exclamation') ?>"></i> <?= $message['text'] ?>
              </button>
            </div>
          <?php
          }
          ?>


          <?php
            foreach($subjects as $subject){ 
              $totalClasses = isset($attendance[$subject]) ? $attendance[$subject]['totalClasses'] : 0;
              $present = isset($attendance[$subject]) ? $attendance[$subject]['present'] : 0;
              $showClasses = $totalClasses > 0 
                ? "$present/$totalClasses (" . number_format(($present / $totalClasses) * 100, 2) . "%)" 
                : 'N/A';
              $ben = isset($benefit[$subject]) ? ($benefit[$subject].'%') : 'N/A';
              $test = isset($ia[$subject]) ? ($ia[$subject]['test'].'/'.$ia[$subject]['test_max']) : 'N/A';
              $assignment = isset($ia[$subject]) ? ($ia[$subject]['assignment'].'/'.$ia[$subject]['assignment_max']) : 'N/A';
              $attend = isset($ia[$subject]) ? ($ia[$subject]['attendance'].'/'.$ia[$subject]['attendance_max']) : 'N/A';
              $iaMarks = isset($ia[$subject]) ? ($ia[$subject]['ia'].'/'.$ia[$subject]['ia_max']) : 'N/A';
              $caMarks = isset($ca[$subject]) ? ($ca[$subject]['ca'].'/'.$ca[$subject]['ca_max']) : 'N/A';
          ?>
            <div class="col-md-6 d-flex p-2">
              <div class="p-2 bg-white flex-fill shadow-sm d-flex flex-column">
                <h6 class="fw-bold flex-grow-1"><?= strtoupper($subject); ?></h6>
                <div class="d-flex flex-wrap">
                  <div class="d-flex gap-1">
                    <p class="m-0 text-muted">Attendance(%):</p>
                    <p class="m-0 text-muted"><?= $showClasses; ?></p>
                  </div>
                  <div class="border border-dark mx-1"></div>
                  <div class="d-flex gap-1">
                    <p class="m-0 text-muted">Benefit(%):</p>
                    <p class="m-0 text-muted"><?= $ben; ?></p>
                  </div>
                </div>
                <div class="col-12 mt-1">IA Components:</div>
                <div class="d-flex flex-wrap">
                  <div class="d-flex gap-1">
                    <p class="m-0 text-muted">Attendance:</p>
                    <p class="m-0 text-muted"><?= $attend; ?></p>
                  </div>
                  <div class="border border-dark mx-1"></div>
                  <div class="d-flex gap-1">
                    <p class="m-0 text-muted">Assignment:</h6>
                    <p class="m-0 text-muted"><?= $assignment; ?></p>
                  </div>
                  <div class="border border-dark mx-1"></div>
                  <div class="d-flex gap-1">
                    <p class="m-0 text-muted">Test:</h6>
                    <p class="m-0 text-muted"><?= $test; ?></p>
                  </div>
                </div>
              </div>
            </div>
          <?php } ?>
        </div>
      </div>
    </div>
  </section>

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

  <!-- Subject Selection Modal -->
  <?php if($canOpenForm && !empty($form['data'])){ 
    $formData = json_decode($form['data'], true);
    $selectedSubjects = [];
    if (!empty($submission['data'])) {
      $selectedSubjects = json_decode($submission['data'], true);
    }
  ?>
    <div class="modal fade" id="subjectSelectionModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="post" id="subjectSelectionForm">
          <input type="hidden" name="submissionId" value="<?= $submission['id'] ?? '' ?>">
          <input type="hidden" name="partialId" value="<?= $partialOpen ? $submission['id'] : '' ?>">
          <div class="modal-header">
            <h5 class="modal-title">
              <i class="fa-solid fa-key me-1"></i> Subject Selection<br>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            
            <p class="text-danger">* <?= nl2br($form['remark']) ?></p>
            <?php foreach ($formData as $group => $subs): ?>
              <div class="mb-3">
                <label class="form-label fw-semibold">
                  <?= htmlspecialchars($group) ?>
                </label>

                <?php
                  $hasValue = isset($selectedSubjects[$group]) && $selectedSubjects[$group] !== '';
                  $locked   = $partialOpen && $hasValue;
                ?>

                <select
                  name="subjects[<?= $group ?>]"
                  class="form-select"
                  <?= $locked ? 'disabled' : '' ?>
                >
                  <option value="">-- Select Subject --</option>
                  <?php foreach ($subs as $sub): ?>
                    <option 
                      value="<?= $sub ?>"
                      <?= ($hasValue && $selectedSubjects[$group] == $sub) ? 'selected' : '' ?>
                    >
                      <?= $sub ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <?php if ($locked): ?>
                  <!-- keep value submitted even if disabled -->
                  <input
                    type="hidden"
                    name="subjects[<?= $group ?>]"
                    value="<?= htmlspecialchars($selectedSubjects[$group]) ?>"
                  >
                  <small class="text-success fst-italic">
                    Approved — cannot be changed
                  </small>
                <?php endif; ?>

              </div>
            <?php endforeach; ?>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
              Cancel
            </button>
            <button type="submit" name="subjectSelection" class="btn btn-info">
              Submit
            </button>
          </div>

        </form>
      </div>
    </div>
  <?php } ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script>
    const changePasswordModal = document.getElementById('changePasswordModal');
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