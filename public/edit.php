<?php /* public/edit.php */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Neuromodulation – Edit</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <?php
    // Works whether the site is bound to / or /some/sub/dir
    $APP_BASE = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    if ($APP_BASE === '') { $APP_BASE = '/'; }
  ?>

  <!-- Bootstrap & jQuery -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php"><strong>Neuromodulation</strong></a>
    <div>
      <a class="btn btn-outline-secondary btn-sm" href="admin.php">Back to Admin</a>
    </div>
  </div>
</nav>

<div class="container mb-5">
  <h1 class="h4 mb-3">Edit Submission</h1>

  <div class="card mb-4">
    <div class="card-body">
      <form id="form-edit" action="#" method="post" novalidate>
        <input type="hidden" name="id" id="id" value="<?= $id ?>">

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">First name</label>
            <input type="text" class="form-control" name="first_name" id="first_name" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Surname</label>
            <input type="text" class="form-control" name="surname" id="surname" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Date of Birth</label>
            <input type="date" class="form-control" name="dob" id="dob" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">Age</label>
            <input type="number" class="form-control" name="age" id="age" readonly>
          </div>
        </div>

        <hr class="my-4">
        <h2 class="h6 mb-3">Brief Pain Inventory (BPI)</h2>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Q1 (0–100)</label>
            <input type="number" min="0" max="100" class="form-control" name="q1" id="q1" required>
          </div>
          <?php for ($i = 2; $i <= 12; $i++): ?>
            <div class="col-md-4">
              <label class="form-label">Q<?= $i ?> (0–10)</label>
              <input type="number" min="0" max="10" class="form-control" name="q<?= $i ?>" id="q<?= $i ?>" required>
            </div>
          <?php endfor; ?>
        </div>

        <hr class="my-4">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Total Score (Q2–Q12)</label>
            <input type="number" class="form-control" name="total_score" id="total_score" readonly>
          </div>
          <div class="col-md-9 text-end">
            <button type="submit" class="btn btn-primary" id="btn-update">Update</button>
            <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </div>

        <div class="mt-3 text-danger small d-none" id="form-error"></div>
        <div class="mt-3 text-success small d-none" id="form-ok"></div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="assets/js/app.js"></script>
</body>
</html>
