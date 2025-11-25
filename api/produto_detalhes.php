<?php
// api/produto_detalhes.php (Versão Limpa)

ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db_connect.php';

// 1. Pega o ID do produto
$produto_id = trim($_GET['id'] ?? '');

// 2. Validação
if (empty($produto_id)) {
    http_response_code(400); 
    echo json_encode(['error' => 'ID do produto não fornecido.']);
    exit();
}

try {
    // 3. Monta a consulta SQL
    $sql = "
        SELECT
            p.id, p.nome, p.descricao, p.preco, p.imagem, p.ficha_tecnica,
            c.nome AS categoria_nome
        FROM produto p
        LEFT JOIN categoria c ON p.categoria_id::text = c.id::text
        WHERE p.id::text = $1
    ";
    
    $res = pg_query_params($conn, $sql, [$produto_id]);

    // 4. Verifica o resultado
if ($res && pg_num_rows($res) === 1) {
        $produto = pg_fetch_assoc($res);
        echo json_encode($produto);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Produto não encontrado.']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ocorreu um erro no servidor.', 'details' => $e->getMessage()]);
}
?>