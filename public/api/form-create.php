<?php

require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/json.php';
require_once __DIR__ . '/../../lib/validate.php'; // provides str_req/date_req etc.

// 1) Input (JSON first, fallback to POST)
$raw = file_get_contents('php://input');
$in  = json_decode($raw, true);
if (!is_array($in)) {
  $in = $_POST ?? [];
}

// 2) Required fields
$first = str_req($in, 'first_name');
$surn  = str_req($in, 'surname');
$dob   = date_req($in, 'dob'); // expect YYYY-MM-DD

if (!$first || !$surn || !$dob) {
  json_error('Missing first_name, surname or dob.', 400);
}

// 3) Read BPI items (q1..q12). If missing, default to 0 so the API is tolerant.
//    Range rules: q1 ∈ [0..100], q2..q12 ∈ [0..10]
$q = [];
for ($i = 1; $i <= 12; $i++) {
  $key = 'q' . $i;
  // allow missing -> default 0
  $val = isset($in[$key]) ? (int)$in[$key] : 0;
  $q[$i] = $val;
}

// Validate ranges (even when defaulted to 0)
if ($q[1] < 0 || $q[1] > 100) {
  json_error('q1 must be between 0 and 100.', 422);
}
for ($i = 2; $i <= 12; $i++) {
  if ($q[$i] < 0 || $q[$i] > 10) {
    json_error("q{$i} must be between 0 and 10.", 422);
  }
}

// 4) Call stored procedure
// Expected signature example:
// CREATE PROC dbo.spForm_Create
//   @FirstName nvarchar(100), @Surname nvarchar(100), @Dob date,
//   @Q1 int, @Q2 int, ... @Q12 int
$sql = '{CALL dbo.spForm_Create(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)}';
$params = [
  [$first, SQLSRV_PARAM_IN],
  [$surn,  SQLSRV_PARAM_IN],
  [$dob,   SQLSRV_PARAM_IN],
  [$q[1],  SQLSRV_PARAM_IN],
  [$q[2],  SQLSRV_PARAM_IN],
  [$q[3],  SQLSRV_PARAM_IN],
  [$q[4],  SQLSRV_PARAM_IN],
  [$q[5],  SQLSRV_PARAM_IN],
  [$q[6],  SQLSRV_PARAM_IN],
  [$q[7],  SQLSRV_PARAM_IN],
  [$q[8],  SQLSRV_PARAM_IN],
  [$q[9],  SQLSRV_PARAM_IN],
  [$q[10], SQLSRV_PARAM_IN],
  [$q[11], SQLSRV_PARAM_IN],
  [$q[12], SQLSRV_PARAM_IN],
];

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
  $e = sqlsrv_errors(SQLSRV_ERR_ERRORS);
  $msg = $e[0]['message'] ?? 'DB error on create.';
  json_error($msg, 500);
}

// If proc SELECTs the new id, fetch it; otherwise we still succeed
$newId = null;
if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
  // Common patterns: SELECT SCOPE_IDENTITY() AS new_id OR OUTPUT
  $newId = $row['new_id'] ?? $row['id'] ?? null;
}
sqlsrv_free_stmt($stmt);

json_ok(['id' => $newId, 'message' => 'Form created successfully.']);
