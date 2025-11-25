// assets/js/auth.js (versão final com Supabase Auth)

// --- FUNÇÃO DE REGISTO ---
async function signUp(name, email, password) {
    // Gera um avatar aleatório com base no nome
    const avatarUrl = `https://api.dicebear.com/8.x/initials/svg?seed=${encodeURIComponent(name)}`;

    // Chama a função de registo do Supabase
    const { data, error } = await window.supabase.auth.signUp({
        email: email,
        password: password,
        options: {
            // Guarda o nome e o avatar como metadados do utilizador
            data: { 
                name: name,
                avatar_url: avatarUrl
            }
        }
    });

    if (error) {
        // Se houver um erro (ex: e-mail já existe), mostra o alerta
        alert(`Erro no registo: ${error.message}`);
        throw error;
    }

    // Se o registo for bem-sucedido
    alert('Registo bem-sucedido! Por favor, verifique o seu e-mail para ativar a sua conta.');
    return data;
}

// --- FUNÇÃO DE LOGIN ---
async function signIn(email, password) {
    const { data, error } = await window.supabase.auth.signInWithPassword({
        email: email,
        password: password,
    });

    if (error) {
        alert(`Erro no login: ${error.message}`);
        throw error;
    }

    // Se o login for bem-sucedido, guarda os dados do utilizador no localStorage
    // para que as outras páginas possam aceder
    const userData = {
        id: data.user.id,
        nome: data.user.user_metadata.name,
        email: data.user.email,
        avatar_url: data.user.user_metadata.avatar_url
    };
    localStorage.setItem('currentUser', JSON.stringify(userData));
    
    alert('Login bem-sucedido!');
    return data;
}

// --- FUNÇÃO DE LOGOUT ---
async function logout() {
    if (!confirm("Deseja realmente sair?")) return;

    const { error } = await window.supabase.auth.signOut();
    if (error) {
        alert(`Erro ao sair: ${error.message}`);
    } else {
        localStorage.removeItem('currentUser');
        alert('Você saiu da sua conta.');
        window.location.href = 'index.html';
    }
}