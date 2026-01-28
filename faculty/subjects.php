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
include_once '../includes/checkStatus.php';
$teacherId = $_SESSION['staff'];

$sqlAcadYear = "SELECT * FROM semesters WHERE status = 'Current'";
$resultAcadYear = $conn->query($sqlAcadYear);
$rowAcadYear = $resultAcadYear->fetch_assoc();
$acadYear = $rowAcadYear['academicYear'];

// Add Subject
if(isset($_POST['addSubject']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $department = $_POST['department'];
  $type = $_POST['type'];
  $subject = $_POST['subject'];
  $course = $_POST['course'] ?? '';
  $attendaceType = $_POST['attendanceType'];
  $semester = $_POST['semester'] ?? '';
  $sections = isset($_POST['section']) ? json_decode($_POST['section'], true) : [];
  $sectionsJSON = json_encode($sections) ?? [];
  
  $sql = "INSERT INTO teacher_subjects (teacherId, department, type, subject, attendanceType, course, sections, semester, academicYear) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("issssssss", $teacherId, $department, $type, $subject, $attendaceType, $course, $sectionsJSON, $semester, $acadYear);
  if($stmt->execute()){
    $_SESSION['success'] = "Subject added successfully.";
  } else {
    $_SESSION['error'] = "Failed to add subject. Please try again.";
  }
  $stmt->close();
  header("Location: subjects.php");
  exit();
}

// Delete Subject
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])){
  $subjectId = intval($_GET['id']);
  $sql = "DELETE FROM teacher_subjects WHERE id = ? AND teacherId = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ii", $subjectId, $teacherId);
  if($stmt->execute()){
    $_SESSION['success'] = "Subject deleted successfully.";
  } else {
    $_SESSION['error'] = "Failed to delete subject. Please try again.";
  }
  $stmt->close();
  header("Location: subjects.php");
  exit();
}

// Edit Subject - Fetch existing data
if(isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])){
  $subjectId = intval($_GET['id']);
  $sql = "SELECT * FROM teacher_subjects WHERE id = ? AND teacherId = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ii", $subjectId, $teacherId);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result->num_rows > 0){
    $editSubject = $result->fetch_assoc();
  } else {
    $_SESSION['error'] = "Subject not found.";
    header("Location: subjects.php");
    exit();
  }
}

// Update Subject
if(isset($_POST['updateSubject']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $subjectId = intval($_POST['subjectId']);
  $attendaceType = $_POST['attendanceType'];
  $course = $_POST['course'] ?? '';
  $semester = $_POST['semester'] ?? '';
  $sections = isset($_POST['section']) ? json_decode($_POST['section'], true) : [];
  $sectionsJSON = json_encode($sections) ?? [];

  $sql = "UPDATE teacher_subjects SET attendanceType = ?, course = ?, sections = ?, semester = ? WHERE id = ? AND teacherId = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssssii", $attendaceType, $course, $sectionsJSON, $semester, $subjectId, $teacherId);
  if($stmt->execute()){
    $_SESSION['success'] = "Subject updated successfully.";
  } else {
    $_SESSION['error'] = "Failed to update subject. Please try again.";
  }
  $stmt->close();
  header("Location: subjects.php");
  exit();
}

// Fetch Departments, Subjects, Courses, Sections
$departments = [];
$subjects = [];
$courses = [];
$sections = [];

$sql = "SELECT * FROM departments ORDER BY name";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $departments[] = $row;
  }
}
// $sql = "SELECT * FROM subjects ORDER BY subjectCode";
// $result = $conn->query($sql);
// if ($result->num_rows > 0) {
//   while ($row = $result->fetch_assoc()) {
//     $subjects[] = $row;
//   }
// }
if(isset($_POST['department']) && isset($_POST['type'])){
  $department = $_POST['department'];
  $type = $_POST['type'];
  if(empty($department) || empty($type)){
    echo json_encode([]);
    exit();
  }
  $sql = "SELECT * FROM subjects WHERE department = ? AND type = ? ORDER BY subjectCode";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ss", $department, $type);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if ($result->num_rows > 0) {
    $subjects = [];
    while ($row = $result->fetch_assoc()) {
      $subjects[] = $row;
    }
  }
  echo json_encode($subjects);
  exit();
}
$sql = "SELECT DISTINCT course from enrollment WHERE status = 'Current' ORDER BY course";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $courses[] = $row['course'];
  }
}
$sql = "SELECT DISTINCT section from enrollment WHERE status = 'Current' ORDER BY section";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $sections[] = $row['section'];
  }
}

