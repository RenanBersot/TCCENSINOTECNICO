<?php
// api/criar_sessao_pagamento.php (Versão Final para XAMPP/localhost)

require_once('stripe_config.php');
header('Content-Type: application/json; charset=utf-8');

// 1. Recebe os dados
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

$itens_carrinho = $data['itens'] ?? [];
$cliente_id = $data['cliente_id'] ?? null;
$tipo_compra = $data['tipo_compra'] ?? 'online';

if (empty($itens_carrinho) || empty($cliente_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados do pedido incompletos (cliente_id ou itens em falta).']);
    exit();
}

// 2. Formata os itens
$line_items = [];
foreach ($itens_carrinho as $item) {
    $product_data = [ 'name' => $item['nome'] ];
    if (!empty($item['imagem'])) {
        $product_data['images'] = [$item['imagem']];
    }
    $line_items[] = [
        'price_data' => [
            'currency' => 'brl',
            'product_data' => $product_data,
            'unit_amount' => (int)(round($item['preco'], 2) * 100),
        ],
        'quantity' => $item['qtd'],
    ];
}

// 3. Define os URLs para localhost
$domain = 'https://erika-overgreasy-alysa.ngrok-free.dev/ggmrr2'; 

try {
    $checkout_session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'line_items' => $line_items,
        'mode' => 'payment',
        
        // 4. [A CORREÇÃO] Guarda o cliente_id e o tipo_compra
        'metadata' => [
            'cliente_id' => (string)$cliente_id,
            'tipo_compra' => (string)$tipo_compra
        ],
        
        // 5. [A CORREÇÃO] Usa os URLs do localhost
        'success_url' => $domain . '/sucesso.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $domain . '/cancelar.php',
    ]);

    echo json_encode(['id' => $checkout_session->id]);

} catch (\Stripe\Exception\ApiErrorException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro de API do Stripe: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>