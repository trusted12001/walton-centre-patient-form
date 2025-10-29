<?php
// public/api/form-list.php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/json.php';

/**
 * ---- JSON helper shims (compatible with your older helpers) ----
 * Handles: json_ok/json_bad_request/json_send and legacy json_error($msg, $statusOrDetails)
 */
if (!function_exists('json_write') && function_exists('json_ok')) {
  function json_write(array $p = []): void { json_ok($p); }
}
if (!function_exists('json_error')) {
  function json_error(string $message, $arg = null, array $extra = []): void {
    // Decide status & details from arguments (backward compatible)
    $status  = 400;
    $details = [];

    if (is_int($arg)) {
      $status = $arg;
      $details = $extra;
    } elseif (is_array($arg)) {
      $details = $arg;
    }

    if (function_exists('json_send')) {
      json_send($status, ['ok' => false, 'error' => $message, 'details' => $details]);
    } elseif (function_exists('json_bad_request')) {
      // Fallback: still try to reflect server errors properly
      if ($status !== 400) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        echo json_encode(['ok' => false, 'error' => $message, 'details' => $details]);
        exit;
      }
      json_bad_request($message, $details);
    } else {
      // Ultimate fallback
      header('Content-Type: application/json; charset=utf-8');
      http_response_code($status);
      echo json_encode(['ok' => false, 'error' => $message, 'details' => $details]);
    }
    exit;
  }
}

/**
 * ---- DB connection resolver ----
 * Works whether your lib exposes db_connect(), db_conn(), or a global $conn.
 */
function _resolve_conn() {
  if (function_exists('db_connect')) {
    $c = db_connect();
    if ($c) return $c;
  }
  if (function_exists('db_conn')) {
    $c = db_conn();
    if ($c) return $c;
  }
  // legacy/global style
  if (isset($GLOBALS['conn']) && is_resource($GLOBALS['conn'])) {
    return $GLOBALS['conn'];
  }
  return null;
}

try {
  $conn = _resolve_conn();
  if (!$conn) {
    $e = function_exists('sqlsrv_errors') ? (sqlsrv_errors(SQLSRV_ERR_ERRORS) ?: []) : [];
    json_error('Database connection failed', 500, ['sqlsrv' => $e]);
  }

  // Optional search (?q=) by name/date
  $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

  $tsql = "{CALL dbo.spForm_List()}";
  $stmt = sqlsrv_query($conn, $tsql);
  if ($stmt === false) {
    $e = sqlsrv_errors(SQLSRV_ERR_ERRORS) ?: [];
    json_error('Execution failed for spForm_List', 500, ['sqlsrv' => $e]);
  }

  $rows = [];
  while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    // Normalize values for JSON
    foreach ($r as $k => $v) {
      if ($v instanceof DateTimeInterface) {
        // show full timestamp for submitted_at; date-only for dob
        $r[$k] = ($k === 'submitted_at') ? $v->format('Y-m-d H:i:s') : $v->format('Y-m-d');
      } elseif (is_resource($v)) {
        $r[$k] = stream_get_contents($v);
      }
    }
    $rows[] = $r;
  }
  sqlsrv_free_stmt($stmt);

  // client-side filter (human-simple)
  if ($q !== '') {
    $qLower = mb_strtolower($q, 'UTF-8');
    $rows = array_values(array_filter($rows, function ($r) use ($qLower) {
      $hay = (($r['first_name'] ?? '') . ' ' . ($r['surname'] ?? '') . ' ' .
              ($r['dob'] ?? '') . ' ' . ($r['submitted_at'] ?? ''));
      return str_contains(mb_strtolower($hay, 'UTF-8'), $qLower);
    }));
  }

  // Consistent payload for your admin JS
  json_write([
    'ok'    => true,
    'count' => count($rows),
    'data'  => $rows,
  ]);

} catch (Throwable $ex) {
  $details = [];
  if (function_exists('sqlsrv_errors')) {
    $e = sqlsrv_errors(SQLSRV_ERR_ERRORS);
    if ($e) $details['sqlsrv'] = $e;
  }
  json_error($ex->getMessage(), 500, $details);
}
