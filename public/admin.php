<?php /* public/admin.php */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Neuromodulation – Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <?php
    $APP_BASE = str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME']));
    if ($APP_BASE === '/' || $APP_BASE === '\\' || $APP_BASE === '.') {
      $APP_BASE = '';
    }
  ?>
  <meta name="app-base" content="<?= htmlspecialchars($APP_BASE, ENT_QUOTES) ?>">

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
      <a class="btn btn-primary btn-sm" href="index.php">New Submission</a>
    </div>
  </div>
</nav>

<div class="container mb-5">
  <h1 class="h4 mb-3">Admin – Submissions</h1>

  <!-- Alerts -->
  <div id="admin-error" class="alert alert-danger d-none" role="alert"></div>

  <div class="card">
    <div class="card-body">
      <div class="row g-3 align-items-center mb-3">
        <div class="col-sm-4">
          <input id="search" class="form-control" placeholder="Search by name or date (YYYY-MM-DD)">
        </div>
        <div class="col-sm-8 text-end">
          <span id="count" class="text-muted small"></span>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" id="admin-table">
          <thead class="table-light">
            <tr>
              <th data-sort="id" class="sortable">ID <span class="sort-ind"></span></th>
              <th data-sort="submitted_at" class="sortable">Date Submitted <span class="sort-ind"></span></th>
              <th data-sort="first_name" class="sortable">First Name <span class="sort-ind"></span></th>
              <th data-sort="surname" class="sortable">Surname <span class="sort-ind"></span></th>
              <th data-sort="age" class="sortable">Age <span class="sort-ind"></span></th>
              <th data-sort="dob" class="sortable">DOB <span class="sort-ind"></span></th>
              <th data-sort="total_score" class="sortable">Total Score <span class="sort-ind"></span></th>
              <th style="width:140px;">Actions</th>
            </tr>
          </thead>

          <tbody></tbody>
        </table>
      </div>

      <div id="admin-empty" class="text-muted small d-none">No records to display.</div>
    </div>
  </div>
</div>

<style>
  th.sortable { cursor: pointer; user-select: none; }
  th.sortable .sort-ind { font-size: .8em; opacity: .7; }
</style>

