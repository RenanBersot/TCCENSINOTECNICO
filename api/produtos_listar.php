<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db_connect.php';

$categoriaId = isset($_GET['categoria_id']) ? trim($_GET['categoria_id']) : '';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

$where = [];
$params = [];
$idx = 1;

// Filtra por categoria (aceita uuid ou int) como texto
if ($categoriaId !== '' && strtolower($categoriaId) !== 'all') {
  $where[] = "p.categoria_id::text = $" . $idx;
  $params[] = $categoriaId;
  $idx++;
}

// Busca por nome/descrição
if ($q !== '') {
  $where[] = "(p.nome ILIKE $" . $idx . " OR p.descricao ILIKE $" . ($idx + 1) . ")";
  $params[] = '%' . $q . '%';
  $params[] = '%' . $q . '%';
  $idx += 2;
}

$whereSql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// DENTRO DE api/produtos_listar.php

$sql = "
  SELECT
    p.id, p.nome, p.descricao, p.preco, p.imagem, p.ficha_tecnica,
    c.nome AS categoria_nome
  FROM 
    produto p
  LEFT JOIN 
    categoria c ON c.id::text = p.categoria_id::text
  $whereSql
  ORDER BY 
    p.nome
";

$res = pg_query_params($conn, $sql, $params);
if (!$res) {
  http_response_code(500);
  echo json_encode(["error" => pg_last_error($conn)]);
  exit;
}

$rows = pg_fetch_all($res);
echo json_encode($rows ?: []);
