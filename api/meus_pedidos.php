<?php
// api/meus_pedidos.php (Corrigido)

ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db_connect.php';

$cliente_id = $_GET['cliente_id'] ?? null;

if (empty($cliente_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'ID do cliente não fornecido.']);
    exit();
}

try {
    // [CORREÇÃO] Adicionámos "public." antes de "pedidos"
    $sql = "
        SELECT 
            id, data_pedido, valor_total, status, tipo_entrega, token_retirada
        FROM 
            public.pedidos 
        WHERE 
            cliente_id = $1 
        ORDER BY 
            data_pedido DESC
    ";

    $res = pg_query_params($conn, $sql, [$cliente_id]);
    if (!$res) throw new Exception(pg_last_error($conn));

    $pedidos = pg_fetch_all($res);
    echo json_encode($pedidos ?: []);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ocorreu um erro no servidor.', 'details' => $e->getMessage()]);
}
?>