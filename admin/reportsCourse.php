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

// Get all courses
$courses = [];
$res = $conn->query("SELECT DISTINCT course FROM enrollment ORDER BY course");
while ($row = $res->fetch_assoc()) {
  $courses[] = $row['course'];
}

// Get all academic years
$academicYears = [];
$res = $conn->query("SELECT DISTINCT academicYear FROM semesters ORDER BY academicYear DESC");
while ($row = $res->fetch_assoc()) {
  $academicYears[] = $row['academicYear'];
}

// Semesters
$semesters = [1, 2, 3, 4, 5, 6, 7, 8];

$selectedCourse = $_GET['course'] ?? '';
$selectedAcademicYear = $_GET['academicYear'] ?? '';
$selectedSemester = $_GET['semester'] ?? '';

// Fetch attendance / monthly_attendance / society_benefit / ia / ca / practical
$students = [];
$attendanceMap = [];
$benefitMap = [];
$iaMap = [];
$caMap = [];
$practicalMap = [];

if($selectedCourse != '' && $selectedAcademicYear != '' && $selectedSemester != ''){
  // Fetch all students
  $sql = "SELECT * FROM enrollment WHERE course = ? AND academicYear = ? AND semester = ? ORDER BY universityRoll ASC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $selectedCourse, $selectedAcademicYear, $selectedSemester);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      $subjects = [];
      for ($i = 1; $i <= 10; $i++) {
        if (!empty($row["subject$i"])) {
          $subjects[] = $row["subject$i"];
          unset($row["subject$i"]);
        }
      }
      $row['subjects'] = $subjects;
      $students[] = $row;
    }
  }

  // Fetch all attendance
  $sql = "SELECT * FROM attendance WHERE course = ? AND academicYear = ? AND semester = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $selectedCourse, $selectedAcademicYear, $selectedSemester);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      if(!isset($attendanceMap[$row['rollNo']][$row['semester']][$row['subject']])){
        $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']] = [
          'totalClasses' => 1,
          'present' => $row['present'] == 'P' ? 1 : 0,
        ];
      } else {
        $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['totalClasses']++;
        $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['present'] += $row['present'] == 'P' ? 1 : 0;
      }
    }
  }

  // Fetch all monthly_attendance
  $sql = "SELECT * FROM monthly_attendance WHERE course = ? AND academicYear = ? AND semester = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $selectedCourse, $selectedAcademicYear, $selectedSemester);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      if(!isset($attendanceMap[$row['rollNo']][$row['semester']][$row['subject']])){
        $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']] = [
          'totalClasses' => $row['totalClasses'],
          'present' => $row['present'],
        ];
      } else {
        $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['totalClasses'] += $row['totalClasses'];
        $attendanceMap[$row['rollNo']][$row['semester']][$row['subject']]['present'] += $row['present'];
      }
    }
  }

  // Fetch all society_benefit
  $sql = "SELECT * FROM society_benefit WHERE course = ? AND academicYear = ? AND semester = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $selectedCourse, $selectedAcademicYear, $selectedSemester);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      $benefitMap[$row['rollNo']][$row['semester']][$row['subject']] = $row['benefit'];
    }
  }

  // Fetch all ia
  $sql = "SELECT * FROM ia WHERE course = ? AND academicYear = ? AND semester = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $selectedCourse, $selectedAcademicYear, $selectedSemester);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      $iaMap[$row['rollNo']][$row['semester']][$row['subject']] = [
        'attendance' => $row['attendance'],
        'assignment' => $row['assignment'],
        'test' => $row['test'],
        'ia_max' => $row['attendance_max']+$row['assignment_max']+$row['test_max'],
        'ia' => $row['attendance']+$row['assignment']+$row['test'],
      ];
    }
  }

  // Fetch all ca
  $sql = "SELECT * FROM ca WHERE course = ? AND academicYear = ? AND semester = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $selectedCourse, $selectedAcademicYear, $selectedSemester);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      $caMap[$row['rollNo']][$row['semester']][$row['subject']] = [
        'ca_max' => $row['ca_max'],
        'ca' => $row['ca'],
      ];
    }
  }

  // Fetch all practical
  $sql = "SELECT * FROM practical WHERE course = ? AND academicYear = ? AND semester = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $selectedCourse, $selectedAcademicYear, $selectedSemester);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      $practicalMap[$row['rollNo']][$row['semester']][$row['subject']] = [
        'practical_max' => $row['practical_max'],
        'practical' => $row['practical'],
      ];
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | REPORTS | COURSE</title>
  <link rel="shortcut icon" href="../assets/logoNew.jpg" />
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
  <style>
    td{
      padding: 2px !important;
    }
    td:nth-child(8){
      text-wrap: nowrap;
    }
    td button{
      font-size: 11px !important;
    }
  </style>
