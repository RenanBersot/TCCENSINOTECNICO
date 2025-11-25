<?php
// api/stripe_config.php (Versão Corrigida e Robusta)

// Usamos __DIR__ para criar um caminho absoluto para a pasta 'vendor',
// garantindo que funciona em qualquer script que inclua este ficheiro.
$autoloaderPath = __DIR__ . '/../vendor/autoload.php';

// Verificação de segurança para garantir que o ficheiro existe
if (!file_exists($autoloaderPath)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Erro crítico: A biblioteca do Stripe (vendor/autoload.php) não foi encontrada.']);
    exit();
}

require_once($autoloaderPath);

// ATENÇÃO: Substitua pelas suas chaves de API do Stripe
/// ...
// Esta é a sua CHAVE SECRETA (sk_test_...)
// Em api/stripe_config.php
// ...
$stripeSecretKey = 'SUA_CHAVE_AQUI';

\Stripe\Stripe::setApiKey($stripeSecretKey);
?>