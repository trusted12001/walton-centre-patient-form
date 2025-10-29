<?php
// lib/db.php
require_once __DIR__ . '/env.php';

// Support either key naming (DB_DATABASE/DB_USERNAME) or old (DB_NAME/DB_USER)
$server   = $ENV['DB_SERVER']   ?? 'localhost,1433';
$database = $ENV['DB_DATABASE'] ?? ($ENV['DB_NAME']   ?? 'WaltonNeuromodDB');
$user     = $ENV['DB_USERNAME'] ?? ($ENV['DB_USER']   ?? '');
$pass     = $ENV['DB_PASSWORD'] ?? ($ENV['DB_PASS']   ?? '');

$connectionInfo = [
  'Database'               => $database,
  'CharacterSet'           => 'UTF-8',
  'TrustServerCertificate' => true,    // avoid TLS trust issues on dev
  //'LoginTimeout'         => 5,
];

// Use SQL Auth only if BOTH user & pass are provided
if ($user !== '' && $pass !== '') {
  $connectionInfo['UID'] = $user;
  $connectionInfo['PWD'] = $pass;
  // NOTE: If using SQL Auth, ensure the login exists in SQL Server
  // and is mapped to WaltonNeuromodDB
}

$conn = @sqlsrv_connect($server, $connectionInfo);

if ($conn === false) {
  $errors = sqlsrv_errors(SQLSRV_ERR_ERRORS);
  $msg = 'DB connection failed.';
  if ($errors && isset($errors[0]['message'])) {
    $msg .= ' ' . $errors[0]['message'];
  }
  http_response_code(500);
  header('Content-Type: text/plain; charset=utf-8');
  die($msg);
}


