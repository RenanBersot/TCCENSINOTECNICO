<?php
// api/logout_admin.php

// 1. Inicia a sessão para que possamos acessá-la.
// É essencial iniciar a sessão antes de poder destruí-la.
session_start();

// 2. Limpa todas as variáveis da sessão.
// Isso remove dados como $_SESSION['id_funcionario'].
$_SESSION = array();

// 3. Destrói a sessão.
// Isso remove o arquivo da sessão do servidor.
session_destroy();

// ...
// 4. Redireciona o usuário para a página de login.
header('Location: ../admin/index.html');
exit();
?>