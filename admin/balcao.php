<?php
// PARTE 1: O "Portão" de Segurança
session_start();

// Se não existir uma sessão de funcionário ativa, redireciona para o login
if (!isset($_SESSION['id_funcionario'])) {
    // Aponta para o novo 'index.html' de login
    header('Location: index.html'); 
    exit();
}

// Pega o nome do funcionário da sessão
$nome_funcionario = $_SESSION['nome_funcionario'] ?? 'Funcionário';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel de Verificação - QRShop</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100">

<header class="bg-white shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex justify-between items-center">
        <h1 class="text-xl font-bold text-blue-600">QRShop<span class="font-normal text-gray-500"> • Painel</span></h1>
        <nav class="flex items-center gap-4">
            <a href="balcao.php" class="text-sm font-medium text-blue-600 border-b-2 border-blue-600">Verificação de Token</a>
            <a href="pagamentos.php" class="text-sm font-medium text-gray-500 hover:text-gray-700">Pagamentos Pendentes</a>
            <a href="etiquetas_qrcode.php" class="text-sm font-medium text-gray-500 hover:text-gray-700">Etiquetas QR Code</a>
            <a href="../api/logout_admin.php" class="text-sm text-gray-600 hover:text-red-500 transition">
        Sair <i class="fas fa-right-from-bracket ml-1"></i>
    </a>
</nav>
    </div>
</header>

<main class="max-w-4xl mx-auto p-4 mt-6">
    <div class="bg-white rounded-lg shadow-md p-6">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Verificação de Pedidos</h2>
        <p class="text-gray-500">Olá, <?php echo htmlspecialchars($nome_funcionario); ?>! Digite o token de retirada do cliente abaixo.</p>
    </div>

    <form id="tokenForm" class="flex items-center gap-2 mb-4">
        <div class="relative flex-grow">
        <i class="fas fa-ticket absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input 
            type="text" 
            id="tokenInput"
            placeholder="Ex: ABC123"
            required
            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-lg font-mono tracking-widest uppercase focus:outline-none focus:border-blue-500">
        </div>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg text-lg">
        <i class="fas fa-search mr-2"></i>Verificar
        </button>
    </form>

    <div id="resultContainer" class="mt-6 border-t pt-6">
        <div class="text-center text-gray-500">
        <i class="fas fa-clock text-3xl mb-2"></i>
        <p>Aguardando a inserção de um token...</p>
        </div>
    </div>
    </div>
</main>

<template id="successTemplate">
    <div class="fade-in">
    <div class="flex justify-between items-center mb-4">
        <div>
        <h3 class="text-xl font-bold text-green-600"><i class="fas fa-check-circle mr-2"></i>Pedido Válido</h3>
        <p class="text-sm text-gray-500">Pedido <strong data-order-id>#...</strong></p>
        </div>
        
        <button data-confirm-btn class="btn btn-primary bg-green-600 hover:bg-green-700">
        <i class="fas fa-box-open mr-2"></i>Confirmar Retirada
        </button>

    </div>
    <div class="bg-gray-50 rounded-lg border p-4">
        <p class="mb-2"><strong>Cliente:</strong> <span data-customer-name></span></p>
        <p><strong>Itens do Pedido:</strong></p>
        <ul data-item-list class="list-disc list-inside mt-1 space-y-1">
        </ul>
    </div>
    </div>
</template>

<template id="errorTemplate">
    <div class="fade-in text-center text-red-600">
        <i class="fas fa-times-circle text-3xl mb-2"></i>
        <p class="font-bold" data-error-message>Token inválido ou pedido já retirado.</p>
    </div>
</template>
    
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tokenForm = document.getElementById('tokenForm');
        const tokenInput = document.getElementById('tokenInput');
        const resultContainer = document.getElementById('resultContainer');
        const successTemplate = document.getElementById('successTemplate');
        const errorTemplate = document.getElementById('errorTemplate');

        if (!tokenForm) {
            console.error("ERRO CRÍTICO: Elemento #tokenForm não encontrado.");
            return;
        }

        tokenInput.addEventListener('input', () => {
            tokenInput.value = tokenInput.value.toUpperCase();
        });

        tokenForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const token = tokenInput.value.trim();
            if (!token) return;

            resultContainer.innerHTML = `<p class="text-center text-gray-500">Buscando informações do token...</p>`;

            try {
                // Chama a API para verificar o token
                const response = await fetch(`../api/verificar_token.php?token=${token}`);
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'Erro desconhecido');
                }
                
                displaySuccess(data.pedido);

            } catch (error) {
                console.error('Erro ao verificar token:', error);
                displayError({ message: error.message });
            }
        });

        function displaySuccess(pedido) {
            const clone = successTemplate.content.cloneNode(true);
            clone.querySelector('[data-order-id]').textContent = `#${pedido.id.substring(0, 8)}...`;
            clone.querySelector('[data-customer-name]').textContent = pedido.cliente_nome || 'N/A';
            
            const itemList = clone.querySelector('[data-item-list]');
            itemList.innerHTML = '';
            
            if (pedido.itens && Array.isArray(pedido.itens) && pedido.itens.length > 0) {
                pedido.itens.forEach(item => {
                    const li = document.createElement('li');
                    li.textContent = `${item.quantidade}x ${item.nome}`;
                    itemList.appendChild(li);
                });
            } else {
                itemList.innerHTML = '<li>Nenhum item encontrado para este pedido.</li>';
            }

            resultContainer.innerHTML = '';
            resultContainer.appendChild(clone);
        }

        function displayError(error) {
            const clone = errorTemplate.content.cloneNode(true);
            clone.querySelector('[data-error-message]').textContent = error.message;
            resultContainer.innerHTML = '';
            resultContainer.appendChild(clone);
        }

        // Lógica para o botão "Confirmar Retirada"
        resultContainer.addEventListener('click', async (e) => {
            const confirmButton = e.target.closest('[data-confirm-btn]');
            if (confirmButton) {
                const token = tokenInput.value.trim();
                
                if (confirm(`Deseja realmente confirmar a retirada para o token ${token}?`)) {
                    try {
                        // Desativa o botão para evitar clique duplo
                        confirmButton.disabled = true;
                        confirmButton.textContent = 'Confirmando...';

                        // Chama a API para confirmar a retirada
                        const response = await fetch('../api/confirmar_retirada.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ token: token })
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            throw new Error(data.error || 'Erro desconhecido');
                        }

                        // Mostra a mensagem final de sucesso
                        resultContainer.innerHTML = `<div class="text-center text-green-600 font-bold p-4">
                            <i class="fas fa-check-circle text-3xl mb-2"></i>
                            <p>${data.message}</p>
                        </div>`;
                        tokenInput.value = ''; // Limpa o campo do token

                    } catch (error) {
                        console.error('Erro ao confirmar retirada:', error);
                        alert(`Falha ao confirmar retirada: ${error.message}`);
                        // Reativa o botão em caso de erro
                        confirmButton.disabled = false;
                        confirmButton.innerHTML = '<i class="fas fa-box-open mr-2"></i>Confirmar Retirada';
                    }
                }
            }
        });
    });
</script>
</body>
</html>