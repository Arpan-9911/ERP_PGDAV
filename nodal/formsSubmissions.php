<?php
session_start();
if(!isset($_SESSION['nodal'])){
  header("Location: ../index.php");
  exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once '../includes/db.php';
$nodalId = $_SESSION['nodal'];
if($nodalId == 1){
  $semesters = [1, 2];
} else if($nodalId == 2){
  $semesters = [3, 4];
} else if($nodalId == 3){
  $semesters = [5, 6];
} else {
  $semesters = [7, 8];
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
  $semester = $_POST['semester'];
  $data = $_POST['data'];
  $remark = $_POST['remark'];
  if (!empty($_POST['form_id'])) {
    // UPDATE
    $stmt = $conn->prepare(
      "UPDATE forms SET semester = ?, data = ?, remark = ? WHERE id = ?"
    );
    $stmt->bind_param('issi', $semester, $data, $remark, $_POST['form_id']);
    $_SESSION['success'] = 'Form updated successfully';
  } else {
    // INSERT
    $stmt = $conn->prepare(
      "INSERT INTO forms (semester, data, remark) VALUES (?, ?)"
    );
    $stmt->bind_param('iss', $semester, $data, $remark);
    $_SESSION['success'] = 'Form added successfully';
  }
  $stmt->execute();
  $stmt->close();
  header("Location: formsSubmissions.php");
  exit();
}

// handle closed submissions
if(isset($_GET['action']) && $_GET['action'] == 'close' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "UPDATE forms SET status = 'Closed' WHERE id = ? AND semester IN (".implode(',', $semesters).")";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Submissions closed successfully';
  header("Location: formsSubmissions.php");
  exit();
}

// handle open submissions
if(isset($_GET['action']) && $_GET['action'] == 'activate' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "UPDATE forms SET status = 'Active' WHERE id = ? AND semester IN (".implode(',', $semesters).")";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Submissions opened successfully';
  header("Location: formsSubmissions.php");
  exit();
}

// handle form edit - fetch form
$formToEdit = null;
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
  $stmt = $conn->prepare("SELECT * FROM forms WHERE id = ? AND semester IN (".implode(',', $semesters).")");
  $stmt->bind_param('i', $_GET['id']);
  $stmt->execute();
  $result = $stmt->get_result();
  $formToEdit = $result->fetch_assoc();
  $stmt->close();
}

// handle reject submission
if(isset($_GET['action']) && $_GET['action'] == 'reject' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "UPDATE submissions SET status = 'Rejected' WHERE id = ? AND semester IN (".implode(',', $semesters).")";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Submission rejected successfully';
  header("Location: formsSubmissions.php");
  exit();
}

