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
if ($nodalId == 1) $semesters = [1,2];
elseif ($nodalId == 2) $semesters = [3,4];
elseif ($nodalId == 3) $semesters = [5,6];
else $semesters = [7,8];

$limit = 100;
$page = isset($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['partialSubmit'], $_POST['partial_id'])){
  $semester = $_POST['semester'];
  $data = $_POST['data'];
  $remark = $_POST['remark'];
  if (isset($_POST['form_id'])&&!empty($_POST['form_id'])) {
    // UPDATE
    $stmt = $conn->prepare(
      "UPDATE forms SET semester = ?, data = ?, remark = ? WHERE id = ?"
    );
    $stmt->bind_param('issi', $semester, $data, $remark, $_POST['form_id']);
    $_SESSION['success'] = 'Form updated successfully';
  } else {
    // INSERT
    $stmt = $conn->prepare(
      "INSERT INTO forms (semester, data, remark) VALUES (?, ?, ?)"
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
  header("Location: formsSubmissions.php");
  exit();
}

// handle reject leftover submission
if(isset($_GET['action']) && $_GET['action'] == 'rejectLeft' && isset($_GET['subject'])){
  $subject = $_GET['subject'];
  $sql = "UPDATE submissions SET status = 'Rejected' WHERE JSON_SEARCH(data, 'one', ?) IS NOT NULL AND semester IN (".implode(',', $semesters).") AND status = 'Submitted'";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('s', $subject);
  $stmt->execute();
  $stmt->close();

  $_SESSION['success'] = 'Submission rejected successfully';
  header("Location: formsSubmissions.php");
  exit();
}

// handle delete submission
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "DELETE FROM submissions WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = 'Submission deleted successfully';
  header("Location: formsSubmissions.php");
  exit();
}

function approveSubmission($conn, $id, $semesters, $overrideData = null, $status = 'Approved') {
  // Update status
  $sql = "
    UPDATE submissions 
    SET status = ?
    WHERE id = ? AND semester IN (".implode(',', $semesters).")
  ";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('si', $status, $id);
  if(!$stmt->execute()){
    $stmt->close();
    return false;
  }
  $stmt->close();
  // Fetch submission
  $stmt = $conn->prepare("SELECT * FROM submissions WHERE id = ?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result();
  $sub = $res->fetch_assoc();
  $stmt->close();
  if(!$sub) return false;
  $rollNo   = $sub['rollNo'];
  $semester = $sub['semester'];
  // Decide data source
  $data = $overrideData ?? json_decode($sub['data'], true);
  if (!is_array($data) || empty($data)) return true;
  // Clean subjects
  $newSubjects = [];
  foreach ($data as $type => $subject) {
    $clean = preg_replace('/^\[[^\]]+\]\s*/', '', $subject);
    $newSubjects[] = trim($clean);
  }
  if (empty($newSubjects)) return true;
  // Fetch enrollment
  $sql = "
    SELECT subject1, subject2, subject3, subject4, subject5,
           subject6, subject7, subject8, subject9, subject10
    FROM enrollment
    WHERE rollNo = ? AND semester = ?
  ";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('si', $rollNo, $semester);
  $stmt->execute();
  $enr = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  // Existing subjects
  $finalSubjects = [
    $enr['subject1'], $enr['subject2'], $enr['subject3'], $enr['subject4'], $enr['subject5'],
    $enr['subject6'], $enr['subject7'], $enr['subject8'], $enr['subject9'], $enr['subject10']
  ];

  // Insert new subjects into first available empty slots
  foreach ($newSubjects as $sub) {
    if (in_array($sub, $finalSubjects, true)) continue;
    for ($i = 0; $i < 10; $i++) {
      if (empty($finalSubjects[$i])) {
        $finalSubjects[$i] = $sub;
        break;
      }
    }
  }
  // Update enrollment
  $sql = "
    UPDATE enrollment SET
      subject1 = ?, subject2 = ?, subject3 = ?, subject4 = ?, subject5 = ?,
      subject6 = ?, subject7 = ?, subject8 = ?, subject9 = ?, subject10 = ?
    WHERE rollNo = ? AND semester = ?
  ";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param(
    'sssssssssssi',
    $finalSubjects[0], $finalSubjects[1], $finalSubjects[2], $finalSubjects[3], $finalSubjects[4],
    $finalSubjects[5], $finalSubjects[6], $finalSubjects[7], $finalSubjects[8], $finalSubjects[9],
    $rollNo, $semester
  );
  $stmt->execute();
  $stmt->close();
  return true;
}

// handle approve submission
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'approve') {
  approveSubmission($conn, (int)$_GET['id'], $semesters, null, 'Approved');
  header("Location: formsSubmissions.php");
  exit();
}

