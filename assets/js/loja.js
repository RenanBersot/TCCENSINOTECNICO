// assets/js/loja.js
document.addEventListener('DOMContentLoaded', () => {
  if (!window.api) {
    window.api = {
      async getJSON(url, params = {}) {
        const qs = new URLSearchParams(params).toString();
        const full = qs ? `${url}?${qs}` : url;
        const r = await fetch(full, { headers: { 'Accept': 'application/json' } });
        if (!r.ok) throw new Error(`HTTP ${r.status} - ${full}`);
        return r.json();
      }
    };
  }

  const $nav = document.getElementById('categoriesNav');
  const $grid = document.getElementById('productGrid');
  const $status = document.getElementById('statusBar');
  const $modal = document.getElementById('productModal');
  const $modalContent = document.getElementById('modalContent');
  const $search = document.getElementById('searchInput');
  const $logo = document.getElementById('logoHome');

  const fmt = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
  const state = { categorias: [], categoria_id: null, q: '', produtos: [] };

  function setStatus(msg) { if ($status) $status.textContent = msg || ''; }

  // SUBSTITUA ESTA FUNÇÃO EM assets/js/loja.js
  async function loadCategorias() {
    try {
      setStatus('Carregando categorias…');
      
      // 1. Pega o cliente Supabase global (definido em supabaseClient.js)
      const sbClient = window.supabase;
      if (!sbClient) {
          throw new Error("Cliente Supabase (window.supabase) não foi encontrado. Verifique se supabaseClient.js está sendo carregado corretamente.");
      }

      // 2. Executa a query no Supabase para buscar categorias
      const { data, error } = await sbClient
        .from('categoria')
        .select('id, nome')
        .order('nome'); // Ordena por nome

      if (error) {
        // Se der erro no Supabase, joga o erro
        throw error;
      }

      // 3. Resto da função original
      state.categorias = Array.isArray(data) ? data : [];
      renderCategorias();
      setStatus('');

    } catch (err) {
      console.error('Erro loadCategorias (Supabase):', err);
      // Isso vai mostrar o erro real no console (F12) do navegador
      setStatus(`Erro ao carregar categorias: ${err.message}`);
    }
  }

  function renderCategorias() {
    if (!$nav) return;
    $nav.innerHTML = '';
    const liAll = document.createElement('li');
    liAll.innerHTML = `<button type="button" class="btn btn-outline ${state.categoria_id === null ? 'active' : ''}" data-cat="all">Todas</button>`;
    $nav.appendChild(liAll);

    state.categorias.forEach(cat => {
      const li = document.createElement('li');
      li.innerHTML = `<button type="button" class="btn btn-outline ${String(state.categoria_id) === String(cat.id) ? 'active' : ''}" data-cat="${cat.id}">${cat.nome}</button>`;
      $nav.appendChild(li);
    });
  }

  // Em assets/js/loja.js, SUBSTITUA a função loadProdutos por esta:

  // SUBSTITUA ESTA FUNÇÃO EM assets/js/loja.js
  async function loadProdutos() {
    try {
      setStatus('Carregando produtos…');
      
      // 1. Pega o cliente Supabase global (definido em supabaseClient.js)
      const sbClient = window.supabase;
      if (!sbClient) {
          throw new Error("Cliente Supabase (window.supabase) não foi encontrado. Verifique se supabaseClient.js está sendo carregado corretamente.");
      }

      // 2. Constrói a query baseada no seu PHP 'produtos_listar.php'
      // O 'select' abaixo faz o 'LEFT JOIN' que você tinha no PHP
      let query = sbClient
        .from('produto')
        .select(`
          id, nome, descricao, preco, imagem, ficha_tecnica,
          categoria ( nome )
        `) // Isso faz o JOIN com a tabela 'categoria' e pega só o 'nome'
        .order('nome'); // Ordena por nome como no original

      // 3. Aplica os filtros (categoria e busca)
      if (state.categoria_id && state.categoria_id !== 'all') {
        query = query.eq('categoria_id', state.categoria_id);
      }
      
      if (state.q) {
        // Isso replica o "ILIKE" no nome OU na descrição
        query = query.or(`nome.ilike.%${state.q}%,descricao.ilike.%${state.q}%`);
      }

      // 4. Executa a query no Supabase
      const { data, error } = await query;

      if (error) {
        // Se der erro no Supabase, joga o erro
        throw error;
      }

      // 5. Adapta os dados para o formato que 'renderProdutos' espera
      // O Supabase retorna {..., categoria: {nome: 'Nome Cat'}}
      // O seu render espera {..., categoria_nome: 'Nome Cat'}
      const adaptedData = data.map(p => ({
          ...p,
          // Se a categoria existir, usa o nome, senão deixa em branco
          categoria_nome: (p.categoria && p.categoria.nome) ? p.categoria.nome : ''
      }));

      // 6. Resto da função original
      state.produtos = Array.isArray(adaptedData) ? adaptedData : [];
      renderProdutos();
      setStatus(`${state.produtos.length} produto(s) encontrado(s).`);

    } catch (err) {
      console.error('Erro loadProdutos (Supabase):', err);
      // Isso vai mostrar o erro real no console (F12) do navegador
      setStatus(`Erro ao carregar produtos: ${err.message}`);
      state.produtos = [];
      renderProdutos();
    }
  }

  function renderProdutos() {
    if (!$grid) return;
    $grid.innerHTML = '';

    if (!state.produtos.length) {
      $grid.innerHTML = `<div class="col-span-full text-center text-gray-500">Nenhum produto encontrado.</div>`;
      return;
    }

    state.produtos.forEach(p => {
      const imgSrc = p.imagem || 'assets/img/placeholder.png';
      const preco = Number(p.preco || 0);
      const categoriaNome = p.categoria_nome || '';

      const card = document.createElement('article');
      card.className = 'card';
      card.className = 'card animate-fade-in';

      card.innerHTML = `
        <img class="product-img" src="${imgSrc}" alt="${escapeHtml(p.nome)}" />
        <div class="p-4">
          <h3 class="font-semibold text-lg mb-1">${escapeHtml(p.nome)}</h3>
          <div class="text-sm text-gray-500 mb-3">${escapeHtml(categoriaNome)}</div>
          <div class="flex items-center justify-between">
            <span class="price text-xl">${fmt.format(preco)}</span>
            <div class="flex gap-2">
              <button type="button" class="btn btn-outline" data-open="${p.id}">Detalhes</button>
              <button type="button" class="btn btn-primary" data-add="${p.id}">Adicionar</button>
            </div>
          </div>
        </div>
      `;
      $grid.appendChild(card);
    });
  }

  function openModal(prod) {
    if (!$modal || !$modalContent) return;
    const imgSrc = prod.imagem || 'assets/img/placeholder.png';
    $modalContent.innerHTML = `
      <div class="p-5 sm:p-8">
        <div class="grid sm:grid-cols-2 gap-6">
          <div><img src="${imgSrc}" alt="${escapeHtml(prod.nome)}" class="w-full h-64 object-cover rounded-xl border" /></div>
          <div>
            <h2 class="text-2xl font-bold mb-2">${escapeHtml(prod.nome)}</h2>
            <div class="text-sm text-gray-500 mb-4">${escapeHtml(prod.categoria_nome || '')}</div>
            <div class="text-2xl price mb-4">${fmt.format(Number(prod.preco || 0))}</div>
            <p class="mb-4 text-gray-700">${escapeHtml(prod.descricao || '')}</p>
            <div class="flex gap-2">
              <button type="button" class="btn btn-primary" data-buynow="${prod.id}">Comprar agora</button>
              <button type="button" class="btn btn-outline" data-add="${prod.id}">Adicionar ao carrinho</button>
            </div>
          </div>
        </div>
        <h3 class="mt-8 mb-3 font-semibold text-lg">Ficha técnica</h3>
        ${renderFicha(prod.ficha_tecnica)}
      </div>
    `;
    $modal.classList.remove('hidden');
    $modal.style.display = 'block';
  }

  function closeModal() {
    if (!$modal) return;
    $modal.classList.add('hidden');
    $modal.style.display = 'none';
  }

  function renderFicha(raw) {
    if (!raw) return `<div class="text-gray-500 text-sm">Sem ficha técnica.</div>`;
    try {
      const obj = (typeof raw === 'string') ? JSON.parse(raw) : raw;
      const entries = Array.isArray(obj) ? obj : Object.entries(obj);
      return `<div class="spec-list">${entries.map(([k, v]) => `<div class="spec-item"><strong>${escapeHtml(k)}:</strong> ${escapeHtml(String(v))}</div>`).join('')}</div>`;
    } catch {
      const lines = String(raw).split(/\r?\n/).filter(Boolean);
      return `<div class="spec-list">${lines.map(line => `<div class="spec-item">${escapeHtml(line)}</div>`).join('')}</div>`;
    }
  }

// Adicione esta função em loja.js
function showToast(message) {
    const toast = document.getElementById('toast-notification');
    if (toast) {
        toast.textContent = message;
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000); // A notificação desaparece após 3 segundos
    }
}


  // ——— Eventos ———

  // 1) Categorias
  if ($nav) {
    $nav.addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-cat]');
      if (!btn) return;
      e.preventDefault();
      const value = btn.getAttribute('data-cat');
      state.categoria_id = (value === 'all') ? null : value;
      $nav.querySelectorAll('.btn.btn-outline').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      console.log('[CAT] filtro =', state.categoria_id);
      loadProdutos();
    });
  }

  // 2) Delegação local no grid
  if ($grid) {
    $grid.addEventListener('click', (e) => {
      const openBtn = e.target.closest('button[data-open]');
      if (openBtn) {
        const id = String(openBtn.getAttribute('data-open'));
        const prod = state.produtos.find(x => String(x.id) === id);
        console.log('[DETALHES] id =', id, 'encontrado?', !!prod);
        if (prod) openModal(prod);
        return;
      }
      const addBtn = e.target.closest('button[data-add]');
      if (addBtn) {
        const id = String(addBtn.getAttribute('data-add'));
        const prod = state.produtos.find(x => String(x.id) === id);
        console.log('[ADD] id =', id, 'encontrado?', !!prod);
        if (!prod) return;
        if (window.Cart && typeof window.Cart.add === 'function') {
          window.Cart.add({
            id: prod.id,
            nome: prod.nome,
            preco: Number(prod.preco || 0),
            imagem: prod.imagem || 'assets/img/placeholder.png'
          });
          window.Cart.open && window.Cart.open();
        } else {
          alert('Carrinho indisponível no momento.');
        }
      }
    });
  }

  // 3) Delegação global em CAPTURA (pega clique mesmo com overlays)
  document.addEventListener('click', (e) => {
    const openBtn = e.target.closest('button[data-open]');
    const addBtn = e.target.closest('button[data-add]');
    if (!openBtn && !addBtn) return;

    // se o grid já tratou, não repete
    if ($grid && $grid.contains(e.target)) return;

    if (openBtn) {
      const id = String(openBtn.getAttribute('data-open'));
      const prod = state.produtos.find(x => String(x.id) === id);
      console.log('[DETALHES/captura] id =', id, 'encontrado?', !!prod);
      if (prod) openModal(prod);
      return;
    }
    if (addBtn) {
      const id = String(addBtn.getAttribute('data-add'));
      const prod = state.produtos.find(x => String(x.id) === id);
      console.log('[ADD/captura] id =', id, 'encontrado?', !!prod);
      if (!prod) return;
      if (window.Cart && typeof window.Cart.add === 'function') {
        window.Cart.add({
          id: prod.id,
          nome: prod.nome,
          preco: Number(prod.preco || 0),
          imagem: prod.imagem || 'assets/img/placeholder.png'
        });
        window.Cart.open && window.Cart.open();
      } else {
        alert('Carrinho indisponível no momento.');
      }
    }
  }, true); // <- fase de captura

  // 4) Fechar modal
  if ($modal) {
    $modal.addEventListener('click', (e) => {
      if (e.target.matches('.modal-overlay')) closeModal();
      const closeBtn = e.target.closest('button[data-close-modal], .modal-close');
      if (closeBtn) closeModal();
    });
  }

  // 5) Busca
  if ($search) {
    let t;
    $search.addEventListener('input', (e) => {
      state.q = e.target.value.trim();
      clearTimeout(t);
      t = setTimeout(() => loadProdutos(), 250);
    });
  }

  // 6) Logo → reset filtros
  if ($logo) {
    $logo.addEventListener('click', (e) => {
      e.preventDefault();
      state.q = '';
      if ($search) $search.value = '';
      state.categoria_id = null;
      renderCategorias();
      loadProdutos();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Init
  (async function init() {
    await loadCategorias();
    await loadProdutos();
    try { window.Cart && window.Cart.render && window.Cart.render(); } catch {}
  })();

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }
});