// handle approve submission
if(isset($_GET['action']) && $_GET['action'] == 'approve' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "UPDATE submissions SET status = 'Approved' WHERE id = ? AND semester IN (".implode(',', $semesters).")";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $res = $stmt->execute();
  $stmt->close();
  // Get the student rollNo and semester and map the subject to the enrollment table
  if($res){
    $sql = "SELECT * FROM submissions WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $subRes = $stmt->get_result();
    $sub = $subRes->fetch_assoc();
    $rollNo = $sub['rollNo'];
    $semester = $sub['semester'];
    $data = json_decode($sub['data'], true);
    $stmt->close();

    $newSubjects = [];
    foreach($data as $type => $newSub){
      $clean = preg_replace('/^\[[^\]]+\]\s*/', '', $newSub);
      $newSubjects[] = trim($clean);
    }
    if(!empty($newSubjects)){
      $sql = "SELECT subject1, subject2, subject3, subject4, subject5,
                      subject6, subject7, subject8, subject9, subject10
                      FROM enrollment WHERE rollNo = ? AND semester = ?";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param('si', $rollNo, $semester);
      $stmt->execute();
      $enrRes = $stmt->get_result();
      $enr = $enrRes->fetch_assoc();
      $stmt->close();

      $preFilledSubjects = [];
      if($enr['subject1'] != null) $preFilledSubjects[] = $enr['subject1'];
      if($enr['subject2'] != null) $preFilledSubjects[] = $enr['subject2'];
      if($enr['subject3'] != null) $preFilledSubjects[] = $enr['subject3'];
      if($enr['subject4'] != null) $preFilledSubjects[] = $enr['subject4'];
      if($enr['subject5'] != null) $preFilledSubjects[] = $enr['subject5'];
      if($enr['subject6'] != null) $preFilledSubjects[] = $enr['subject6'];
      if($enr['subject7'] != null) $preFilledSubjects[] = $enr['subject7'];
      if($enr['subject8'] != null) $preFilledSubjects[] = $enr['subject8'];
      if($enr['subject9'] != null) $preFilledSubjects[] = $enr['subject9'];
      if($enr['subject10'] != null) $preFilledSubjects[] = $enr['subject10'];

      $finalSubjects = array_merge($preFilledSubjects, $newSubjects);
      $finalSubjects = array_unique($finalSubjects);
      $finalSubjects = array_values($finalSubjects);
      $finalSubjects = array_pad($finalSubjects, 10, null);

      $sql = "UPDATE enrollment SET subject1 = ?, subject2 = ?, subject3 = ?, subject4 = ?, subject5 = ?,
                      subject6 = ?, subject7 = ?, subject8 = ?, subject9 = ?, subject10 = ?
                      WHERE rollNo = ? AND semester = ?";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param('sssssssssssi', $finalSubjects[0], $finalSubjects[1], $finalSubjects[2], $finalSubjects[3], $finalSubjects[4],
                        $finalSubjects[5], $finalSubjects[6], $finalSubjects[7], $finalSubjects[8], $finalSubjects[9],
                        $rollNo, $semester);
      $stmt->execute();
      $stmt->close();
      header("Location: formsSubmissions.php");
      exit();
    }
  }
}

// Get all forms
$allForms = [];
$sql = "SELECT * FROM forms WHERE semester IN (".implode(',', $semesters).") ORDER BY semester";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $allForms[] = $row;
  }
}

// All subjects
$allSubjects = [];
$sql = "SELECT * FROM subjects";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $allSubjects[] = '['.$row['department'].'] '.'(' . $row['subjectCode'] . ') ' . $row['name'];
  }
}