// handle partial approval
if (isset($_POST['partialSubmit'], $_POST['partial_id'])) {
  $id = (int)$_POST['partial_id'];
  $selectedSubjects = $_POST['subjects'] ?? [];
  if (empty($selectedSubjects)) {
    $_SESSION['error'] = 'At least one subject must be approved';
    header("Location: formsSubmissions.php");
    exit();
  }
  // Fetch original data
  $stmt = $conn->prepare("SELECT data FROM submissions WHERE id = ?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $oldData = json_decode($stmt->get_result()->fetch_assoc()['data'], true);
  $stmt->close();
  // Filter subjects (ONLY deselect allowed)
  $filteredData = [];
  foreach ($oldData as $type => $subject) {
    if (in_array($subject, $selectedSubjects)) {
      $filteredData[$type] = $subject;
    } else {
      $filteredData[$type] = '';
    }
  }
  if (empty($filteredData)) {
    $_SESSION['error'] = 'No subjects left after partial approval';
    header("Location: formsSubmissions.php");
    exit();
  }
  // Save filtered data
  $json = json_encode($filteredData);
  $stmt = $conn->prepare("UPDATE submissions SET data = ? WHERE id = ?");
  $stmt->bind_param('si', $json, $id);
  $stmt->execute();
  $stmt->close();
  // 🔁 Reuse SAME approval pipeline
  approveSubmission($conn, $id, $semesters, $filteredData, 'Partial');
  header("Location: formsSubmissions.php");
  exit();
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

$countSql = "
  SELECT COUNT(*) AS total
  FROM submissions
  WHERE semester IN (".implode(',', $semesters).")
";
$countRes = $conn->query($countSql);
$totalRows = $countRes->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);


// Get all submissions
$allSubmissions = [];
$sql = "
  SELECT *
  FROM submissions
  WHERE semester IN (".implode(',', $semesters).")
  ORDER BY FIELD(status, 'Partial Submitted', 'Submitted', 'Partial', 'Approved', 'Rejected'), id
  LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $allSubmissions[] = $row;
}
$stmt->close();


$subjectCounts = [];
$sql = "
  SELECT status, data
  FROM submissions
  WHERE semester IN (".implode(',', $semesters).")
    AND status IN ('Submitted', 'Partial Submitted', 'Partial','Approved', 'Rejected')
";

$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) {
  $data = json_decode($row['data'], true);
  if (!is_array($data)) continue;
  foreach ($data as $type => $subject) {
    if (empty($subject)) continue;
    $clean = trim($subject);
    if (!isset($subjectCounts[$clean])) {
      $subjectCounts[$clean] = [
        'total' => 0,
        'approved' => 0
      ];
    }
    $subjectCounts[$clean]['total']++;
    if ($row['status'] === 'Approved' || $row['status'] === 'Partial') {
      $subjectCounts[$clean]['approved']++;
    }
  }
}
uasort($subjectCounts, function ($a, $b) {
  return $b['total'] <=> $a['total'];
});

