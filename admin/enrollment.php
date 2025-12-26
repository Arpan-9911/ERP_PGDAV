<?php
session_start();
if(!isset($_SESSION['admin'])){
  header("Location: ../index.php");
  exit();
}
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

include_once '../includes/db.php';

$subjects = [];
$courses = [];
$enrollments = [];

$sql = "SELECT * FROM enrollment WHERE status = 'Current'";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
  $enrollments[] = $row;
  for ($i = 1; $i <=10; $i++) {
    $subjectField = 'subject' . $i;
    if ($row[$subjectField] !== '' && !in_array($row[$subjectField], $subjects)) {
      $subjects[] = $row[$subjectField];
    }
  }
  if ($row['course'] !== '' && !in_array($row['course'], $courses)) {
    $courses[] = $row['course'];
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | ENROLLMENTS</title>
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
      <?php include_once '../includes/adminSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">ENROLLMENTS</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <div>
              <div class="row g-3 align-items-end">
                <div class="col-md-3">
                  <select name="subject" id="subject" class="form-select filter-select">
                    <option value="" selected>-- Select a Subject --</option>
                    <?php foreach ($subjects as $subject) : ?>
                      <option value="<?= htmlspecialchars($subject); ?>" <?php if (isset($_GET['subject']) && $_GET['subject'] == $subject) echo 'selected'; ?>><?= htmlspecialchars($subject); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <select name="course" id="course" class="form-select filter-select">
                    <option value="" selected>-- Select a Course --</option>
                    <?php foreach ($courses as $course) : ?>
                      <option value="<?= htmlspecialchars($course); ?>" <?php if (isset($_GET['course']) && $_GET['course'] == $course) echo 'selected'; ?>><?= htmlspecialchars($course); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <input type="search" id="student" name="student" class="form-control filter-input" placeholder="Name or Roll No or University RolL No" value="<?= isset($_GET['student']) ? $_GET['student'] : '' ?>">
                </div>
                <div class="col-md-3 d-flex gap-2 justify-content-between">
                  <a href="currentEnrollment.php" class="btn btn-danger flex-grow-1">Reset</a>
                </div>
              </div>
            </div>
            <div class="table-responsive border overflow-y-auto mt-3" style="max-height: 500px">
              <table class="table table-striped table-hover m-0" id="superAdminStudentTable">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Roll No</th>
                    <th>University Roll No</th>
                    <th>Semester</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Subject 1</th>
                    <th>Subject 2</th>
                    <th>Subject 3</th>
                    <th>Subject 4</th>
                    <th>Subject 5</th>
                    <th>Subject 6</th>
                    <th>Subject 7</th>
                    <th>Subject 8</th>
                    <th>Subject 9</th>
                    <th>Subject 10</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $i = 1;
                  foreach ($enrollments as $row) {
                  ?>
                    <tr>
                      <td><?= $i++; ?></td>
                      <td><?= $row['name']; ?></td>
                      <td><?= $row['rollNo']; ?></td>
                      <td><?= $row['universityRoll']; ?></td>
                      <td><?= $row['semester']; ?></td>
                      <td><?= $row['course']; ?></td>
                      <td><?= $row['section']; ?></td>
                      <td><?= $row['subject1']; ?></td>
                      <td><?= $row['subject2']; ?></td>
                      <td><?= $row['subject3']; ?></td>
                      <td><?= $row['subject4']; ?></td>
                      <td><?= $row['subject5']; ?></td>
                      <td><?= $row['subject6']; ?></td>
                      <td><?= $row['subject7']; ?></td>
                      <td><?= $row['subject8']; ?></td>
                      <td><?= $row['subject9']; ?></td>
                      <td><?= $row['subject10']; ?></td>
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
    $(document).ready(function() {
      $("#subject").select2({
        placeholder: "-- Select a Subject --",
        allowClear: true,
        theme: 'bootstrap-5'
      });
      $("#course").select2({
        placeholder: "-- Select a Course --",
        allowClear: true,
        width: "100%",
        theme: 'bootstrap-5'
      });
    });
  </script>
  <script>
    function filterTable() {
      const subject = $('#subject').val()?.toLowerCase() || "";
      const course  = $('#course').val()?.toLowerCase() || "";
      const search  = $('#student').val().toLowerCase();
      $("#superAdminStudentTable tbody tr").each(function() {
        let row = $(this);

        let rowCourse  = row.find("td:nth-child(6)").text().toLowerCase();
        let rowSubjects = row.find("td:nth-child(n+8):nth-child(-n+17)").text().toLowerCase();
        let rowName    = row.find("td:nth-child(2)").text().toLowerCase();
        let rowRoll    = row.find("td:nth-child(3)").text().toLowerCase();
        let rowUniRoll = row.find("td:nth-child(4)").text().toLowerCase();

        let match = true;

        if (course && !rowCourse.includes(course)) match = false;
        if (subject && !rowSubjects.includes(subject)) match = false;
        if (search && !(
          rowName.includes(search) ||
          rowRoll.includes(search) ||
          rowUniRoll.includes(search)
        )) match = false;

        row.toggle(match);
      });
      let counter = 1;
      $("#superAdminStudentTable tbody tr:visible").each(function() {
        $(this).find("td:first").text(counter++);
      });
    }

    // Events
    $('#subject').on('change', filterTable);
    $('#course').on('change', filterTable);
    $('#student').on('keyup', filterTable);

    // Reset button
    $('a.btn-danger').on('click', function(e) {
      e.preventDefault();
      $('#subject').val('').trigger('change');
      $('#course').val('').trigger('change');
      $('#student').val('');
      filterTable();
    });
  </script>
</body>
</html>