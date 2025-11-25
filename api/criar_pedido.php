<?php
// api/criar_pedido.php (Versão Otimizada)
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db_connect.php';

$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

// Validação dos dados essenciais
if (!isset($data['cliente_id']) || !isset($data['itens']) || empty($data['itens'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados da encomenda incompletos.']);
    exit;
}

// ... (todo o código para extrair variáveis, calcular total e gerar token continua igual)

try {
    // Consulta SQL simplificada, pois agora o cliente_id é um UUID válido
    $sql_pedido = "
        INSERT INTO pedidos (cliente_id, valor_total, token_retirada, endereco_entrega, forma_pagamento, tipo_entrega, status) 
        VALUES ($1, $2, $3, $4, $5, $6, $7::status_pedido) RETURNING id
    ";
    $params_pedido = [
        $data['cliente_id'], 
        $valor_total, 
        $token_retirada,
        $data['endereco_entrega'] ?? null,
        $data['forma_pagamento'] ?? null,
        $data['tipo_entrega'] ?? 'retirada',
        $data['status'] ?? 'Aguardando Retirada'
    ];
    
    $res_pedido = pg_query_params($conn, $sql_pedido, $params_pedido);
    if(!$res_pedido) throw new Exception(pg_last_error($conn));

    // ... (o resto do script, com a inserção de itens e a resposta de sucesso, continua igual)

} catch (Exception $e) {
    // ... (bloco catch sem alterações)
}
?>