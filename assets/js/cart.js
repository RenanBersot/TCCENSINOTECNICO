// assets/js/cart.js (versão completa e corrigida)
(function () {
  document.addEventListener('DOMContentLoaded', () => {
    const STORAGE_KEY = 'qrshop_cart';
    const $drawer = document.getElementById('cartDrawer');
    const $items = document.getElementById('cartItems');
    const $total = document.getElementById('cartTotal');
    const $count = document.getElementById('cartCount');

    const fmt = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

    let items = [];

    function load() {
      try {
        const raw = localStorage.getItem(STORAGE_KEY);
        items = raw ? JSON.parse(raw) : [];
      } catch {
        items = [];
      }
      render();
      updateBadge();
    }

    function save() {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
      updateBadge();
    }

    function updateBadge() {
      const n = items.reduce((s, it) => s + (it.qtd || 1), 0);
      if ($count) $count.textContent = String(n);
    }

    function total() {
      return items.reduce((s, it) => s + (Number(it.preco) || 0) * (it.qtd || 1), 0);
    }

    function render() {
      if (!$items) return;
      if (!items.length) {
        $items.innerHTML = `<div class="text-sm text-gray-500">Seu carrinho está vazio.</div>`;
      } else {
        $items.innerHTML = items.map(it => `
          <div class="flex items-center gap-3 border rounded-lg p-2">
            <img src="${it.imagem || 'assets/img/placeholder.png'}" class="w-14 h-14 object-cover rounded border" alt="${it.nome}">
            <div class="flex-1">
              <div class="font-medium">${it.nome}</div>
              <div class="text-sm text-gray-500">${fmt.format(+it.preco || 0)}</div>
              <div class="flex items-center gap-2 mt-1">
                <button class="btn btn-xs" data-minus="${it.id}" type="button">-</button>
                <span class="text-sm" data-qtd="${it.id}">${it.qtd || 1}</span>
                <button class="btn btn-xs" data-plus="${it.id}" type="button">+</button>
              </div>
            </div>
            <button class="btn btn-outline btn-xs" data-remove="${it.id}" type="button">Remover</button>
          </div>
        `).join('');
      }
      if ($total) $total.textContent = fmt.format(total());
    }

    function open() {
      if (!$drawer) return;
      $drawer.style.display = 'block';
      requestAnimationFrame(() => $drawer.classList.add('open'));
      render();
    }

    function close() {
      if (!$drawer) return;
      $drawer.classList.remove('open');
      setTimeout(() => {
        $drawer.style.display = 'none';
      }, 180);
    }

    function add(prod) {
      const idx = items.findIndex(i => String(i.id) === String(prod.id));
      if (idx >= 0) {
        items[idx].qtd = (items[idx].qtd || 1) + 1;
      } else {
        items.push({ ...prod, qtd: 1 });
      }
      save();
      render();
    }

    function remove(id) {
      items = items.filter(i => String(i.id) !== String(id));
      save();
      render();
    }

    function changeQty(id, delta) {
      const it = items.find(i => String(i.id) === String(id));
      if (!it) return;
      it.qtd = Math.max(1, (it.qtd || 1) + delta);
      save();
      render();
    }
    
    function clear() {
      items = [];
      save();
      render();
    }

    window.Cart = { 
        add, open, close, render, remove, changeQty, clear, total,
        // Getter para garantir que a versão mais recente dos items seja sempre retornada
        get items() {
            return items;
        }
    };

    load();

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;

      if (btn.id === 'cartBtn' || btn.closest('#cartBtn')) {
        e.preventDefault();
        open();
        return;
      }

      if (btn.matches('[data-close-drawer]')) {
        e.preventDefault();
        close();
        return;
      }

      if (btn.hasAttribute('data-remove')) {
        remove(btn.getAttribute('data-remove'));
        return;
      }

      if (btn.hasAttribute('data-plus')) {
        changeQty(btn.getAttribute('data-plus'), +1);
        return;
      }
      if (btn.hasAttribute('data-minus')) {
        changeQty(btn.getAttribute('data-minus'), -1);
        return;
      }
      
      if (btn.matches('#checkoutBtn')) {
        console.log('DEBUG: Verificando o carrinho. Tamanho:', window.Cart.items.length, 'Conteúdo:', window.Cart.items);
        if (window.Cart.items.length === 0) {
            alert("Seu carrinho está vazio.");
            return;
        }
        window.location.href = 'checkout.html';
        return;
      }
    });

    $drawer && $drawer.addEventListener('click', (e) => {
      if (e.target.matches('.drawer-overlay')) close();
    });
  });
})();