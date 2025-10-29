<?php

require_once __DIR__ . '/../../lib/env.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/json.php';
require_once __DIR__ . '/../../lib/validate.php';

/**
 * Compatibility shims: support both old/new JSON helper names
 */
if (!function_exists('json_read') && function_exists('json_read_body')) {
  function json_read(): array { return json_read_body(); }
}
if (!function_exists('json_write') && function_exists('json_ok')) {
  function json_write(array $p = []): void { json_ok($p); }
}
if (!function_exists('json_error')) {
  function json_error(string $m, array $d = []): void {
    if (function_exists('json_bad_request')) json_bad_request($m, $d);
    else {
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['ok' => false, 'error' => $m, 'details' => $d]);
    }
    exit;
  }
}

// /** db_connect shim if your lib/db.php exposes db_conn instead. */
// if (!function_exists('db_connect') && function_exists('db_conn')) {
//   function db_connect() { return db_conn(); }
// }

/** -------- Headers & Method Gate (CORS-friendly) -------- */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'OPTIONS') {
  http_response_code(204); // Preflight OK
  exit;
}
if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
  http_response_code(405);
  echo json_encode([
    'ok' => false,
    'error' => 'Method not allowed. Use POST, PUT, or PATCH.',
    'details' => ['received' => $method]
  ]);
  exit;
}

/** -------- Read Input -------- */
try {
  $in = [];
  // Prefer JSON; fall back to form data
  $raw = file_get_contents('php://input') ?: '';
  if ($raw !== '') {
    $json = json_decode($raw, true);
    if (is_array($json)) $in = $json;
  }
  if (!$in) {
    // fallback to helpers if available
    if (function_exists('json_read')) $in = json_read();
  }
  if (!$in) {
    // ultimate fallback
    $in = $_POST;
  }
  if (!is_array($in) || !$in) {
    json_error('Empty or invalid request body.');
  }

  /** -------- Validate Fields -------- */
  // id (required)
  if (function_exists('require_int_id')) {
    try {
      $id = require_int_id($in['id'] ?? null);
    } catch (Throwable $e) {
      json_error('Missing or invalid "id"');
    }
  } else {
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) json_error('Missing or invalid "id"');
  }

  // first_name / surname (optional; null means "leave unchanged" → COALESCE in SP)
  if (function_exists('normalize_str')) {
    $first = normalize_str($in['first_name'] ?? null);
    $sur   = normalize_str($in['surname'] ?? null);
  } else {
    $first = isset($in['first_name']) ? trim((string)$in['first_name']) : null;
    $first = ($first === '') ? null : $first;
    $sur   = isset($in['surname']) ? trim((string)$in['surname']) : null;
    $sur   = ($sur === '') ? null : $sur;
  }

  // dob (optional; accept null/empty, or 'YYYY-MM-DD'; optionally flexible)
  $dobDt = null; // DateTime|null
  if (array_key_exists('dob', $in)) {
    $dobRaw = $in['dob'];
    if (function_exists('parse_flexible_date')) {
      try {
        $dobDt = parse_flexible_date($dobRaw); // may return null or DateTime
      } catch (Throwable $e) {
        json_error('Invalid date format for "dob"', ['dob' => $dobRaw]);
      }
    } else {
      // Legacy: accept only 'Y-m-d' strictly if provided
      $dobRaw = is_string($dobRaw) ? trim($dobRaw) : '';
      if ($dobRaw !== '') {
        $d = date_create_from_format('Y-m-d', $dobRaw);
        $errs = DateTime::getLastErrors();
        if ($d && !$errs['warning_count'] && !$errs['error_count']) {
          $dobDt = $d->setTime(0, 0, 0);
        } else {
          json_error('Invalid date format for "dob" (expected YYYY-MM-DD)', ['dob' => $dobRaw]);
        }
      }
    }
  }

  /** -------- DB Call: spForm_Update -------- */
  $conn = db_connect();

  // {CALL dbo.spForm_Update(@Id, @FirstName, @Surname, @DOB)}
  $tsql = "{CALL dbo.spForm_Update(?, ?, ?, ?)}";

  // NOTE: Allow NULL for NVARCHAR params by passing PHP null. SQLSRV types:
  // - INT param: just value + SQLSRV_PARAM_IN
  // - NVARCHAR(n): SQLSRV_SQLTYPE_NVARCHAR(n)
  // - DATE: SQLSRV_SQLTYPE_DATE, value can be DateTime|null
  $params = [
    [&$id,    SQLSRV_PARAM_IN],
    [$first,  SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_NVARCHAR(100)],
    [$sur,    SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_NVARCHAR(100)],
    [$dobDt,  SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_DATE],
  ];

  $stmt = sqlsrv_prepare($conn, $tsql, $params);
  if (!$stmt) {
    $e = sqlsrv_errors(SQLSRV_ERR_ERRORS) ?: [];
    json_error('Prepare failed for spForm_Update', ['sqlsrv' => $e]);
  }

  if (!sqlsrv_execute($stmt)) {
    $e = sqlsrv_errors(SQLSRV_ERR_ERRORS) ?: [];
    json_error('Execution failed for spForm_Update', ['sqlsrv' => $e]);
  }

  // If SP SELECTs an updated row, try to read it; else fetch via spForm_Get
  $row = @sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

  if (!$row) {
    $getSql = "{CALL dbo.spForm_Get(?)}";
    $getParams = [[&$id, SQLSRV_PARAM_IN]];
    $getStmt = sqlsrv_query($conn, $getSql, $getParams);
    if ($getStmt === false) {
      $e = sqlsrv_errors(SQLSRV_ERR_ERRORS) ?: [];
      json_error('Update succeeded but fetch failed (spForm_Get)', ['sqlsrv' => $e]);
    }
    $row = sqlsrv_fetch_array($getStmt, SQLSRV_FETCH_ASSOC) ?: [];
    sqlsrv_free_stmt($getStmt);
  }

  // Shape consistent response
  $payload = [
    'ok'      => true,
    'message' => ($row['message'] ?? 'Record updated successfully'),
    'data'    => $row,
  ];
  if (array_key_exists('age', $row))         $payload['age'] = $row['age'];
  if (array_key_exists('total_score', $row)) $payload['total_score'] = $row['total_score'];

  sqlsrv_free_stmt($stmt);
  // (optional) sqlsrv_close($conn);

  json_write($payload);

} catch (Throwable $ex) {
  $details = [];
  if (function_exists('sqlsrv_errors')) {
    $e = sqlsrv_errors(SQLSRV_ERR_ERRORS);
    if ($e) $details['sqlsrv'] = $e;
  }
  json_error($ex->getMessage(), $details);
}
