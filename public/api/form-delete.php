<?php
// public/api/form-delete.php
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/json.php';

$raw = file_get_contents('php://input');
$in  = json_decode($raw, true);
if (!is_array($in)) $in = $_POST ?? [];

$id = (int)($in['id'] ?? 0);
if ($id <= 0) json_error('Invalid id', 400);

$sql = "EXEC dbo.spForm_Delete @Id = ?";
$stmt = sqlsrv_query($conn, $sql, [[$id, SQLSRV_PARAM_IN]]);
if ($stmt === false) {
  $e = sqlsrv_errors(SQLSRV_ERR_ERRORS);
  json_error($e[0]['message'] ?? 'DB error on delete', 500);
}
sqlsrv_free_stmt($stmt);

json_ok(['message' => 'Deleted']);
