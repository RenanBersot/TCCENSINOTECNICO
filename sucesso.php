<?php
// sucesso.php (Corrigido com public.pedidos)

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once('api/stripe_config.php');
require_once('api/db_connect.php');

$session_id = $_GET['session_id'] ?? null;
$status_final = "erro";
$mensagem_final = "Ocorreu um erro: ID da sessão de pagamento não encontrado.";
$token_retirada = null;

if ($session_id) {
    try {
        $session = \Stripe\Checkout\Session::retrieve($session_id);

        if ($session->payment_status == 'paid') {
            
            $cliente_id = $session->metadata->cliente_id ?? null;
            $tipo_compra = $session->metadata->tipo_compra ?? 'online';
            
            if (empty($cliente_id)) {
                $metadata_json = json_encode($session->metadata, JSON_PRETTY_PRINT);
                throw new Exception("Falha ao ler os metadados (cliente_id) da sessão do Stripe. Metadados recebidos: " . $metadata_json);
            }

            $valor_total = $session->amount_total / 100;
            $forma_pagamento = $session->payment_method_types[0] ?? 'stripe';
            
            if ($tipo_compra === 'fisica') {
                $tipo_entrega = 'retirada';
                $status_encomenda = 'Aguardando Retirada';
                $token_retirada = gerarToken();
                $mensagem_final = "A sua encomenda foi criada! Apresente o token abaixo para retirar o produto.";
            } else {
                $tipo_entrega = 'domicilio';
                $status_encomenda = 'Processando';
                $token_retirada = null;
                $mensagem_final = "Obrigado! A sua encomenda está a ser processada para envio.";
            }

            // [CORREÇÃO] Adicionámos "public." antes de "pedidos"
            $sql = "INSERT INTO public.pedidos (cliente_id, valor_total, token_retirada, forma_pagamento, tipo_entrega, status) VALUES ($1, $2, $3, $4, $5, $6::status_pedido) RETURNING id";
            $params = [$cliente_id, $valor_total, $token_retirada, $forma_pagamento, $tipo_entrega, $status_encomenda];
            $res = pg_query_params($conn, $sql, $params);

            if ($res && pg_num_rows($res) > 0) {
                $status_final = "sucesso";
            } else {
                $mensagem_final = "Pagamento aprovado, mas houve um erro ao guardar a encomenda. Contacte o suporte.";
            }
        }
    } catch(Exception $e) {
        $mensagem_final = "Ocorreu um erro de processamento: " . $e->getMessage();
    }
}

function gerarToken($length = 6) { 
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $token = '';
    for ($i = 0; $i < $length; $i++) { $token .= $chars[rand(0, strlen($chars) - 1)]; }
    return $token;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <title>Status da Compra - QRShop</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <header class="bg-white shadow-sm">
        <div class="container mx-auto px-4 py-3 flex items-center justify-between">
            <a href="loja.html" class="text-xl font-extrabold tracking-tight text-indigo-600">QRShop</a>
            <div>
                <a href="conta.html" class="btn btn-outline">Minha Conta</a>
            </div>
        </div>
    </header>
    <main class="container mx-auto px-4 py-8 md:py-16">
        <div class="text-center bg-white p-8 md:p-12 rounded-lg shadow-lg max-w-2xl mx-auto">
            <?php if ($status_final === 'sucesso'): ?>
                <i class="fas fa-check-circle text-6xl text-green-500 mb-4"></i>
                <h1 class="text-3xl font-bold text-gray-800">Pagamento Aprovado!</h1>
                <p class="text-gray-600 mt-2 text-lg"><?php echo htmlspecialchars($mensagem_final); ?></p>
                <?php if ($token_retirada): ?>
                    <div class="mt-6">
                        <p class="font-semibold text-gray-700">O seu token de retirada é:</p>
                        <div class="mt-2 text-3xl font-bold bg-gray-100 border border-gray-200 p-4 rounded-lg inline-block tracking-widest text-gray-900">
                            <?php echo htmlspecialchars($token_retirada); ?>
                        </div>
                        <p class="text-sm text-gray-500 mt-2">Apresente este código no balcão da loja.</p>
                    </div>
                <?php endif; ?>
                <div class="mt-8 border-t pt-6 text-left">
                    <h3 class="font-semibold text-gray-700">Garantia e Pedidos</h3>
                    <p class="text-sm text-gray-600 mt-2">
                        A sua compra está protegida. A garantia para os seus produtos começa a partir de hoje.
                        Você pode ver todos os detalhes do seu pedido, acompanhar o envio (se aplicável) e gerir as suas garantias na sua área de cliente.
                    </p>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="conta.html" class="btn btn-primary btn-lg w-full sm:w-auto">
                        <i class="fas fa-receipt mr-2"></i>
                        Ver Meus Pedidos
                    </a>
                    <a href="loja.html" class="btn btn-outline btn-lg w-full sm:w-auto">
                        Continuar a Comprar
                    </a>
                </div>
            <?php else: ?>
                <i class="fas fa-times-circle text-6xl text-red-500 mb-4"></i>
                <h1 class="text-3xl font-bold text-red-500">Ocorreu um Erro</h1>
                <p class="text-gray-600 mt-2 text-lg"><?php echo htmlspecialchars($mensagem_final); ?></p>
                <a href="checkout.html" class="mt-8 block btn btn-primary btn-lg">Tentar Pagamento Novamente</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>