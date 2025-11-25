<?php
// api/pedidos_pendentes.php

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db_connect.php';

try {
    // 1. Consulta SQL para buscar os pedidos com o status 'Aguardando Pagamento'
    // Fazemos um JOIN com a tabela "User" para obter o nome do cliente.
    $sql = '
        SELECT 
            p.id,
            p.valor_total,
            p.token_retirada,
            u.nome as nome_cliente
        FROM 
            public.pedidos p
        LEFT JOIN 
            public."User" u ON p.cliente_id = u.id
        WHERE 
            p.status = \'Aguardando Pagamento\'::status_pedido
        ORDER BY
            p.data_pedido ASC
    ';

    $result = pg_query($conn, $sql);

    if (!$result) {
        throw new Exception(pg_last_error($conn));
    }

    // 2. Formata o resultado e envia como JSON
    $pedidos = pg_fetch_all($result);
    
    // Se não houver pedidos, devolve um array vazio
    echo json_encode($pedidos ?: []);

} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Ocorreu um erro no servidor.', 'details' => $e->getMessage()]);
}
?>  