<?php
// public/api/form-get.php
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/json.php';

// id via query string: /api/form-get.php?id=123
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  json_error('Invalid id', 400);
}

// If your proc signature differs, adjust the EXEC line.
$sql = "EXEC dbo.spForm_Get @Id = ?";
$stmt = sqlsrv_query($conn, $sql, [[$id, SQLSRV_PARAM_IN]]);
if ($stmt === false) {
  $e = sqlsrv_errors(SQLSRV_ERR_ERRORS);
  json_error($e[0]['message'] ?? 'DB error', 500);
}

$row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$row) json_error('Not found', 404);

// Normalise SQLSRV DateTime objects
foreach (['dob','submitted_at'] as $k) {
  if (!empty($row[$k]) && $row[$k] instanceof DateTime) {
    $row[$k] = $row[$k]->format($k==='dob' ? 'Y-m-d' : 'Y-m-d H:i:s');
  }
}

json_ok($row);
