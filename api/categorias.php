<?php
// api/categorias.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connect.php';

$sql = "SELECT id, nome FROM categoria ORDER BY nome";
$result = pg_query($conn, $sql);

if ($result === false) {
  echo json_encode(["error" => pg_last_error($conn)]);
  exit;
}

$rows = pg_fetch_all($result);
echo json_encode($rows ? $rows : []);
?>