<script>
(function(){
  const APP_BASE = document.querySelector('meta[name="app-base"]')?.content || '';
  const api = (path) => `${APP_BASE.replace(/\/$/,'')}/api/${path.replace(/^\//,'')}`;


  const $table = $('#admin-table');
  const $tbody = $('#admin-table tbody');
  const $empty = $('#admin-empty');
  const $err   = $('#admin-error');
  const $search= $('#search');
  const $count = $('#count');

  let allRows = [];
  let listLoading = false;
  let sortConfig = { key: 'id', dir: 'desc' }; // default: newest/highest id first

  function showErr(msg){ $err.removeClass('d-none').text(msg); }
  function clearErr(){ $err.addClass('d-none').text(''); }

  // --- helper to safely convert date to YYYY-MM-DD for <input type="date">
  function toISODateForInput(d) {
    if (!d) return '';
    // already ISO (YYYY-MM-DD or starts with it)
    if (/^\d{4}-\d{2}-\d{2}/.test(d)) return d.substring(0,10);

    // maybe DD/MM/YYYY or D/M/YYYY
    const m = d.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
    if (m) {
      const dd = m[1].padStart(2,'0');
      const mm = m[2].padStart(2,'0');
      const yyyy = m[3];
      return `${yyyy}-${mm}-${dd}`;
    }

    // last resort: let Date parse then format
    const dt = new Date(d);
    if (!isNaN(dt)) {
      const yyyy = dt.getFullYear();
      const mm = String(dt.getMonth()+1).padStart(2,'0');
      const dd = String(dt.getDate()).padStart(2,'0');
      return `${yyyy}-${mm}-${dd}`;
    }
    return '';
  }

  // --- utilities
  function calcAgeFromDob(dobStr){
    if(!dobStr) return '';
    const dob = new Date(dobStr + 'T00:00:00');
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const m = today.getMonth() - dob.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) age--;
    return age >= 0 && Number.isFinite(age) ? age : '';
  }

  function normalize(row, key){
    let v = row?.[key];
    if (v === undefined || v === null || v === '') return null;
    if (['id','age','total_score'].includes(key)) return Number(v);
    return v;
  }

  function sortRows(rows){
    const { key, dir } = sortConfig || {};
    if (!key) return rows;
    const mul = dir === 'desc' ? -1 : 1;
    const dateKeys = new Set(['submitted_at','dob']);

    return [...rows].sort((a,b) => {
      let va = normalize(a, key);
      let vb = normalize(b, key);

      // handle nulls last
      if (va === null && vb === null) return 0;
      if (va === null) return 1;
      if (vb === null) return -1;

      // numeric?
      if (typeof va === 'number' && typeof vb === 'number'){
        return (va - vb) * mul;
      }

      // dates?
      if (dateKeys.has(key)){
        const da = new Date(String(va));
        const db = new Date(String(vb));
        return (da - db) * mul;
      }

      // string compare
      return String(va).localeCompare(String(vb)) * mul;
    });
  }

  function filterRows(q){
    q = (q||'').trim().toLowerCase();
    if(!q) return allRows;
    return allRows.filter(r => {
      const name = `${r.first_name||''} ${r.surname||''}`.toLowerCase();
      return name.includes(q)
          || (String(r.submitted_at||'').toLowerCase().includes(q))
          || (String(r.dob||'').toLowerCase().includes(q));
    });
  }

  function updateSortIndicators(){
    const ths = $table.find('th.sortable');
    ths.each(function(){
      const $th = $(this);
      const key = $th.data('sort');
      const $ind = $th.find('.sort-ind');
      if (key === sortConfig.key){
        $ind.text(sortConfig.dir === 'asc' ? '▲' : '▼');
        $th.addClass('table-active');
      } else {
        $ind.text('');
        $th.removeClass('table-active');
      }
    });
  }

  function render(rows){
    $tbody.empty();
    if(!rows.length){
      $empty.removeClass('d-none');
      $count.text('0 records');
      return;
    }
    $empty.addClass('d-none');

    rows.forEach((r, idx) => {
      // Simple counter in the first column:
      const counter = idx + 1;

      $tbody.append(`
        <tr>
          <td title="DB ID: ${r.id ?? ''}">${counter}</td>
          <td>${r.submitted_at ?? ''}</td>
          <td>${r.first_name ?? ''}</td>
          <td>${r.surname ?? ''}</td>
          <td>${r.age ?? ''}</td>
          <td>${r.dob ?? ''}</td>
          <td>${r.total_score ?? ''}</td>
          <td style="white-space:nowrap">
            <button class="btn btn-sm btn-outline-primary me-2 btn-edit" data-id="${r.id}">Edit</button>
            <button class="btn btn-sm btn-outline-danger btn-del" data-id="${r.id}">Delete</button>
          </td>
        </tr>
      `);
    });
    $count.text(rows.length + ' record' + (rows.length===1?'':'s'));
  }

  function applyAll(){
    const filtered = filterRows($search.val());
    const sorted = sortRows(filtered);
    updateSortIndicators();
    render(sorted);
  }

async function load(){
  if (listLoading) return;
  listLoading = true;
  clearErr();
  try{
    const res  = await fetch(api('form-list.php'), { headers: { 'Accept':'application/json' }});
    const text = await res.text();
    let json; try { json = JSON.parse(text); } catch(e){
      showErr(`Failed to load (${res.status}): ${text.slice(0,200)}…`); return;
    }
    const ok = (json.ok === true) || (json.status === 'success');
    if(!ok){ showErr(json.message || 'Unexpected response.'); return; }

    const rows = json?.data?.rows ?? json?.data ?? json?.rows ?? [];
    allRows = Array.isArray(rows) ? rows : [];
    applyAll();
  }catch(ex){
    showErr('Network error: ' + ex.message);
  } finally {
    listLoading = false;
  }
}


// ----- Edit (robust to response shapes) -----
$(document).on('click', '.btn-edit', async function(){
  const id = $(this).data('id');

  if (id == null) {
    showErr('Missing record id on the Edit button.');
    return;
  }

  try{
    const res  = await fetch(api(`form-get.php?id=${encodeURIComponent(id)}`), {
      headers: { 'Accept': 'application/json' }
    });
    const text = await res.text();

    let json;
    try { json = JSON.parse(text); }
    catch(e){ showErr(`Fetch failed (${res.status}): ${text.slice(0,200)}…`); return; }

    // Basic success check (accept several conventions)
    const ok = (res.ok && (json.ok !== false)) || (json.status === 'success');
    if (!ok) { showErr(json.message || 'Record fetch failed.'); return; }

    // Accept various shapes: {data:{row}}, {data}, {row}, {rows:[0]}, or the object itself
    const r =
      json?.data?.row ??
      json?.data ??
      json?.row ??
      (Array.isArray(json?.rows) ? json.rows[0] : null) ??
      (json?.id ? json : null);

    if (!r || r.id == null) {
      console.warn('GET payload was:', json);
      showErr('Record not found or malformed response.');
      return;
    }

    const f = document.getElementById('editForm');
    // safer selectors (don’t rely on property names on form elem)
    f.querySelector('[name="id"]').value = r.id;
    f.querySelector('[name="first_name"]').value = r.first_name || r.firstName || r.FirstName || '';
    f.querySelector('[name="surname"]').value    = r.surname    || r.last_name  || r.lastName  || r.Surname || '';

    // DOB handling – normalize to YYYY-MM-DD for the date input
    const dobStr = r.dob || r.DOB || r.date_of_birth || '';
    const dobIso = toISODateForInput(dobStr);
    f.querySelector('[name="dob"]').value = dobIso;

    // Auto age preview from DOB
    f.querySelector('[name="age"]').value = calcAgeFromDob(dobIso);

    // Total score (read-only)
    f.querySelector('[name="total_score"]').value = r.total_score ?? r.totalScore ?? r.TotalScore ?? '';

    // Keep the live age update when DOB changes
    const dobInput = f.querySelector('[name="dob"]');
    const ageInput = f.querySelector('[name="age"]');
    dobInput.oninput = () => { ageInput.value = calcAgeFromDob(dobInput.value); };

    // Show modal
    const modalEl = document.getElementById('editModal');
    bootstrap.Modal.getOrCreateInstance(modalEl).show();

  }catch(ex){
    showErr('Fetch failed: ' + ex.message);
  }
});

  // ----- Save (Update) -----
 // ----- Save (Update) -----
$(document).on('submit', '#editForm', async function (e) {
  e.preventDefault();

  const fd = new FormData(this);
  const payload = {
    id: fd.get('id'),
    first_name: (fd.get('first_name') || '').trim(),
    surname: (fd.get('surname') || '').trim(),
    dob: fd.get('dob')
  };

  if (!payload.first_name || !payload.surname || !payload.dob) {
    showErr('Please fill First name, Surname, and DOB.');
    return;
  }

  try {
    const res = await fetch(api('form-update.php'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });

    const text = await res.text();
    let json;
    try { json = JSON.parse(text); }
    catch {
      showErr(`Update failed (${res.status}). Server said: ${text.slice(0,200)}…`);
      return;
    }

    // accept several success conventions
    const ok =
      (json.ok === true) ||
      (json.status && json.status.toLowerCase() === 'success') ||
      (json.rowsAffected > 0) ||
      (json.updated === true);

    if (!ok) {
      showErr(json.message || 'Update failed.');
      console.warn('Update response:', json);
      return;
    }

    // hide modal & reload table
    const modalEl = document.getElementById('editModal');
    bootstrap.Modal.getOrCreateInstance(modalEl).hide();

    await load(); // refresh list
  } catch (ex) {
    showErr('Update failed: ' + ex.message);
  }
});


  // ----- Delete -----
  $(document).on('click', '.btn-del', async function(){
    if(!confirm('Delete this record?')) return;
    const id = $(this).data('id');
    try{
      const res  = await fetch(api('form-delete.php'), {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ id })
      });
      const text = await res.text();
      let json; try { json = JSON.parse(text); } catch(e){
        showErr(`Delete failed (${res.status}): ${text.slice(0,200)}…`); return;
      }
      const ok = (json.ok === true) || (json.status === 'success');
      if(!ok){ showErr(json.message || 'Delete failed.'); return; }

      await load();
    }catch(ex){
      showErr('Delete failed: ' + ex.message);
    }
  });

  // ----- Search + Sort -----
  $search.on('input', applyAll);

  // click-to-sort on headers
  $table.on('click', 'th.sortable', function(){
    const key = $(this).data('sort');
    if (!key) return;
    if (sortConfig.key === key){
      sortConfig.dir = (sortConfig.dir === 'asc') ? 'desc' : 'asc';
    } else {
      sortConfig.key = key;
      sortConfig.dir = 'asc';
    }
    applyAll();
  });

  // initial load
  load();
})();

</script>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="editForm">
      <div class="modal-header">
        <h5 class="modal-title">Edit Submission</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body vstack gap-3">
        <div class="alert alert-info py-2">
          <strong>Note:</strong> Age and Total are computed automatically in the database.
        </div>

        <input type="hidden" name="id">

        <div>
          <label class="form-label">First name</label>
          <input type="text" class="form-control" name="first_name" required>
        </div>

        <div>
          <label class="form-label">Surname</label>
          <input type="text" class="form-control" name="surname" required>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">DOB</label>
            <input class="form-control" name="dob" type="date" required>
            <div class="form-text">Changing DOB will auto-recalculate Age.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Age <span class="badge bg-secondary">auto</span></label>
            <input class="form-control" name="age" type="number" min="0" disabled>
            <div class="form-text">Computed from DOB (not editable).</div>
          </div>
        </div>

        <div class="mt-2">
          <label class="form-label">Total score <span class="badge bg-secondary">auto</span></label>
          <input class="form-control" name="total_score" type="number" min="0" disabled>
          <div class="form-text">Sum of Q2–Q12 stored in DB (not editable).</div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save changes</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


</body>
</html>
