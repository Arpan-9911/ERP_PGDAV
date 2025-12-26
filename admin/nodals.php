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

// Add Nodal
if(isset($_POST['addNodal']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $name = $_POST['name'];
  $year = $_POST['year'];
  $email = $_POST['email'];
  $password = $_POST['password'];
  $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

  $sql = "INSERT INTO nodals (name, year, email, password) VALUES (?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('ssss', $name, $year, $email, $hashedPassword);
  $stmt->execute();
  $stmt->close();
  
  $_SESSION['success'] = 'Nodal Added Successfully';
  header("Location: nodals.php");
  exit();
}

// Delete Nodal
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "DELETE FROM nodals WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
  
  $_SESSION['success'] = 'Nodal Deleted Successfully';
  header("Location: nodals.php");
  exit();
}

// Edit Nodal
if(isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])){
  $id = $_GET['id'];
  $sql = "SELECT * FROM nodals WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  if($result && $result->num_rows == 1){
    $nodalToEdit = $result->fetch_assoc();
  } else {
    $_SESSION['error'] = 'Nodal Not Found';
    header("Location: nodals.php");
    exit();
  }
}

// Nodal Update
if(isset($_POST['updateNodal']) && $_SERVER['REQUEST_METHOD'] == 'POST'){
  $id = $_POST['id'];
  $name = $_POST['name'];
  $year = $_POST['year'];
  $email = $_POST['email'];

  $sql = "UPDATE nodals SET name = ?, year = ?, email = ?, updatedAt = CURRENT_TIMESTAMP WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('sssi', $name, $year, $email, $id);
  $stmt->execute();
  $stmt->close();
  
  $_SESSION['success'] = 'Nodal Updated Successfully';
  header("Location: nodals.php");
  exit();
}

// Fetch All nodals
$nodals = [];
$sql = "SELECT * FROM nodals";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $nodals[] = $row;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>PGDAV ERP | DEALING ASSISTANTS</title>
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
        <li class="breadcrumb-item active" aria-current="page">DEALING ASSISTANTS</li>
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

            <h5><?= isset($nodalToEdit) ? 'EDIT' : 'ADD' ?> NODAL OFFICERS</h5>
            <form method="post">
              <div class="form-group mb-2">
                <label for="name" class="form-label mb-0">Name</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-user"></i></span>
                  <input type="text" class="form-control" id="name" name="name" placeholder="Name of the Nodal Officer" required autocomplete="off" value="<?= isset($nodalToEdit) ? $nodalToEdit['name'] : '' ?>">
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="year" class="form-label mb-0">Year</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-book"></i></span>
                  <select class="form-select" id="year" name="year" required>
                    <option <?= isset($nodalToEdit) && $nodalToEdit['year'] == 1 ? 'selected' : '' ?> value="1">1st Year</option>
                    <option <?= isset($nodalToEdit) && $nodalToEdit['year'] == 2 ? 'selected' : '' ?> value="2">2nd Year</option>
                    <option <?= isset($nodalToEdit) && $nodalToEdit['year'] == 3 ? 'selected' : '' ?> value="3">3rd Year</option>
                    <option <?= isset($nodalToEdit) && $nodalToEdit['year'] == 4 ? 'selected' : '' ?> value="4">4th Year</option>
                  </select>
                </div>
              </div>
              <div class="form-group mb-2">
                <label for="email" class="form-label mb-0">Email</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                  <input type="email" class="form-control" id="email" name="email" placeholder="Email of the Nodal Officer" required autocomplete="off" value="<?= isset($nodalToEdit) ? $nodalToEdit['email'] : '' ?>">
                </div>  
              </div>

              <?php if(isset($nodalToEdit)) { ?>
                <input type="hidden" name="id" value="<?= $nodalToEdit['id'] ?>">
                <button type="submit" name="updateNodal" class="btn btn-primary mt-2">UPDATE NODAL OFFICER</button>
              <?php } else { ?>

              <div class="form-group mb-2">
                <label for="password" class="form-label mb-0">Password</label>
                <div class="input-group d-flex">
                  <span class="input-group-text"><i class="fa fa-lock"></i></span>
                  <input type="password" class="form-control" id="password" name="password" placeholder="Password of the Nodal Officer" required autocomplete="off">
                  <span class="input-group-text">
                    <i class="fa fa-eye" id="toggleButton" role="button"></i>
                  </span>
                </div>
              </div>
              <button type="submit" name="addNodal" class="btn btn-primary mt-2">ADD NODAL OFFICER</button>

              <?php } ?>

            </form>
          </div>
          <div class="col-md-6 p-2">
            <h5>MANAGE NODAL OFFICERS</h5>
            <input type="text" id="filterInput" class="form-control py-1" placeholder="Search nodal officers...">
            <div class="table-responsive mt-3" style="max-height: 400px;">
              <table class="table table-striped table-hover m-0 border">
                <thead>
                  <tr class="table-primary">
                    <th>#</th>
                    <th>Name</th>
                    <th>Year</th>
                    <th>Email</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $counter = 1;
                  foreach($nodals as $row){ {
                      echo '<tr>
                        <td>' . $counter . '</td>
                        <td>' . $row['name'] . '</td>
                        <td>' . $row['year'] . '</td>
                        <td>' . $row['email'] . '</td>
                        <td>
                          <a href="?action=edit&id=' . $row['id'] . '" class="btn btn-sm btn-warning">Edit</a>
                          <a href="?action=delete&id=' . $row['id'] . '" class="btn btn-sm btn-danger">Delete</a>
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
    const toggleButton = document.getElementById('toggleButton');
    const passwordInput = document.getElementById('password');
    toggleButton.addEventListener('click', function (e) {
      const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordInput.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });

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