</head>
<body>
  <section class="d-lg-flex full-page-wrapper bg-light">
    <div class="w-auto">
      <?php include_once '../includes/adminSidebar.php' ?>
    </div>
    <div class="flex-grow-1 p-md-4 p-2 overflow-x-hidden">
      <ol class="breadcrumb m-0">
        <li class="breadcrumb-item"><a href="dashboard.php">DASHBOARD</a></li>
        <li class="breadcrumb-item active" aria-current="page">REPORTS</li>
        <li class="breadcrumb-item active" aria-current="page">COURSE</li>
      </ol>
      <div class="container-fluid p-0">
        <div class="row px-2">
          <div class="col-12 p-2">
            <form method="get" class="p-3 bg-white shadow-sm">
              <div class="row">
                <div class="col-md-4">
                  <label for="chooseCourse" class="form-label m-0">Course</label>
                  <select name="course" id="chooseCourse" class="form-select" onchange="this.form.submit()">
                    <option value="">-- SELECT COURSE --</option>
                    <?php foreach ($courses as $course) : ?>
                      <option value="<?= $course ?>" <?= $course == $selectedCourse ? 'selected' : '' ?> ><?= $course ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <label for="chooseAcademicYear" class="form-label m-0">Academic Year</label>
                  <select name="academicYear" id="chooseAcademicYear" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($academicYears as $academicYear) : ?>
                      <option value="<?= $academicYear ?>" <?= $academicYear == $selectedAcademicYear ? 'selected' : '' ?> ><?= $academicYear ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <label for="chooseSemester" class="form-label m-0">Semester</label>
                  <select name="semester" id="chooseSemester" class="form-select" onchange="this.form.submit()">
                    <option value="">-- SELECT SEMESTER --</option>
                    <?php foreach ($semesters as $semester) : ?>
                      <option value="<?= $semester ?>" <?= $semester == $selectedSemester ? 'selected' : '' ?> ><?= $semester ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </form>
          </div>

          <?php if(!empty($selectedCourse) && !empty($selectedAcademicYear) && !empty($selectedSemester)) { ?>
            <div class="col-12 p-2">
              <div class="mb-2 text-center">
                <a class="btn btn-dark py-0" href="exportReportsCourse.php?<?= http_build_query($_GET) ?>">EXPORT</a>
              </div>
              <div class="table-responsive">
                <table class="table table-bordered m-0">
                  <thead>
                    <tr>
                      <th rowspan="2">S.No.</th>
                      <th rowspan="2">Name</th>
                      <th rowspan="2">Roll No.</th>
                      <th rowspan="2">University Roll No.</th>
                      <th rowspan="2">Semester</th>
                      <th rowspan="2">Course</th>
                      <th rowspan="2">Section</th>
                      <th rowspan="2">Subject</th>
                      <th rowspan="2">Attendance(%)</th>
                      <th colspan="2">IA</th>
                      <th colspan="2">CA</th>
                      <th colspan="2">Practical</th>
                      <th rowspan="2">Action</th>
                    </tr>
                    <tr>
                      <th>Max</th>
                      <th>Obtained</th>
                      <th>Max</th>
                      <th>Obtained</th>
                      <th>Max</th>
                      <th>Obtained</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      $sno = 1;
                      foreach ($students as $student) {
                        $subjects = $student['subjects'];
                        $rowspan = count($subjects);

                        // First subject
                        $subject = $subjects[0];

                        $attendanceRecord = $attendanceMap[$student['rollNo']][$student['semester']][$subject] ?? '';
                        $benefit = $benefitMap[$student['rollNo']][$student['semester']][$subject] ?? 0;
                        $ia = $iaMap[$student['rollNo']][$student['semester']][$subject] ?? '';
                        $ca = $caMap[$student['rollNo']][$student['semester']][$subject] ?? '';
                        $practical = $practicalMap[$student['rollNo']][$student['semester']][$subject] ?? '';

                        $attendance = empty($attendanceRecord) ? '-' :
                          number_format(min((($attendanceRecord['present'] / $attendanceRecord['totalClasses']) * 100) + (int)$benefit, 100), 2) . '%';
                    ?>
                      <tr>
                        <td rowspan="<?= $rowspan ?>"><?= $sno++ ?></td>
                        <td rowspan="<?= $rowspan ?>"><?= strtoupper($student['name']) ?></td>
                        <td rowspan="<?= $rowspan ?>"><?= $student['rollNo'] ?></td>
                        <td rowspan="<?= $rowspan ?>"><?= $student['universityRoll'] ?></td>
                        <td rowspan="<?= $rowspan ?>"><?= $student['semester'] ?></td>
                        <td rowspan="<?= $rowspan ?>"><?= $student['course'] ?></td>
                        <td rowspan="<?= $rowspan ?>"><?= $student['section'] ?></td>
                        <td><?= $subject ?></td>
                        <td><?= $attendance ?></td>
                        <td><?= empty($ia) ? '-' : $ia['ia_max'] ?></td>
                        <td><?= empty($ia) ? '-' : $ia['ia'] ?></td>
                        <td><?= empty($ca) ? '-' : $ca['ca_max'] ?></td>
                        <td><?= empty($ca) ? '-' : $ca['ca'] ?></td>
                        <td><?= empty($practical) ? '-' : $practical['practical_max'] ?></td>
                        <td><?= empty($practical) ? '-' : $practical['practical'] ?></td>
                        <td>
                          <button 
                            class="btn btn-sm py-0 btn-warning editMarksBtn"
                            data-roll="<?= $student['rollNo'] ?>"
                            data-semester="<?= $student['semester'] ?>"
                            data-subject="<?= $subject ?>"
                            data-course="<?= $student['course'] ?>"
                            data-year="<?= $selectedAcademicYear ?>"
                            data-attendance="<?= $ia['attendance'] ?? '' ?>"
                            data-assignment="<?= $ia['assignment'] ?? '' ?>"
                            data-test="<?= $ia['test'] ?? '' ?>"
                            data-ca="<?= $ca['ca'] ?? '' ?>"
                            data-practical="<?= $practical['practical'] ?? '' ?>"
                          >
                            Edit
                          </button>
                        </td>
                      </tr>

                      <!-- Remaining Subjects -->
                      <?php
                        for ($i = 1; $i < $rowspan; $i++) { 
                          $subject = $subjects[$i];

                          $attendanceRecord = $attendanceMap[$student['rollNo']][$student['semester']][$subject] ?? '';
                          $benefit = $benefitMap[$student['rollNo']][$student['semester']][$subject] ?? 0;
                          $ia = $iaMap[$student['rollNo']][$student['semester']][$subject] ?? '';
                          $ca = $caMap[$student['rollNo']][$student['semester']][$subject] ?? '';
                          $practical = $practicalMap[$student['rollNo']][$student['semester']][$subject] ?? '';

                          $attendance = empty($attendanceRecord) ? '-' :
                            number_format(min((($attendanceRecord['present'] / $attendanceRecord['totalClasses']) * 100) + (int)$benefit, 100), 2) . '%';
                      ?>
                        <tr>
                          <td><?= $subject ?></td>
                          <td><?= $attendance ?></td>
                          <td><?= empty($ia) ? '-' : $ia['ia_max'] ?></td>
                          <td><?= empty($ia) ? '-' : $ia['ia'] ?></td>
                          <td><?= empty($ca) ? '-' : $ca['ca_max'] ?></td>
                          <td><?= empty($ca) ? '-' : $ca['ca'] ?></td>
                          <td><?= empty($practical) ? '-' : $practical['practical_max'] ?></td>
                          <td><?= empty($practical) ? '-' : $practical['practical'] ?></td>
                          <td>
                            <button 
                              class="btn btn-sm py-0 btn-warning editMarksBtn"
                              data-roll="<?= $student['rollNo'] ?>"
                              data-semester="<?= $student['semester'] ?>"
                              data-subject="<?= $subject ?>"
                              data-course="<?= $student['course'] ?>"
                              data-year="<?= $selectedAcademicYear ?>"
                              data-attendance="<?= $ia['attendance'] ?? '' ?>"
                              data-assignment="<?= $ia['assignment'] ?? '' ?>"
                              data-test="<?= $ia['test'] ?? '' ?>"
                              data-ca="<?= $ca['ca'] ?? '' ?>"
                              data-practical="<?= $practical['practical'] ?? '' ?>"
                            >
                              Edit
                            </button>
                          </td>
                        </tr>
                      <?php
                        }
                      }
                      ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php } ?>

        </div>
      </div>
    </div>
  </section>

  <!-- Editing by Admin -->
  <div class="modal fade" id="editMarksModal">
    <div class="modal-dialog modal-dialog-centered">
      <form id="editMarksForm" class="modal-content">
        <div class="modal-header">
          <h5>Edit Marks</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="rollNo">
          <input type="hidden" name="semester">
          <input type="hidden" name="subject">
          <input type="hidden" name="course">
          <input type="hidden" name="academicYear">
          <div class="mb-2">
            <label>Attendance</label>
            <input type="number" step="any" name="attendance" class="form-control">
          </div>
          <div class="mb-2">
            <label>Assignment</label>
            <input type="number" step="any" name="assignment" class="form-control">
          </div>
          <div class="mb-2">
            <label>Test</label>
            <input type="number" step="any" name="test" class="form-control">
          </div>
          <div class="mb-2">
            <label>CA</label>
            <input type="number" step="any" name="ca" class="form-control">
          </div>
          <div class="mb-2">
            <label>Practical</label>
            <input type="number" step="any" name="practical" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-success">Save</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/sidebar.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script>
    $(document).ready(function() {
      $("#chooseCourse").select2({
        placeholder: "-- SELECT COURSE --",
        allowClear: true,
        theme: 'bootstrap-5'
      });
      $("#chooseSemester").select2({
        placeholder: "-- SELECT SEMESTER --",
        allowClear: true,
        theme: 'bootstrap-5'
      })
      $("#chooseAcademicYear").select2({
        placeholder: "-- SELECT ACADEMIC YEAR --",
        allowClear: false,
        theme: 'bootstrap-5'
      });
    });

    $(document).on('click', '.editMarksBtn', function () {
      const btn = $(this);

      $('#editMarksForm [name=rollNo]').val(btn.data('roll'));
      $('#editMarksForm [name=semester]').val(btn.data('semester'));
      $('#editMarksForm [name=subject]').val(btn.data('subject'));
      $('#editMarksForm [name=course]').val(btn.data('course'));
      $('#editMarksForm [name=academicYear]').val(btn.data('year'));

      $('#editMarksForm [name=attendance]').val(btn.data('attendance'));
      $('#editMarksForm [name=assignment]').val(btn.data('assignment'));
      $('#editMarksForm [name=test]').val(btn.data('test'));
      $('#editMarksForm [name=ca]').val(btn.data('ca'));
      $('#editMarksForm [name=practical]').val(btn.data('practical'));

      new bootstrap.Modal('#editMarksModal').show();
    });

    $('#editMarksForm').submit(function (e) {
      e.preventDefault();
      $.post('reportsCourseUpdate.php', $(this).serialize(), function (res) {
        if (res === 'success') {
          location.reload();
        } else {
          alert(res);
        }
      });
    });
  </script>
</body>
</html>