<?php /* public/index.php */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Neuromodulation – New Form</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

  <?php
    // Works whether the site is bound to / or /some/sub/dir
    $APP_BASE = str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME']));
    if ($APP_BASE === '/' || $APP_BASE === '\\' || $APP_BASE === '.') {
    $APP_BASE = '';
}
  ?>
  <meta name="app-base" content="<?= htmlspecialchars($APP_BASE, ENT_QUOTES) ?>">

  <!-- Bootstrap & jQuery (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <!-- (Optional) your styles -->
  <link rel="stylesheet" href="assets/css/styles.css">
  
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php"><strong>Neuromodulation</strong></a>
    <div>
      <a class="btn btn-outline-secondary btn-sm" href="admin.php">Admin</a>
    </div>
  </div>
</nav>

<div class="container mb-5">
  <h1 class="h4 mb-3">New Submission</h1>

  <!-- Alerts -->
  <div id="form-ok" class="alert alert-success d-none" role="alert"></div>
  <div id="form-error" class="alert alert-danger d-none" role="alert"></div>

  <!-- Patient Details -->
  <div class="card mb-4">
    <div class="card-header">Patient Details</div>
    <div class="card-body">
      <form id="form-create" action="#" method="post" novalidate>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">First name</label>
            <input type="text" class="form-control" name="first_name" id="first_name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Surname</label>
            <input type="text" class="form-control" name="surname" id="surname" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Date of Birth</label>
            <input type="date" class="form-control" name="dob" id="dob" max="<?= date('Y-m-d'); ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Age</label>
            <input type="number" class="form-control" name="age" id="age" readonly>
          </div>
        </div>

        <!-- BPI Questions -->
        <hr class="my-4">
        <h2 class="h6 mb-3">Brief Pain Inventory (BPI)</h2>
        <div class="row g-3">
          <div class="col-md-12">
              <label class="form-label d-flex justify-content-between">
                <span style="font-weight: bold; font-style: italic;">Q1. How much relief have pain treatment or medications FROM THIS CLINIC provided? </span>
                <span style="color: blue;"><strong id="q1_val">0</strong>/100</span>
              </label>
              <input type="range" min="0" max="100" step="1"
       class="form-range" name="q1" id="q1" value="0">
          </div>

        <?php
        // Labels for questions Q2..Q12
        $label = [
          'Please rate your pain based on the number that best describs your pain at it\'s WORST in the past week.',
          'Please rate your pain based on the number that best describs your pain at it\'s LEAST in the past week.',
          'Please rate your pain based on the number that best describs your pain at it\'s Average in the past week.',
          'Please rate your pain based on the number that best describs your pain at it\'s RIGHT NOW in the past week.',
          'Based on the number that best describes how during the past week pain has INTERFERED with your: General Activity',
          'Based on the number that best describes how during the past week pain has INTERFERED with your: Mood',
          'Based on the number that best describes how during the past week pain has INTERFERED with your: Walking ability',
          'Based on the number that best describes how during the past week pain has INTERFERED with your: Normal Work (Includes work both outside the home and house work)',
          'Based on the number that best describes how during the past week pain has INTERFERED with your: Relationships with other people',
          'Based on the number that best describes how during the past week pain has INTERFERED with your: Sleep',
          'Based on the number that best describes how during the past week pain has INTERFERED with your: Enjoyment of life'
          
        ];
          
          // Q2..Q12 (0–10)
         for ($i = 2; $i <= 12; $i++): 
          $q_label = $label[$i - 2];
         ?>
          <div class="col-md-6">
            <label class="form-label d-flex justify-content-between">

            <span style="font-weight:bold; font-style:italic;">
                Q<?= $i.'. '.$q_label ?>
            </span>
              <span style="color: blue;"><strong id="q<?= $i ?>_val">0</strong>/10</span>
            </label>
            <input type="range" min="0" max="10" step="1"
                  class="form-range bpi-q" name="q<?= $i ?>" id="q<?= $i ?>" value="0">
          </div>
        <?php endfor; ?>


        <!-- Total -->
        <hr class="my-4">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Total Score (Q2–Q12)</label>
            <input type="number" class="form-control" name="total_score" id="total_score" readonly>
          </div>
          <div class="col-md-9 text-end">
            <button type="submit" class="btn btn-primary" id="btn-save">Save</button>
            <a href="admin.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Bootstrap JS (bundle for modal support if needed later) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
(function(){
  const $ok = $('#form-ok');
  const $err = $('#form-error');

  function showOk(msg){ $ok.removeClass('d-none').text(msg); $err.addClass('d-none').text(''); }
  function showErr(msg){ $err.removeClass('d-none').text(msg); $ok.addClass('d-none').text(''); }

  // --- Age auto-calc from DOB ---
  $('#dob').on('change', function(){
    const v = this.value;
    if(!v){ $('#age').val(''); return; }
    const dob = new Date(v + 'T00:00:00');
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const m = today.getMonth() - dob.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) age--;
    $('#age').val(isFinite(age) ? age : '');
  });

  // --- Live total for Q2..Q12 (sum of 11 items 0–10) ---
  function recalcTotal(){
    let total = 0;
    for(let i=2; i<=12; i++){
      const n = parseInt($('#q'+i).val(), 10);
      if(!isNaN(n)) total += n;
    }
    $('#total_score').val(total);
  }
  $('.bpi-q').on('input', recalcTotal);

  // --- live label updates for q1..q12 ---
  $('#q1').on('input', function(){ $('#q1_val').text(this.value); });
  for(let i=2;i<=12;i++){
    $('#q'+i).on('input', function(){ $('#q'+i+'_val').text(this.value); });
  }

  // --- AJAX submit to API (single-shot guard) ---
  let submitting = false;

  $('#form-create').on('submit', async function(e){
    e.preventDefault();

    if (submitting) return;          // prevents double submits
    submitting = true;

    // basic client validation
    const first = ($('#first_name').val()||'').trim();
    const sur   = ($('#surname').val()||'').trim();
    const dob   = $('#dob').val();
    const age   = parseInt($('#age').val()||'0', 10);
    if(!first || !sur || !dob){ showErr('Please fill First name, Surname, and Date of Birth.'); submitting=false; return; }

    // total (Q2–Q12)
    recalcTotal();
    const total = parseInt($('#total_score').val()||'0', 10);

    const payload = {
      first_name: first,
      surname: sur,
      dob: dob,
      age: isNaN(age) ? 0 : age,
      total_score: isNaN(total) ? 0 : total
    };

    // include q1..q12
    for (let i = 1; i <= 12; i++) {
      const v = parseInt($('#q' + i).val() || '0', 10) || 0;
      payload['q' + i] = v;
    }

    try{
      const APP_BASE = document.querySelector('meta[name="app-base"]')?.content || '/';
      const api = (path) => `${APP_BASE.replace(/\/$/,'')}/api/${path.replace(/^\//,'')}`;

      const res  = await fetch(api('form-create.php'), {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(payload)
      });

      const text = await res.text();
      let json;
      try { json = JSON.parse(text); }
      catch(e){
        showErr(`Failed to submit (${res.status}). Server said: ${text.slice(0,200)}…`);
        submitting = false;
        return;
      }

      const ok = (json.ok === true) || (json.status === 'success');

      if(ok){
        showOk('Form submitted successfully.');
        e.target.reset();
        $('#age').val('');
        $('#total_score').val('');
        // reset displayed slider labels
        $('#q1_val').text('0');
        for(let i=2;i<=12;i++){ $('#q'+i+'_val').text('0'); }
      } else {
        showErr(json.message || 'Failed to submit form.');
      }
    } catch(ex){
      showErr('Network error: ' + ex.message);
    } finally {
      submitting = false;
    }
  });
})();
</script>


<script src="assets/js/app.js"></script>
</body>
</html>
