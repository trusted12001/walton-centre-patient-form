<?php /* public/view.php */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Neuromodulation – View</title>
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
  <h1 class="h4 mb-3">View Submission</h1>

  <div class="card mb-4">
    <div class="card-body">
      <dl class="row">
        <dt class="col-sm-3">First Name</dt>
        <dd class="col-sm-9" id="v_first_name">—</dd>

        <dt class="col-sm-3">Surname</dt>
        <dd class="col-sm-9" id="v_surname">—</dd>

        <dt class="col-sm-3">DOB</dt>
        <dd class="col-sm-9" id="v_dob">—</dd>

        <dt class="col-sm-3">Age</dt>
        <dd class="col-sm-9" id="v_age">—</dd>
      </dl>

      <hr>
      <h2 class="h6 mb-3">BPI Responses</h2>
      <div class="row g-3">
        <div class="col-md-4"><strong>Q1 (0–100):</strong> <span id="v_q1">—</span></div>
        <?php for ($i=2; $i<=12; $i++): ?>
          <div class="col-md-4"><strong>Q<?= $i ?> (0–10):</strong> <span id="v_q<?= $i ?>">—</span></div>
        <?php endfor; ?>
      </div>

      <hr class="my-4">
      <div class="d-flex justify-content-between align-items-center">
        <div><strong>Total Score:</strong> <span id="v_total">—</span></div>
        <div>
          <a href="edit.php?id=<?= $id ?>" class="btn btn-primary">Edit</a>
          <button class="btn btn-outline-danger" id="btn-delete" data-id="<?= $id ?>">Delete</button>
        </div>
      </div>

      <div id="view-msg" class="small mt-3"></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Next batch:
// - GET /api/form-get.php?id=<?= $id ?>, fill the fields
// - Delete => POST /api/form-delete.php with id, then redirect to admin.php
</script>

<script src="assets/js/app.js"></script>
</body>
</html>
