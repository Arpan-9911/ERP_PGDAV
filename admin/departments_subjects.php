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

// Add Department
if (isset($_POST['addDepartment']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
  $departmentName = strtoupper($_POST['departmentName']);
  $sql = "INSERT INTO departments (name) VALUES (?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('s', $departmentName);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Department Added Successfully';
  header("Location: departments_subjects.php");
  exit();
}

// Delete department
if (isset($_GET['action']) && $_GET['action'] == 'deleteDepartment' && isset($_GET['id'])) {
  $id = $_GET['id'];
  $sql = "DELETE FROM departments WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Department Deleted Successfully';
  header("Location: departments_subjects.php");
  exit();
}

// Add Subject
if (isset($_POST['addSubject']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
  $department = $_POST['department'];
  $name = strtoupper($_POST['name']);
  $subjectCode = $_POST['subjectCode'];
  $type = $_POST['type'];

  $checkSql = "SELECT * FROM subjects WHERE subjectCode = ? AND name = ?";
  $checkStmt = $conn->prepare($checkSql);
  $checkStmt->bind_param('ss', $subjectCode, $name);
  $checkStmt->execute();
  $checkResult = $checkStmt->get_result();
  $checkStmt->close();
  if ($checkResult && $checkResult->num_rows > 0) {
    $_SESSION['error'] = 'Subject with this code and name already exists.';
    header("Location: departments_subjects.php");
    exit();
  }

  $sql = "INSERT INTO subjects (department, name, subjectCode, type) VALUES (?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('ssss', $department, $name, $subjectCode, $type);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Subject Added Successfully';
  header("Location: departments_subjects.php");
  exit();
}

// Edit Subject - Fetch Data
if (isset($_GET['action']) && $_GET['action'] == 'editSubject' && isset($_GET['id'])) {
  $id = $_GET['id'];
  $sql = "SELECT * FROM subjects WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $result = $stmt->get_result();
  $subjectToEdit = $result->fetch_assoc();
  $stmt->close();
}

// Update Subject
if (isset($_POST['updateSubject']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
  $id = $_POST['id'];
  $department = $_POST['department'];
  $name = strtoupper($_POST['name']);
  $subjectCode = $_POST['subjectCode'];
  $type = $_POST['type'];

  $oldSql = "SELECT subjectCode, name FROM subjects WHERE id = ?";
  $oldStmt = $conn->prepare($oldSql);
  $oldStmt->bind_param('i', $id);
  $oldStmt->execute();
  $oldResult = $oldStmt->get_result();
  $oldData = $oldResult->fetch_assoc();
  $oldStmt->close();

  $oldSubject = '(' . $oldData['subjectCode'] . ') ' . $oldData['name'];
  $newSubject = '(' . $subjectCode . ') ' . $name;

  $sql = "UPDATE subjects SET department = ?, name = ?, subjectCode = ?, type = ?, updatedAt = CURRENT_TIMESTAMP WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('ssssi', $department, $name, $subjectCode, $type, $id);
  $stmt->execute();
  $stmt->close();

  $updateEnrollSql = "
    UPDATE enrollment SET
    subject1 = IF(subject1 = ?, ?, subject1),
    subject2 = IF(subject2 = ?, ?, subject2),
    subject3 = IF(subject3 = ?, ?, subject3),
    subject4 = IF(subject4 = ?, ?, subject4),
    subject5 = IF(subject5 = ?, ?, subject5),
    subject6 = IF(subject6 = ?, ?, subject6),
    subject7 = IF(subject7 = ?, ?, subject7),
    subject8 = IF(subject8 = ?, ?, subject8),
    subject9 = IF(subject9 = ?, ?, subject9),
    subject10 = IF(subject10 = ?, ?, subject10)
    WHERE status = 'Current'
  ";

  $updateStmt = $conn->prepare($updateEnrollSql);
  $updateStmt->bind_param(
    str_repeat('ss', 10),
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject,
    $oldSubject, $newSubject
  );
  $updateStmt->execute();
  $updateStmt->close();

  $tables = [
    'teacher_subjects',
    'attendance',
    'ca',
    'ia',
    'monthly_attendance',
    'practical',
    'society_benefit'
  ];

  foreach ($tables as $table) {
    $sql = "UPDATE $table SET subject = ? WHERE subject = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $newSubject, $oldSubject);
    $stmt->execute();
    $stmt->close();
  }

  $_SESSION['success'] = 'Subject Updated Successfully';
  header("Location: departments_subjects.php");
  exit();
}

// Delete Subject
if (isset($_GET['action']) && $_GET['action'] == 'deleteSubject' && isset($_GET['id'])) {
  $id = $_GET['id'];
  $sql = "DELETE FROM subjects WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Subject Deleted Successfully';
  header("Location: departments_subjects.php");
  exit();
}
  
// Fetch All subjects
$subjects = [];
$sql = "SELECT * FROM subjects";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
  }
}

// Fetch All departments
$departments = [];
$sql = "SELECT * FROM departments ORDER BY name ASC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $departments[] = $row;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | DEPARTMENTS & SUBJECTS</title>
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
        <li class="breadcrumb-item active" aria-current="page">DEPARTMENTS & SUBJECTS</li>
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

            <h5><?= isset($subjectToEdit) ? 'EDIT' : 'ADD' ?> SUBJECTS</h5>
            <form method="post">
              <div class="form-group mb-2">
                <label for="department" class="form-label mb-0">Department</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-building"></i></span>
                  <select class="form-select" id="department" name="department" required>
                    <option value="">-- SELECT DEPARTMENT --</option>
                    <?php foreach ($departments as $dept) { ?>
                      <option value="<?= $dept['name']; ?>" <?= isset($subjectToEdit) && $subjectToEdit['department'] == $dept['name'] ? 'selected' : '' ?>><?= $dept['name']; ?></option>
                    <?php } ?>
                  </select>
                  <span class="input-group-text" role="button"  data-bs-toggle="modal" data-bs-target="#departmentModal"><i class="fa fa-plus"></i></span>
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="name" class="form-label mb-0">Subject Name</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-book"></i></span>
                  <input type="text" class="form-control" id="name" name="name" placeholder="Name of the Subject" required autocomplete="off" value="<?= isset($subjectToEdit) ? $subjectToEdit['name'] : '' ?>">
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="subjectCode" class="form-label mb-0">Subject Code</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-key"></i></span>
                  <input type="text" class="form-control" id="subjectCode" name="subjectCode" placeholder="Subject Code of the Subject" required autocomplete="off" value="<?= isset($subjectToEdit) ? $subjectToEdit['subjectCode'] : '' ?>">
                </div>  
              </div>
              <div class="form-group mb-2">
                <label for="type" class="form-label mb-0">Subject Type</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-key"></i></span>
                  <select class="form-select" id="type" name="type" required>
                    <option value="">-- SELECT TYPE --</option>
                    <option value="DSC" <?= isset($subjectToEdit) && $subjectToEdit['type'] == 'DSC' ? 'selected' : '' ?>>DSC</option>
                    <option value="DSE" <?= isset($subjectToEdit) && $subjectToEdit['type'] == 'DSE' ? 'selected' : '' ?>>DSE</option>
                    <option value="GE" <?= isset($subjectToEdit) && $subjectToEdit['type'] == 'GE' ? 'selected' : '' ?>>GE</option>
                    <option value="SEC" <?= isset($subjectToEdit) && $subjectToEdit['type'] == 'SEC' ? 'selected' : '' ?>>SEC</option>
                    <option value="VAC" <?= isset($subjectToEdit) && $subjectToEdit['type'] == 'VAC' ? 'selected' : '' ?>>VAC</option>
                    <option value="AEC" <?= isset($subjectToEdit) && $subjectToEdit['type'] == 'AEC' ? 'selected' : '' ?>>AEC</option>
                  </select>
                </div>
              </div>

              <?php if(isset($subjectToEdit)) { ?>
                <input type="hidden" name="id" value="<?= $subjectToEdit['id'] ?>">
                <button type="submit" name="updateSubject" class="btn btn-primary mt-2">UPDATE SUBJECT</button>
              <?php } else { ?>
                <button type="submit" name="addSubject" class="btn btn-primary mt-2">ADD SUBJECT</button>
              <?php } ?>

            </form>
          </div>
          <div class="col-md-6 p-2">
            <h5>MANAGE SUBJECTS</h5>
            <input type="text" id="filterInput" class="form-control py-1" placeholder="Search subjects...">
            <div class="table-responsive mt-3" style="max-height: 400px;">
              <table class="table table-striped table-hover m-0 border">
                <thead>
                  <tr class="table-primary">
                    <th>#</th>
                    <th>Department</th>
                    <th>Subject Name</th>
                    <th>Subject Code</th>
                    <th>Subject Type</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $counter = 1;
                  foreach ($subjects as $subject) {
                    echo '<tr>
                      <td>' . $counter . '</td>
                      <td>' . $subject['department'] . '</td>
                      <td>' . $subject['name'] . '</td>
                      <td>' . $subject['subjectCode'] . '</td>
                      <td>' . $subject['type'] . '</td>
                      <td>
                        <div class="d-flex gap-1">
                          <a href="?action=editSubject&id=' . $subject['id'] . '" class="btn btn-sm btn-warning">Edit</a>
                          <a href="?action=deleteSubject&id=' . $subject['id'] . '" class="btn btn-sm btn-danger">Delete</a>
                        </div>
                      </td>
                    </tr>';
                    $counter++;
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

  <!-- Department Modal -->
  <div class="modal fade" id="departmentModal" tabindex="-1" aria-labelledby="modalLable" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h1 class="modal-title fs-5" id="modalLabel">Add New Department</h1>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form method="post">
            <div class="form-group mb-2">
              <label for="departmentName" class="form-label">Department Name</label>
              <div class="input-group d-flex">
                <span class="input-group-text"><i class="fa fa-building"></i></span>
                <input type="text" class="form-control" id="departmentName" name="departmentName" placeholder="e.g., Computer Science" required autocomplete="off">
              </div>
            </div>
            <button name="addDepartment" type="submit" class="btn btn-primary px-4 py-2">Add Department</button>
          </form>
        </div>
        <div class="modal-footer d-block">
          <h5>Manage Departments</h5>
          <div class="table-responsive border overflow-y-auto">
            <table class="table table-striped table-hover m-0">
              <thead>
                <tr>
                  <th class="text-nowrap p-1">#</th>
                  <th class="text-nowrap p-1">Department Name</th>
                  <th class="text-nowrap p-1">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $deptCounter = 1;
                foreach($departments as $dept){
                  echo '<tr>
                    <td class="text-nowrap p-1">' . $deptCounter . '</td>
                    <td class="text-nowrap p-1">' . $dept['name'] . '</td>
                    <td class="text-nowrap p-1">
                      <a href="?action=deleteDepartment&id=' . $dept['id'] . '" class="btn btn-sm btn-danger">Delete</a>
                    </td>
                  </tr>';
                  $deptCounter++;
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script>
    const departmentModal = document.getElementById('departmentModal');
    const resetForm = departmentModal.querySelector('form');
    departmentModal.addEventListener('hide.bs.modal', () => {
      document.activeElement.blur();
    });
    departmentModal.addEventListener('hidden.bs.modal', () => {
      resetForm.reset();
    });

    const filterInput = document.getElementById('filterInput');
    const tbody = document.querySelector('tbody');

    filterInput.addEventListener('input', function() {
      const filterValue = this.value.toLowerCase();
      const rows = tbody.querySelectorAll('tr');
      rows.forEach(row => {
        const department = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
        const subjectName = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
        const subjectCode = row.querySelector('td:nth-child(4)').textContent.toLowerCase();
        const subjectType = row.querySelector('td:nth-child(5)').textContent.toLowerCase();
        if (department.includes(filterValue) || subjectName.includes(filterValue) || subjectCode.includes(filterValue) || subjectType.includes(filterValue)) {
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