// All subjects for filtering
$sql = "SELECT * FROM teacher_subjects WHERE teacherId = ? AND status = 'Current' ORDER BY subject";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();
$allSubjects = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | SUBJECTS</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/facultySidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">SUBJECTS</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-md-6 p-2">
            <h5>Subjects</h5>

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
              <div class="form-group mb-1">
                <label for="department" class="form-label m-0">Department of Subject</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-book"></i></span>
                  <?php if(!isset($editSubject)) { ?>
                  <select name="department" id="department" class="form-select" required>
                    <option value="" selected disabled>Select Department</option>
                    <?php foreach($departments as $department){ ?>
                      <option value="<?= $department['name']; ?>"><?= $department['name']; ?></option>
                    <?php } ?>
                  </select>
                  <?php } else { ?>
                    <input type="text" name='department' class="form-control" value="<?= $editSubject['department']; ?>" readonly>
                  <?php } ?>
                </div>
              </div>
              <div class="form-group mb-1">
                <label for="type" class="form-label m-0">Subject Type</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-book"></i></span>
                  <?php if(!isset($editSubject)) { ?>
                  <select name="type" id="type" class="form-select" required>
                    <option value="" selected disabled>Select Subject Type</option>
                    <option value="DSC">DSC</option>
                    <option value="DSE">DSE</option>
                    <option value="GE">GE</option>
                    <option value="SEC">SEC</option>
                    <option value="VAC">VAC</option>
                    <option value="AEC">AEC</option>
                    <option value="SBC">SBC</option>
                  </select>
                  <?php } else { ?>
                    <input type="text" name='type' class="form-control" value="<?= $editSubject['type']; ?>" readonly>
                  <?php } ?>
                </div>
              </div>
              <div class="form-group mb-1">
                <label for="subject" class="form-label m-0">Subject Name</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-key"></i></span>
                  <?php if(!isset($editSubject)) { ?>
                  <select name="subject" id="subject" class="form-select" required>
                    <option value="" selected disabled>Select Subject Name</option>
                  </select>
                  <?php } else { ?>
                    <input type="text" name='subject' class="form-control" value="<?= $editSubject['subject']; ?>" readonly>
                  <?php } ?>
                </div>
              </div>
              <div class="form-group mb-1">
                <label for="attendanceType" class="form-label m-0">Attendance Type</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-key"></i></span>
                  <select name="attendanceType" id="attendanceType" class="form-select" required>
                    <option value="Daily" <?php if(isset($editSubject) && $editSubject['attendanceType'] == 'Daily') echo 'selected'; ?>>Daily</option>
                    <option value="Monthly" <?php if(isset($editSubject) && $editSubject['attendanceType'] == 'Monthly') echo 'selected'; ?>>Monthly</option>
                  </select>
                </div>
              </div>
              <div class="form-group mb-1">
                <label for="course" class="form-label m-0">Course</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-book"></i></span>
                  <select name="course" id="course" class="form-select">
                    <option value="" selected>Select Course</option>
                    <?php
                      foreach($courses as $course){
                        if(isset($editSubject) && trim($editSubject['course']) != '' && $editSubject['course'] == $course){
                          $selected = 'selected';
                        } else {
                          $selected = '';
                        }
                    ?>
                      <option value="<?= $course ?>" <?= $selected ?>><?= $course ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="form-group mb-1">
                <label class="form-label m-0">Section</label>
                <div class="dropdown w-100">
                  <button class="form-control dropdown-toggle text-start"
                        type="button"
                        id="sectionDropdown"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    Select Section(s)
                  </button>
                  <ul class="dropdown-menu w-100 px-2" aria-labelledby="sectionDropdown">
                  <?php
                    $existingSections = isset($editSubject)
                      ? json_decode($editSubject['sections'], true)
                      : [];
                    foreach ($sections as $section):
                      if(trim($section) === '') continue;
                      $checked = in_array($section, $existingSections) ? 'checked' : '';
                  ?>
                    <li class="dropdown-item">
                      <label class="d-flex align-items-center gap-2">
                        <input type="checkbox"
                               class="section-checkbox"
                               value="<?= $section ?>"
                               <?= $checked ?>>
                        <?= $section ?>
                      </label>
                    </li>
                  <?php endforeach; ?>
                  </ul>
                </div>
                <!-- Hidden input to send JSON -->
                <input type="hidden" name="section" id="sectionInput">
              </div>
              <div class="form-group mb-1">
                <label for="semester" class="form-label m-0">Semester</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-book"></i></span>
                  <select name="semester" id="semester" class="form-select">
                    <option value="">Select Semester</option>
                    <option value="1" <?php if(isset($editSubject) && $editSubject['semester'] == '1') echo 'selected'; ?>>Semester 1</option>
                    <option value="2" <?php if(isset($editSubject) && $editSubject['semester'] == '2') echo 'selected'; ?>>Semester 2</option>
                    <option value="3" <?php if(isset($editSubject) && $editSubject['semester'] == '3') echo 'selected'; ?>>Semester 3</option>
                    <option value="4" <?php if(isset($editSubject) && $editSubject['semester'] == '4') echo 'selected'; ?>>Semester 4</option>
                    <option value="5" <?php if(isset($editSubject) && $editSubject['semester'] == '5') echo 'selected'; ?>>Semester 5</option>
                    <option value="6" <?php if(isset($editSubject) && $editSubject['semester'] == '6') echo 'selected'; ?>>Semester 6</option>
                    <option value="7" <?php if(isset($editSubject) && $editSubject['semester'] == '7') echo 'selected'; ?>>Semester 7</option>
                    <option value="8" <?php if(isset($editSubject) && $editSubject['semester'] == '8') echo 'selected'; ?>>Semester 8</option>
                  </select>
                </div>
              </div>
              <?php if(isset($editSubject)) { ?>
                <input type="hidden" name="subjectId" value="<?= $editSubject['id']; ?>">
                <button type="submit" name="updateSubject" class="btn btn-primary px-4 py-2 mt-2">Update Subject</button>
              <?php } else { ?>
                <button type="submit" name="addSubject" class="btn btn-primary px-4 py-2 mt-2">Add Subject</button>
              <?php } ?>
            </form>
          </div>
          <div class="col-md-6 p-2">
            <h5>Manage Subjects</h5>
            <div class="mt-3">
              <input type="text" id="searchInput" class="form-control" placeholder="Search Subjects..." onkeyup="filterSubjects()">
            </div>
            <div class="table-responsive border overflow-y-auto mt-3" style="max-height: 400px;">
              <table class="table table-striped table-bordered m-0">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Department</th>
                    <th>Subject Type</th>
                    <th>Subject Name</th>
                    <th>Attendance Type</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Semester</th>
                    <th>Academic Year</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    $counter = 1;
                    foreach($allSubjects as $row){
                  ?>
                    <tr>
                      <td><?= $counter++; ?></td>
                      <td><?= $row['department'] ?></td>
                      <td><?= $row['type'] ?></td>
                      <td><?= $row['subject'] ?></td>
                      <td><?= $row['attendanceType'] ?></td>
                      <td><?= $row['course'] ?></td>
                      <td>
                        <?php 
                          $sections = json_decode($row['sections'], true);
                          echo implode(", ", $sections);
                        ?>
                      </td>
                      <td><?= $row['semester'] ?></td>
                      <td><?= $row['academicYear'] ?></td>
                      <td>
                        <div class="d-flex gap-1">
                          <a href="?action=edit&id=<?= $row['id']; ?>" class="btn btn-sm py-0 btn-primary">Edit</a>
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
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script>
    <?php if(!isset($editSubject)) { ?>

    const departmentSelect = document.getElementById('department');
    const typeSelect = document.getElementById('type');
    const subjectSelect = document.getElementById('subject');

    function resetSubjects() {
      subjectSelect.innerHTML = '<option value="" selected disabled>Select Subject Type</option>';
      subjectSelect.disabled = true;
    }

    async function loadSubjects() {
      const department = departmentSelect.value;
      const type = typeSelect.value;
      if(!department || !type) return;
      resetSubjects();

      const response = await fetch('subjects.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `department=${department}&type=${type}`
      });

      const subjects = await response.json();
      subjects.forEach(sub => {
        const option = document.createElement('option');
        option.value = `(${sub.subjectCode}) ${sub.name}`;
        option.textContent = `(${sub.subjectCode}) ${sub.name}`;
        subjectSelect.appendChild(option);
      });
      subjectSelect.disabled = false;
    }
    departmentSelect.addEventListener('change', loadSubjects);
    typeSelect.addEventListener('change', loadSubjects);

    <?php } ?>

    $(document).ready(function() {
      $('#subject').select2({
        theme: 'bootstrap-5',
        placeholder: "Select Subject",
      });
    });
    
    document.addEventListener('DOMContentLoaded', () => {
      const checkboxes = document.querySelectorAll('.section-checkbox');
      const hiddenInput = document.getElementById('sectionInput');
      const button = document.getElementById('sectionDropdown');
    
      function updateSections() {
        const selected = [];
        checkboxes.forEach(cb => {
          if (cb.checked) selected.push(cb.value);
        });
    
        hiddenInput.value = JSON.stringify(selected);
    
        button.textContent = selected.length
          ? selected.join(', ')
          : 'Select Section(s)';
      }
    
      checkboxes.forEach(cb => {
        cb.addEventListener('change', updateSections);
      });
    
      // Initial load (edit mode)
      updateSections();
    });
  </script>
</body>
</html>