<?php
// PARTE 1: O "Portão" de Segurança
session_start();

// Se não existir uma sessão de funcionário ativa, redireciona para o login
if (!isset($_SESSION['id_funcionario'])) {
    header('Location: index.html'); // <-- CORRIGIDO
    exit();
}
// Pega o nome para consistência, embora não seja usado aqui
$nome_funcionario = $_SESSION['nome_funcionario'] ?? 'Funcionário';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamentos Pendentes - QRShop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100">

    <header class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex justify-between items-center">
            <h1 class="text-xl font-bold text-blue-600">QRShop<span class="font-normal text-gray-500"> • Painel</span></h1>
            <nav class="flex items-center gap-4">
            <a href="balcao.php" class="text-sm font-medium text-gray-500 hover:text-gray-700">Verificação de Token</a>
            <a href="pagamentos.php" class="text-sm font-medium text-blue-600 border-b-2 border-blue-600">Pagamentos Pendentes</a>
            <a href="etiquetas_qrcode.php" class="text-sm font-medium text-gray-500 hover:text-gray-700">Etiquetas QR Code</a>
            <a href="../api/logout_admin.php" class="text-sm text-gray-600 hover:text-red-500 transition">
        Sair <i class="fas fa-right-from-bracket ml-1"></i>
    </a>
</nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 mt-6">
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b">
                <h2 class="text-2xl font-bold text-gray-800">Gestão de Pagamentos Pendentes</h2>
                <p class="text-gray-500 mt-1">Confirme os pagamentos via Pix para liberar os pedidos para retirada.</p>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID do Pedido</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor Total</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Token</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ação</th>
                        </tr>
                    </thead>
                    <tbody id="pending-payments-table">
                        </tbody>
                </table>
            </div>
        </div>
    </main>

<script src="../assets/js/api.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tableBody = document.getElementById('pending-payments-table');
        const fmt = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

        async function carregarPedidos() {
            try {
                const pedidos = await window.api.getJSON('../api/pedidos_pendentes.php');
                if (pedidos.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-gray-500">Nenhum pagamento pendente encontrado.</td></tr>';
                    return;
                }
                
                tableBody.innerHTML = pedidos.map(p => `
                    <tr id="pedido-${p.id}" class="hover:bg-gray-50">
                        <td class="py-4 px-6 text-sm text-gray-700">${p.id.substring(0, 8)}...</td>
                        <td class="py-4 px-6 text-sm text-gray-700">${p.nome_cliente || 'N/A'}</td>
                        <td class="py-4 px-6 text-sm text-gray-700">${fmt.format(p.valor_total)}</td>
                        <td class="py-4 px-6 text-sm text-gray-700 font-mono">${p.token_retirada || 'N/A'}</td>
                        <td class="py-4 px-6 text-sm">
                            <button data-confirm-payment="${p.id}" class="btn btn-primary btn-xs">
                                <i class="fas fa-check"></i> Confirmar
                            </button>
                        </td>
                    </tr>
                `).join('');

            } catch (error) {
                console.error("Erro ao carregar pedidos:", error);
                tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-red-500">Erro ao carregar pedidos.</td></tr>';
            }
        }
        
        tableBody.addEventListener('click', async (e) => {
            const confirmButton = e.target.closest('[data-confirm-payment]');
            if (confirmButton) {
                const pedidoId = confirmButton.dataset.confirmPayment;
                
                if (confirm(`Deseja confirmar o pagamento para o pedido ${pedidoId.substring(0,8)}...?`)) {
                    try {
                        const data = await window.api.postJSON('../api/confirmar_pagamento.php', { pedido_id: pedidoId });
                        alert(data.message);
                        carregarPedidos(); // Recarrega a lista
                    } catch (error) {
                        console.error("Erro ao confirmar pagamento:", error);
                        alert("Não foi possível confirmar o pagamento.");
                    }
                }
            }
        });

        carregarPedidos();
    });
</script>
</body>
</html>