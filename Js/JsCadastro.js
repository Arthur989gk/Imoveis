// Menu mobile
const menuBtn = document.getElementById('menuBtn');
const nav = document.getElementById('nav');
if (menuBtn) menuBtn.addEventListener('click', () => nav.classList.toggle('open'));

// Botão de favoritar (visual apenas — depois você liga ao seu back end)
document.querySelectorAll('.fav').forEach(btn => {
  btn.addEventListener('click', () => btn.classList.toggle('active'));
});

// Mostrar/ocultar senha
document.querySelectorAll('.pass-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    const mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';
    btn.textContent = mostrar ? 'Ocultar' : 'Mostrar';
  });
});

// Validação simples do cadastro (a validação de verdade fica no seu back end)
const formCadastro = document.getElementById('formCadastro');
if (formCadastro) {
  formCadastro.addEventListener('submit', (e) => {
    const alerta = document.getElementById('alertCadastro');
    const senha = document.getElementById('senha');
    const senha2 = document.getElementById('senha2');
    let erro = '';

    if (senha.value.length < 8) erro = 'A senha precisa ter pelo menos 8 caracteres.';
    else if (senha.value !== senha2.value) erro = 'As senhas não coincidem.';
    else if (!formCadastro.termos.checked) erro = 'Aceite os termos para continuar.';

    senha2.classList.toggle('invalid', senha.value !== senha2.value);

    if (erro) {
      e.preventDefault();
      alerta.textContent = erro;
      alerta.hidden = false;
    }
  });
}