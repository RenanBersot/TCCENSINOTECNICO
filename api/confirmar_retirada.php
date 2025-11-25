<?php
// api/confirmar_retirada.php (Corrigido)
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db_connect.php';

$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);
$token = $data['token'] ?? '';

if (empty($token)) {
    http_response_code(400);
    echo json_encode(['error' => 'Token não fornecido.']);
    exit();
}

try {
    // [CORREÇÃO] Adicionámos "public." antes de "pedidos"
    $sql = "
        UPDATE public.pedidos 
        SET status = 'Concluído'::status_pedido 
        WHERE token_retirada = $1 AND status = 'Aguardando Retirada'::status_pedido
        RETURNING id
    ";
    
    $res = pg_query_params($conn, $sql, [$token]);

    if ($res && pg_num_rows($res) > 0) {
        echo json_encode(['message' => 'Retirada confirmada com sucesso!']);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Token inválido ou pedido já retirado.']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ocorreu um erro no servidor.', 'details' => $e->getMessage()]);
}
?>