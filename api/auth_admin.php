<?php
// Habilita a exibição de todos os erros
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require __DIR__ . '/db_connect.php';



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Acesso inválido.');
}

$email = $_POST['email'] ?? '';
$senha = $_POST['password'] ?? '';

if (empty($email) || empty($senha)) {
    header('Location: ../admin/login.html?error=campos_vazios');
    exit();
}

$sql = "SELECT id, nome, senha_hash FROM funcionarios WHERE email = $1";
$res = pg_query_params($conn, $sql, [$email]);



if ($res && pg_num_rows($res) === 1) {
    $funcionario = pg_fetch_assoc($res);
    $senha_hash_db = $funcionario['senha_hash'];

    if (password_verify($senha, $senha_hash_db)) {
        // SENHA CORRETA!
        $_SESSION['id_funcionario'] = $funcionario['id'];
        $_SESSION['nome_funcionario'] = $funcionario['nome'];
        
        header('Location: ../admin/balcao.php');
        exit();
    }
}

// Se chegou até aqui, algo deu errado
header('Location: ../admin/index.html?error=credenciais_invalidas');
exit();
?>