$partialSubmission = null;
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'partialApprove') {
  $stmt = $conn->prepare("
    SELECT * FROM submissions 
    WHERE id = ? AND semester IN (".implode(',', $semesters).")
  ");
  $stmt->bind_param('i', $_GET['id']);
  $stmt->execute();
  $res = $stmt->get_result();
  $partialSubmission = $res->fetch_assoc();
  $stmt->close();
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
      padding: 2px !important;
      font-size: 11px;
    }
    .accordion .table-responsive{
      max-height: 450px;
      overflow-y: auto;
    }
    #submissionsTable td:nth-child(8){
     min-width: 400px;
    }
    #submissionsTable td:nth-child(6), #submissionsTable td:nth-child(2){
     max-width: 120px;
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
            <div class="accordion" id="formsAccordion">
              <!-- Accordion Item 1 : Forms -->
              <div class="accordion-item">
                <h2 class="accordion-header" id="headingForms">
                  <button class="accordion-button collapsed p-2" type="button"
                          data-bs-toggle="collapse"
                          data-bs-target="#collapseForms"
                          aria-expanded="false"
                          aria-controls="collapseForms">
                    Generated Forms
                  </button>
                </h2>
                <div id="collapseForms"
                    class="accordion-collapse collapse"
                    aria-labelledby="headingForms"
                    data-bs-parent="#formsAccordion">

                  <div class="accordion-body p-0">
                    <div class="table-responsive border">
                      <table class="table table-bordered table-hover m-0">
                        <thead class="table-dark">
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
                                <td>' . nl2br($row['remark']) . '</td>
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
                </div>
              </div>

              <!-- Accordion Item 2 : Subjects Filled -->
              <div class="accordion-item">
                <h2 class="accordion-header" id="headingSubjectsFilled">
                  <button class="accordion-button collapsed p-2"
                          type="button"
                          data-bs-toggle="collapse"
                          data-bs-target="#collapseSubjectsFilled"
                          aria-expanded="false"
                          aria-controls="collapseSubjectsFilled">
                    Subjects Filled
                  </button>
                </h2>

                <div id="collapseSubjectsFilled"
                    class="accordion-collapse collapse"
                    aria-labelledby="headingSubjectsFilled"
                    data-bs-parent="#formsAccordion">

                  <div class="accordion-body p-0">
                    <div class="table-responsive border">
                      <table class="table table-bordered table-hover m-0">
                        <thead class="table-dark">
                          <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th class="text-center">Students Opted</th>
                            <th class="text-center">Approved</th>
                            <th>Actions</th>
                          </tr>
                        </thead>
                        <tbody>
                        <?php
                        $i = 1;
                        if (empty($subjectCounts)) {
                          echo '<tr>
                                  <td colspan="4" class="text-center">No data available</td>
                                </tr>';
                        } else {
                          foreach ($subjectCounts as $subject => $counts) {
                            echo '<tr>
                                    <td>' . $i++ . '</td>
                                    <td>' . htmlspecialchars($subject) . '</td>
                                    <td class="text-center fw-bold">' . $counts['total'] . '</td>
                                    <td class="text-center text-success fw-bold">' . $counts['approved'] . '</td>
                                    <td>
                                      <div class="d-flex gap-1">
                                        <a href="?action=rejectLeft&subject=' . rawurldecode($subject) . '"
                                          class="btn btn-sm btn-danger">
                                          Reject Left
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
                </div>
              </div>

              <!-- Accordion Item 3 : Submissions -->
              <div class="accordion-item">
                <h2 class="accordion-header" id="headingSubmissions">
                  <div class="d-flex align-items-center justify-content-between pe-2">
                    <button class="accordion-button p-2 flex-grow-1"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseSubmissions"
                            aria-expanded="true"
                            aria-controls="collapseSubmissions">
                      Pending Submissions
                    </button>
                    <a href="exportApprovedSubmissions.php"
                      class="btn btn-primary btn-sm ms-2 text-nowrap">
                      <i class="fa fa-download"></i> Export Approved
                    </a>
                  </div>
                </h2>
                <div id="collapseSubmissions"
                    class="accordion-collapse collapse show"
                    aria-labelledby="headingSubmissions"
                    data-bs-parent="#formsAccordion">

                  <div class="accordion-body p-0">
                    <div class="table-responsive border">
                      <table class="table table-bordered border-dark table-hover m-0" id="submissionsTable">
                        <thead class="table-dark">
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
                                    if (empty($subjects)) continue;
                                    echo '<div>
                                            <strong>' . htmlspecialchars($type) . ':</strong>
                                            <span class="text-muted">' . htmlspecialchars($subjects) . '</span>
                                          </div>';
                                  }
                                } else {
                                  echo '<span class="text-muted">No subjects</span>';
                                }
                                echo '</div>
                                </td>
                                <td><div class="d-flex flex-column gap-1">';

                              if ($row['status'] === 'Submitted') {
                                echo '
                                  <a href="?action=approve&id=' . $row['id'] . '"
                                    class="btn btn-sm btn-success">
                                    Approve
                                  </a>
                                  <a href="?action=partialApprove&id=' . $row['id'] . '"
                                    class="btn btn-sm btn-warning">
                                    Approve Partial
                                  </a>
                                  <div class="d-flex gap-1">
                                    <a href="?action=reject&id=' . $row['id'] . '"
                                      class="btn btn-sm btn-danger">
                                      Reject
                                    </a>
                                    <a href="?action=delete&id=' . $row['id'] . '"
                                      class="btn btn-sm btn-danger">
                                      Delete
                                    </a>
                                  </div>
                                ';
                              } else if ($row['status'] === 'Partial Submitted'){
                                echo '
                                  <a href="?action=approve&id=' . $row['id'] . '"
                                    class="btn btn-sm btn-success">
                                    Approve
                                  </a>
                                  <a href="?action=partialApprove&id=' . $row['id'] . '"
                                    class="btn btn-sm btn-warning">
                                    Approve Partial
                                  </a>';
                              } else {
                                echo '<span class="text-muted">' . $row['status'] . '</span>';
                              }

                              echo '</div></td>
                              </tr>';
                            }
                          }
                          ?>
                        </tbody>
                      </table>
                    </div>
                    <nav class="mt-1">
                      <ul class="pagination pagination-sm justify-content-center">
                        <?php if ($page > 1): ?>
                          <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
                          </li>
                        <?php endif; ?>
                        <?php
                        $start = max(1, $page - 2);
                        $end   = min($totalPages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                          <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                          </li>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                          <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
                          </li>
                        <?php endif; ?>
                      </ul>
                    </nav>
                  </div>
                </div>
              </div>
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
            <!-- <input type="text" name="remark" id="remark" class="form-control py-0 mb-2"> -->
            <textarea name="remark" id="remark" class="form-control py-0 mb-2" rows="8"></textarea>
          </form>
        </div>
        <div class="modal-footer">
          <a href="formsSubmissions.php" type="button" class="btn btn-secondary">Cancel</a>
          <button type="submit" form="jsonForm" class="btn btn-primary">Generate Form</button>
        </div>
      </div>
    </div>
  </div>

  <?php if ($partialSubmission): ?>
    <div class="modal fade" id="partialModal" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Partial Approval</h5>
          </div>

          <form method="post">
            <div class="modal-body">
              <input type="hidden" name="partial_id" value="<?= $partialSubmission['id'] ?>">

              <?php
              $data = json_decode($partialSubmission['data'], true);
              foreach ($data as $type => $subject):
                if(empty($subject)) continue;
              ?>
                <div class="mb-2">
                  <strong><?= htmlspecialchars($type) ?></strong>
                  <div class="form-check">
                    <input class="form-check-input"
                          type="checkbox"
                          name="subjects[]"
                          value="<?= htmlspecialchars($subject) ?>"
                          checked>
                    <label class="form-check-label">
                      <?= htmlspecialchars($subject) ?>
                    </label>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="modal-footer">
              <a href="formsSubmissions.php" class="btn btn-secondary">Cancel</a>
              <button type="submit" name="partialSubmit" class="btn btn-success">
                Approve Selected
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>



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
        document.querySelector('[name="remark"]').value = <?= json_encode($formToEdit['remark']) ?>;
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
  <?php if ($partialSubmission): ?>
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        new bootstrap.Modal(document.getElementById('partialModal')).show();
      });
    </script>
  <?php endif; ?>

</body>
</html>