// Get all submissions
$allSubmissions = [];
$sql = "SELECT * FROM submissions WHERE semester IN (".implode(',', $semesters).") ORDER BY FIELD(status, 'Submitted', 'Approved', 'Rejected')";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $allSubmissions[] = $row;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | FORMS & SUBMISSIONS</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    td, th{
      text-wrap: nowrap;
      padding: 2px !important;
    }
  </style>
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/nodalSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">FORMS & SUBMISSIONS</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2 text-center">
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
              <i class="fa fa-plus"></i> Generate Form
            </button>

            <?php
            if(isset($_SESSION['error'])){
              echo '<div class="alert alert-danger alert-dismissible fade show mt-2 mb-0" role="alert">
                <strong>Error!</strong> ' . $_SESSION['error'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
              unset($_SESSION['error']);
            }
            if(isset($_SESSION['success'])){
              echo '<div class="alert alert-success alert-dismissible fade show mt-2 mb-0" role="alert">
                <strong>Success!</strong> ' . $_SESSION['success'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
              unset($_SESSION['success']);
            }
            ?>

          </div>
          <div class="col-12 p-2 pt-0">
            <div class="table-responsive border" style="max-height: 200px;">
              <table class="table table-bordered table-hover table-striped m-0">
                <thead class="table-primary">
                  <tr>
                    <th>#</th>
                    <th>Semester</th>
                    <th>Form</th>
                    <th>Remark</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $i = 1;
                  if(empty($allForms)) {
                    echo '<tr>
                      <td colspan="6" class="text-center">No forms found</td>
                    </tr>';
                  } else {
                    foreach ($allForms as $row) {
                      $data = json_decode($row['data'], true);
                      $isActive = $row['status'] == 'Active';
                      echo '<tr>
                        <td>' . $i++ . '</td>
                        <td>' . $row['semester'] . '</td>
                        <td>
                          <div class="d-flex flex-column gap-1">';
                      if (!empty($data)) {
                        foreach ($data as $type => $subjects) {
                          echo '<div>
                                  <strong>' . $type . ':</strong><br>
                                  <span class="text-muted">'
                                    . implode('<br>', $subjects) .
                                  '</span>
                                </div>';
                        }
                      } else {
                        echo '<span class="text-muted">No subjects</span>';
                      }
                      echo '</div>
                        </td>
                        <td>' . $row['remark'] . '</td>
                        <td>
                          <span class="badge ' . ($isActive ? 'bg-success' : 'bg-secondary') . '">'
                            . ($isActive ? 'Active' : 'Closed') .
                          '</span>
                        </td>
                        <td>
                          <div class="d-flex gap-1">';
                      if ($isActive) {
                        echo '<a href="?action=close&id=' . $row['id'] . '"
                                class="btn btn-sm btn-warning">
                                Close
                              </a>';
                      } else {
                        echo '<a href="?action=activate&id=' . $row['id'] . '"
                                class="btn btn-sm btn-success">
                                Activate
                              </a>';
                      }
                      echo '<a href="?action=edit&id=' . $row['id'] . '"
                                class="btn btn-sm btn-info">
                                Edit
                              </a>
                          </div>
                        </td>
                      </tr>';
                    }
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="col-12 p-2">
            <h6 class="text-center">Pending Submissions</h6>
            <div class="table-responsive border" style="max-height: 250px;">
              <table class="table table-bordered table-hover table-striped m-0">
                <thead class="table-primary">
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Roll No</th>
                    <th>University Roll</th>
                    <th>Semester</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Selection</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $i = 1;
                  if(empty($allSubmissions)) {
                    echo '<tr>
                      <td colspan="9" class="text-center">No submissions pending</td>
                    </tr>';
                  } else {
                    foreach ($allSubmissions as $row) {
                      $selection = json_decode($row['data'], true);
                      echo '<tr>
                        <td>' . $i++ . '</td>
                        <td>' . $row['name'] . '</td>
                        <td>' . $row['rollNo'] . '</td>
                        <td>' . $row['universityRoll'] . '</td>
                        <td>' . $row['semester'] . '</td>
                        <td>' . $row['course'] . '</td>
                        <td>' . $row['section'] . '</td>
                        <td>
                          <div class="d-flex flex-column">';
                        if (!empty($selection)) {
                          foreach ($selection as $type => $subjects) {
                            echo '<div>
                                    <strong>' . $type . ':</strong>
                                    <span class="text-muted">'
                                      . $subjects .
                                    '</span>
                                  </div>';
                          }
                        } else {
                          echo '<span class="text-muted">No subjects</span>';
                        }
                        echo '</div>
                        </td>
                        <td>';

                      if ($row['status'] === 'Submitted') {
                        echo '
                          <a href="?action=approve&id=' . $row['id'] . '"
                            class="btn btn-sm btn-success">
                            Approve
                          </a>
                          <a href="?action=reject&id=' . $row['id'] . '"
                            class="btn btn-sm btn-danger">
                            Reject
                          </a>
                        ';
                      } else {
                        echo '<span class="text-muted">' . $row['status'] . '</span>';
                      }

                      echo '</td>
                      </tr>';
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

  <!-- Modal -->
  <div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">GENERATE FORM</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form id="jsonForm" method="post" class="d-flex flex-column">
            <input type="hidden" name="form_id" value="<?= $formToEdit['id'] ?? '' ?>">
            <label for="semester" class="form-label m-0">Semester</label>
            <select name="semester" id="semester" class="form-select py-0 mb-2" required>
              <option value="">Select Semester</option>
              <?php foreach ($semesters as $semester): ?>
                <option value="<?= $semester ?>">Semester <?= $semester ?></option>
              <?php endforeach; ?>
            </select>
            <div id="groups"></div>
            <button type="button" class="btn btn-secondary btn-sm align-self-start" onclick="addGroup()">+ Add Subject Type</button>
            <input type="hidden" name="data" id="data">
            <label for="remark" class="form-label m-0">Remark</label>
            <input type="text" name="remark" id="remark" class="form-control py-0 mb-2">
          </form>
        </div>
        <div class="modal-footer">
          <a href="formsSubmissions.php" type="button" class="btn btn-secondary">Cancel</a>
          <button type="submit" form="jsonForm" class="btn btn-primary">Generate Form</button>
        </div>
      </div>
    </div>
  </div>


  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <?php if ($formToEdit): ?>
    <script>
      const editData = <?= $formToEdit['data'] ?>;
      const semester = "<?= $formToEdit['semester'] ?>";
      document.addEventListener('DOMContentLoaded', () => {
        // Open modal
        const modal = new bootstrap.Modal(document.getElementById('formModal'));
        modal.show();
        // Set semester
        document.querySelector('[name="semester"]').value = semester;
        // Populate groups
        for (const type in editData) {
          addGroup();
          const group = document.querySelectorAll('.group');
          const last = group[group.length - 1];
          last.querySelector('.type').value = type;
          editData[type].forEach(subject => {
            const badge = document.createElement('div');
            badge.className = 'd-flex align-items-center gap-1 mt-1';
            badge.innerHTML = `
              <div class="badge bg-primary">${subject}</div>
              <button type="button" class="btn btn-outline-danger btn-sm py-0"
                onclick="this.parentElement.remove()">
                <i class="fa fa-trash"></i>
              </button>`;
            last.querySelector('.subjects').appendChild(badge);
          });
        }
        // Set remark
        document.querySelector('[name="remark"]').value = "<?= $formToEdit['remark'] ?>";
      });
    </script>
  <?php endif; ?>
  <script>
    const allSubjects = <?= json_encode($allSubjects) ?>;
    function addGroup() {
      const group = document.createElement('div');
      group.className = 'border rounded p-2 mb-2 group';
      group.innerHTML = `
        <div class="d-flex gap-1 mb-1">
          <input type="text" class="form-control py-0 type" placeholder="Subject Type (GE / DSE / VAC / SEC)">
          <button type="button" class="btn btn-danger btn-sm py-0" onclick="this.closest('.group').remove()"><i class="fa fa-trash"></i></button>
        </div>
        <div class="subjects mb-1"></div>
        <div class="d-flex gap-1">
          <input type="text" class="form-control py-0 subjectInput" placeholder="Enter Subject Name">
          <button type="button" class="btn btn-success btn-sm py-0" onclick="addSubject(this)">Add</button>
        </div>
      `;
      document.getElementById('groups').appendChild(group);
    }
    function addSubject(btn) {
      const group = btn.closest('.group');
      const input = group.querySelector('.subjectInput');
      const value = input.value.trim().toUpperCase();
      if (!value) return;
      if (!allSubjects.includes(value)) {
        alert('Subject not found');
        return;
      }
      const subjectRow = document.createElement('div');
      subjectRow.className = 'd-flex align-items-center gap-1 mt-1';
      subjectRow.innerHTML = `
        <div class="badge bg-primary">${value}</div>
        <button type="button" class="btn btn-outline-danger btn-sm py-0" onclick="this.parentElement.remove()"><i class="fa fa-trash"></i></button>
      `;
      group.querySelector('.subjects').appendChild(subjectRow);
      input.value = '';
    }
    document.getElementById('jsonForm').addEventListener('submit', function (e) {
      e.preventDefault();
      const result = {};
      document.querySelectorAll('.group').forEach(group => {
        const type = group.querySelector('.type').value.trim();
        if (!type) return;
        const subjects = [];
        group.querySelectorAll('.subjects .badge').forEach(badge => {
          subjects.push(badge.textContent);
        });
        if (subjects.length > 0) {
          result[type] = subjects;
        }
      });
      if (Object.keys(result).length === 0) {
        alert('Please add at least one subject');
        return;
      }
      document.getElementById('data').value = JSON.stringify(result);
      this.submit();
    });
  </script>
</body>
</html>