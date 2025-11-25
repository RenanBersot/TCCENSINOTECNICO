<?php
// api/db_connect.php (Versão Corrigida)

$host = "aws-0-sa-east-1.pooler.supabase.com";
$port = "5432";
$dbname = "postgres";
$user = "postgres.dzcxptxqauekqkbbebem";
$password = "ggmrr2025iserj";

$conn_string = "host=$host port=$port dbname=$dbname user=$user password=$password sslmode=require";
$conn = @pg_connect($conn_string);

// A linha do header FOI REMOVIDA

if (!$conn) {
  http_response_code(500);
  // É uma boa prática enviar o header de erro aqui, apenas no caso de falha.
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(["error" => "Falha na conexão com o banco."]);
  exit;
}
?>