<?php
// admin/etiquetas_qrcode.php (Versão Corrigida)

session_start();
if (!isset($_SESSION['id_funcionario'])) {
    header('Location: index.html');
    exit();
}
require_once('../api/db_connect.php');

$produtos = [];
try {
    $sql = 'SELECT id, nome, preco FROM public.produto ORDER BY nome ASC';
    $res = pg_query($conn, $sql);
    if ($res) {
        $produtos = pg_fetch_all($res);
    }
} catch (Exception $e) { /* Erro silencioso */ }

// URL Base (Mude para o seu ngrok antes de apresentar)
$baseUrl = "https://erika-overgreasy-alysa.ngrok-free.dev/ggmrr2";

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiquetas QR Code - QRShop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            body { background: white; }
            header, .no-print { display: none; }
            main { max-width: 100% !important; padding: 0 !important; margin: 0 !important; }
            .qr-grid { grid-template-columns: repeat(3, 1fr) !important; }
            .qr-card { page-break-inside: avoid; border: 1px dashed #999; box-shadow: none; }
        }
    </style>
</head>
<body class="bg-slate-100">

    <header class="bg-white shadow-sm no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex justify-between items-center">
            <h1 class="text-xl font-bold text-blue-600">QRShop<span class="font-normal text-gray-500"> • Painel</span></h1>
            <nav class="flex items-center gap-4">
                <a href="balcao.php" class="text-sm font-medium text-gray-500 hover:text-gray-700">Verificação de Token</a>
                <a href="pagamentos.php" class="text-sm font-medium text-gray-500 hover:text-gray-700">Pagamentos Pendentes</a>
                <a href="etiquetas_qrcode.php" class="text-sm font-medium text-blue-600 border-b-2 border-blue-600">Etiquetas QR Code</a>
                <a href="../api/logout_admin.php" class="text-sm text-gray-600 hover:text-red-500 transition">
                    Sair <i class="fas fa-right-from-bracket ml-1"></i>
                </a>
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 mt-6">
        <div class="flex justify-between items-center mb-4 no-print">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Etiquetas de QR Code</h2>
                <p class="text-gray-500 mt-1">Imprima esta página para colar os QR Codes nas prateleiras.</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print mr-2"></i>Imprimir Etiquetas
            </button>
        </div>
        
        <div class="qr-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php if (empty($produtos)): ?>
                <p>Nenhum produto encontrado.</p>
            <?php else: ?>
                <?php foreach ($produtos as $produto): ?>
                    <?php
                        // [A CORREÇÃO ESTÁ AQUI]
                        // Adicionámos &flow=fisico ao URL
                        $urlProduto = $baseUrl . "/produto.html?id=" . $produto['id'] . "&flow=fisico";
                        $urlProdutoCodificado = urlencode($urlProduto);
                        $urlQrCode = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . $urlProdutoCodificado;
                    ?>
                    
                    <div class="qr-card bg-white rounded-lg shadow-md p-4 text-center">
                        <img src="<?php echo $urlQrCode; ?>" alt="QR Code" class="w-48 h-48 mx-auto">
                        <h3 class="text-lg font-bold text-gray-900 mt-3"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                        <p class="text-base text-gray-600">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>
                        <p class="text-xs text-gray-400 mt-2 break-all"><?php echo htmlspecialchars($urlProduto); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>