// Menu mobile
const menuBtn = document.getElementById('menuBtn');
const nav = document.getElementById('nav');
if (menuBtn) menuBtn.addEventListener('click', () => nav.classList.toggle('open'));

/* =========================================================
   FAVORITOS
   - Logado: salvos no banco via Favoritar.php
   - Visitante: salvos no navegador (localStorage); ao entrar na conta
     eles são enviados para o banco automaticamente.
   ========================================================= */
const CHAVE_FAVS = 'velmora_favoritos';
const logado = document.body.dataset.logado === '1';
const csrf = document.body.dataset.csrf || '';

function lerLocal() {
  try { return JSON.parse(localStorage.getItem(CHAVE_FAVS)) || []; }
  catch (e) { return []; }
}
function salvarLocal(lista) {
  try { localStorage.setItem(CHAVE_FAVS, JSON.stringify(lista)); }
  catch (e) { /* armazenamento indisponível */ }
}
function limparLocal() {
  try { localStorage.removeItem(CHAVE_FAVS); } catch (e) {}
}

async function api(dados) {
  const r = await fetch('Favoritar.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
    body: JSON.stringify(dados)
  });
  if (!r.ok) throw new Error('Falha ' + r.status);
  return r.json();
}

let favoritos;
try {
  favoritos = logado ? JSON.parse(document.body.dataset.favs || '[]').map(String) : lerLocal().map(String);
} catch (e) {
  favoritos = [];
}

const botoesFav = document.querySelectorAll('.fav');

function atualizarContador() {
  document.querySelectorAll('[data-fav-count]').forEach(el => {
    el.textContent = favoritos.length;
    el.dataset.zero = favoritos.length === 0 ? 'true' : 'false';
  });
}

function pintarBotao(btn) {
  const ativo = favoritos.includes(btn.dataset.id);
  btn.classList.toggle('active', ativo);
  btn.setAttribute('aria-pressed', ativo);
}

function pintarTodos() {
  botoesFav.forEach(pintarBotao);
  atualizarContador();
}

botoesFav.forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    const antes = [...favoritos];

    // atualiza na hora; se o servidor falhar, volta ao estado anterior
    favoritos = favoritos.includes(id) ? favoritos.filter(f => f !== id) : [...favoritos, id];
    pintarTodos();

    btn.classList.remove('pop');
    void btn.offsetWidth; // reinicia a animação
    btn.classList.add('pop');

    if (logado) {
      try {
        const resp = await api({ acao: 'alternar', id: Number(id) });
        favoritos = resp.ids.map(String);
      } catch (e) {
        favoritos = antes;
      }
      pintarTodos();
    } else {
      salvarLocal(favoritos);
    }
  });
});

pintarTodos();

// Favoritos feitos antes do login passam para a conta
if (logado) {
  const locais = lerLocal();
  if (locais.length) {
    api({ acao: 'sincronizar', ids: locais.map(Number) })
      .then(resp => {
        favoritos = resp.ids.map(String);
        limparLocal();
        pintarTodos();
      })
      .catch(() => { /* tenta de novo na próxima visita */ });
  }
}

/* =========================================================
   ASIDE DO PERFIL
   ========================================================= */
const perfilBtn   = document.getElementById('perfilBtn');
const drawer      = document.getElementById('drawer');
const overlay     = document.getElementById('overlay');
const drawerClose = document.getElementById('drawerClose');

function abrirDrawer() {
  drawer.classList.add('open');
  overlay.classList.add('show');
  drawer.setAttribute('aria-hidden', 'false');
  perfilBtn.setAttribute('aria-expanded', 'true');
  document.body.classList.add('no-scroll');
  drawerClose.focus();
}

function fecharDrawer() {
  drawer.classList.remove('open');
  overlay.classList.remove('show');
  drawer.setAttribute('aria-hidden', 'true');
  perfilBtn.setAttribute('aria-expanded', 'false');
  document.body.classList.remove('no-scroll');
  perfilBtn.focus();
}

if (perfilBtn && drawer) {
  perfilBtn.addEventListener('click', abrirDrawer);
  if (drawerClose) drawerClose.addEventListener('click', fecharDrawer);
  if (overlay) overlay.addEventListener('click', fecharDrawer);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawer.classList.contains('open')) fecharDrawer();
  });
}