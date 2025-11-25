<?php
// api/verificar_token.php (Corrigido)
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db_connect.php'; 

$token = $_GET['token'] ?? '';

if (empty($token)) {
    http_response_code(400);
    echo json_encode(['error' => 'Token não fornecido.']);
    exit();
}

try {
    // [CORREÇÃO] Adicionámos "public." antes de "pedidos"
    $sql_pedido = "
        SELECT 
            p.id, p.data_pedido, u.nome as cliente_nome
        FROM 
            public.pedidos p
        LEFT JOIN 
            public.\"User\" u ON p.cliente_id = u.id
        WHERE 
            p.token_retirada = $1 AND p.status = 'Aguardando Retirada'::status_pedido
    ";

    $res_pedido = pg_query_params($conn, $sql_pedido, [$token]);

    if (!$res_pedido || pg_num_rows($res_pedido) === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Token inválido ou pedido já retirado.']);
        exit();
    }

    $pedido = pg_fetch_assoc($res_pedido);
    $pedido_id = $pedido['id'];

    // [CORREÇÃO] Adicionámos "public." antes de "pedido_itens" e "produto"
    $sql_itens = "
        SELECT 
            pi.quantidade,
            pr.nome 
        FROM 
            public.pedido_itens pi
        JOIN 
            public.produto pr ON pi.produto_id::text = pr.id::text
        WHERE 
            pi.pedido_id::text = $1
    ";

    $res_itens = pg_query_params($conn, $sql_itens, [$pedido_id]);
    $itens = pg_fetch_all($res_itens) ?: [];

    $resposta = [
        'status' => 'success',
        'pedido' => [
            'id' => $pedido_id,
            'cliente_nome' => $pedido['cliente_nome'] ?? 'Cliente não encontrado',
            'data_pedido' => $pedido['data_pedido'],
            'itens' => $itens
        ]
    ];

    echo json_encode($resposta);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ocorreu um erro no servidor.', 'details' => $e->getMessage()]);
}
?>