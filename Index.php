<?php
require_once "Funcoes.php";

$logado = logado();
$nomeUsuario = $logado ? $_SESSION["nome_usu"] : "";
$emailUsuario = $logado ? $_SESSION["email_usu"] : "";
$primeiroNome = $logado ? explode(" ", trim($nomeUsuario))[0] : "";
$inicial = $logado ? mb_strtoupper(mb_substr($nomeUsuario, 0, 1)) : "";

/* Destaques e favoritos vêm do banco (rode o Banco_extra.sql).
   Se a tabela ainda não existir, usa a lista padrão para a página não quebrar. */
$destaques = [];
$favIds = [];
try {
    $con = conectar();
    $destaques = buscar_destaques($con, 4);
    if ($logado) {
        $favIds = ids_favoritos($con, (int)$_SESSION["id_usu"]);
    }
    $con->close();
} catch (Throwable $ex) {
    // segue com a lista padrão
}
if (!$destaques) {
    $destaques = destaques_padrao();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Velmora Imóveis — Encontre o lugar onde você vai prosperar</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="Css/styleIndex.css">
<style>
/* CSS do perfil/aside e destaques (inline para garantir que carregue) */
/* =========================================================
   PERFIL (botão do menu) + ASIDE LATERAL
   ========================================================= */
.nav-perfil {
  border: 0; cursor: pointer;
  padding: 6px 16px; border-radius: 999px;
  background: #fff; color: #000;
  font-size: .88rem; font-weight: 500;
  display: inline-flex; align-items: center; gap: 8px;
  transition: background .2s, transform .2s;
}
.nav-perfil:hover { background: var(--gold-soft); transform: translateY(-1px); }
.nav-perfil .badge-dot {
  min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px;
  background: var(--gold); color: #1a1409;
  font-size: .68rem; font-weight: 500; line-height: 18px; text-align: center;
}
.nav-perfil .badge-dot[data-zero="true"] { display: none; }

.overlay {
  position: fixed; inset: 0; z-index: 90;
  background: rgba(4, 7, 14, .6);
  backdrop-filter: blur(3px);
  opacity: 0; pointer-events: none;
  transition: opacity .3s ease;
}
.overlay.show { opacity: 1; pointer-events: auto; }

.drawer {
  position: fixed; top: 0; right: 0; z-index: 100;
  width: min(390px, 100%); height: 100%;
  display: flex; flex-direction: column;
  padding: 28px 28px 32px;
  background: rgba(13, 20, 36, .96);
  border-left: 1px solid var(--line);
  box-shadow: -30px 0 80px rgba(0, 0, 0, .4);
  transform: translateX(100%);
  visibility: hidden;
  transition: transform .35s cubic-bezier(.2,.8,.2,1), visibility 0s linear .35s;
  overflow-y: auto;
}
.drawer.open {
  transform: translateX(0);
  visibility: visible;
  transition: transform .35s cubic-bezier(.2,.8,.2,1), visibility 0s;
}

.drawer-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 28px; }
.drawer-head span { font-size: .8rem; color: var(--muted); }
.drawer-close {
  width: 38px; height: 38px; border-radius: 50%;
  display: grid; place-items: center;
  background: none; border: 1px solid var(--line); cursor: pointer;
  transition: border-color .2s, color .2s;
}
.drawer-close:hover { border-color: var(--gold); color: var(--gold); }

.drawer-user { display: flex; align-items: center; gap: 16px; padding-bottom: 26px; margin-bottom: 14px; border-bottom: 1px solid var(--line); }
.avatar {
  width: 56px; height: 56px; border-radius: 50%; flex-shrink: 0;
  display: grid; place-items: center;
  font-family: var(--serif); font-size: 1.7rem; color: #1a1409;
  background: linear-gradient(135deg, var(--gold-soft), var(--gold));
}
.avatar .ic { width: 26px; height: 26px; }
.drawer-user strong { display: block; font-family: var(--serif); font-size: 1.45rem; font-weight: 500; line-height: 1.15; }
.drawer-user small { display: block; color: var(--muted); font-size: .82rem; word-break: break-all; }

.drawer-menu { display: grid; gap: 4px; }
.drawer-link {
  display: flex; align-items: center; gap: 14px;
  padding: 14px 12px; border-radius: 12px;
  font-size: .95rem; color: var(--text);
  transition: background .2s, color .2s;
}
.drawer-link .ic { color: var(--gold); }
.drawer-link .chev { margin-left: auto; width: 16px; height: 16px; color: var(--muted); }
.drawer-link:hover, .drawer-link:focus-visible { background: rgba(255, 255, 255, .06); outline: none; }
.drawer-link:focus-visible { box-shadow: 0 0 0 2px var(--gold); }
.drawer-link .badge-dot {
  margin-left: auto; min-width: 22px; height: 22px; padding: 0 7px; border-radius: 999px;
  background: rgba(200, 165, 116, .18); color: var(--gold-soft);
  font-size: .75rem; line-height: 22px; text-align: center;
}
.drawer-link .badge-dot + .chev { margin-left: 8px; }

.drawer-foot { margin-top: auto; padding-top: 28px; display: grid; gap: 12px; }
.drawer-foot .btn { justify-content: center; }
.btn-outline { background: none; border: 1px solid var(--line); color: var(--text); }
.btn-outline:hover { border-color: var(--gold); color: var(--gold); filter: none; }
.drawer-logout { color: var(--muted); }

body.no-scroll { overflow: hidden; }

/* Botão do menu desktop continua visível no mobile */
@media (max-width: 760px) {
  .nav { display: flex; gap: 14px; font-size: .8rem; }
  .nav a:not(.keep) { display: none; }
  .drawer { padding: 22px 20px 28px; }
}

/* ---------- Destaques: ajustes dos cards ---------- */
.card-body .loc { margin-bottom: 2px; }
.card-body .loc .ic { color: var(--gold); }
.tag.venda { color: var(--gold-soft); }
.tag.aluguel { color: #bcd3ff; }
.fav:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }
.fav .ic { width: 18px; height: 18px; }
.fav.active .ic path { fill: currentColor; stroke: currentColor; }
.fav.pop { animation: favpop .35s ease; }
@keyframes favpop { 40% { transform: scale(1.25); } }

.section-head h2 { max-width: 520px; }

</style>
</head>
<body data-logado="<?= $logado ? 1 : 0 ?>" data-csrf="<?= e(csrf_token()) ?>" data-favs="<?= e(json_encode($favIds)) ?>">

<!-- ===== ÍCONES (sprite SVG) ===== -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7-4.4-8.8-8.8C2.1 8 3.8 5 6.8 5c1.8 0 3.2.9 4.2 2.3h2C14 5.9 15.4 5 17.2 5c3 0 4.7 3 3.6 6.2C19 15.6 12 20 12 20z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="12" cy="11" r="2.3" fill="none" stroke="currentColor" stroke-width="1.5"/></symbol>
  <symbol id="i-bed" viewBox="0 0 24 24"><path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-bath" viewBox="0 0 24 24"><path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3zM6 12V6a2 2 0 0 1 4 0" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-car" viewBox="0 0 24 24"><path d="M5 16l1.5-5h11L19 16M4 16h16v3H4zM7 19v1M17 19v1" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-area" viewBox="0 0 24 24"><path d="M4 4h16v16H4zM4 10h6v10" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20c0-3.5 3.6-6 8-6s8 2.5 8 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-calendar" viewBox="0 0 24 24"><path d="M4 6h16v14H4zM4 10h16M9 3v4M15 3v4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-gear" viewBox="0 0 24 24"><path d="M4 7h10M18 7h2M4 17h2M10 17h10M16 4v6M8 14v6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></symbol>
  <symbol id="i-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7M12 16.8v.2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></symbol>
  <symbol id="i-chev" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

<!-- ===== HEADER ===== -->
<header class="header">
  <div class="container header-inner">
    <a href="Index.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" class="logo-image" style="width: 150px; height: 78px;"></a>

    <nav class="nav" id="nav">
      <a href="#destaques">Destaques</a>
      <a href="Comprar.php">Comprar</a>
      <a href="Alugar.php">Alugar</a>
      <a href="Sobre.php">Sobre</a>
      <a href="contato.php">Contato</a>
      <button type="button" class="nav-perfil keep" id="perfilBtn" aria-haspopup="dialog" aria-controls="drawer" aria-expanded="false">
        Perfil <span class="badge-dot" data-fav-count data-zero="true">0</span>
      </button>
    </nav>
  </div>
</header>

<!-- ===== HERO ===== -->
<section class="hero">
  <!-- Imagem principal do fundo do hero -->
  <div class="hero-bg" style="background-image:url('img/hero.jpg')"></div>
  <div class="container hero-inner">
    <div class="hero-text">
      <span class="eyebrow">Muito mais que uma casa</span>
      <h1>Encontre seu <em> lugar</em> <br>para prosperar.</h1>
      <p>Imóveis selecionados. Atendimento especializado. Uma vida extraordinária.</p>
      <div class="hero-actions">
        <a href="Imoveis.php" class="btn btn-gold">Explorar imóveis <svg class="ic"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
    <!-- Salve a imagem do destaque na pasta do projeto como hero-destaque.jpg -->
    <div class="hero-image" role="img" aria-label="Imagem de imóvel em destaque"></div>
  </div>
</section>

<!-- ===== DESTAQUES ===== -->
<section class="section" id="destaques">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow small">Selecionados pela Velmora</span>
        <h2>Imóveis em destaque</h2>
      </div>
      <a href="Imoveis.php" class="link-arrow">Ver todos os imóveis <svg class="ic"><use href="#i-arrow"/></svg></a>
    </div>

    <div class="grid-imoveis">
      <?php foreach ($destaques as $im): ?>
        <article class="card-imovel glass">
          <a href="Imovel.php?id=<?= (int)$im["id"] ?>" class="thumb">
            <img src="<?= e($im["img"]) ?>" alt="<?= e($im["titulo"]) ?>" loading="lazy" onerror="this.remove()">
            <span class="tag <?= strtolower($im["tipo"]) ?>"><?= e($im["tipo"]) ?></span>
          </a>

          <button type="button" class="fav" data-id="<?= (int)$im["id"] ?>" aria-pressed="false" aria-label="Favoritar <?= e($im["titulo"]) ?>">
            <svg class="ic"><use href="#i-heart"/></svg>
          </button>

          <div class="card-body">
            <h3><?= e($im["titulo"]) ?></h3>
            <div class="loc"><svg class="ic"><use href="#i-pin"/></svg> <?= e($im["local"]) ?></div>

            <div class="specs sm">
              <span title="Quartos"><svg class="ic"><use href="#i-bed"/></svg> <?= (int)$im["quartos"] ?></span>
              <span title="Banheiros"><svg class="ic"><use href="#i-bath"/></svg> <?= (int)$im["banheiros"] ?></span>
              <span title="Vagas"><svg class="ic"><use href="#i-car"/></svg> <?= (int)$im["vagas"] ?></span>
              <span title="Área"><svg class="ic"><use href="#i-area"/></svg> <?= (int)$im["area"] ?> m²</span>
            </div>

            <div class="price">
              R$ <?= number_format($im["preco"], 0, ",", ".") ?>
              <?php if ($im["tipo"] === "Aluguel"): ?><small>/mês</small><?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===== RODAPÉ ===== -->
<footer class="footer">
  <div class="container footer-inner">
    <a href="Index.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width: 150px; height: 78px;"></a>
    <p>contato@moradaimoveis.com.br · (11) 99999-9999</p>
    <p class="copy">© 2026 Morada Imóveis. Todos os direitos reservados.</p>
  </div>
</footer>

<!-- ===== ASIDE DO PERFIL ===== -->
<div class="overlay" id="overlay"></div>

<aside class="drawer" id="drawer" role="dialog" aria-modal="true" aria-labelledby="drawerTitulo" aria-hidden="true">
  <div class="drawer-head">
    <span id="drawerTitulo">Meu perfil</span>
    <button type="button" class="drawer-close" id="drawerClose" aria-label="Fechar menu do perfil">
      <svg class="ic"><use href="#i-close"/></svg>
    </button>
  </div>

  <div class="drawer-user">
    <?php if ($logado): ?>
      <div class="avatar"><?= e($inicial) ?></div>
      <div>
        <strong>Olá, <?= e($primeiroNome) ?></strong>
        <small><?= e($emailUsuario) ?></small>
      </div>
    <?php else: ?>
      <div class="avatar"><svg class="ic"><use href="#i-user"/></svg></div>
      <div>
        <strong>Visitante</strong>
        <small>Entre para salvar seus favoritos</small>
      </div>
    <?php endif; ?>
  </div>

  <nav class="drawer-menu" aria-label="Menu do perfil">
    <a href="Conta.php" class="drawer-link"><svg class="ic"><use href="#i-user"/></svg> Minha conta <svg class="ic chev"><use href="#i-chev"/></svg></a>
    <a href="Favoritos.php" class="drawer-link"><svg class="ic"><use href="#i-heart"/></svg> Favoritos <span class="badge-dot" data-fav-count>0</span> <svg class="ic chev"><use href="#i-chev"/></svg></a>
    <a href="Visitas.php" class="drawer-link"><svg class="ic"><use href="#i-calendar"/></svg> Visitas agendadas <svg class="ic chev"><use href="#i-chev"/></svg></a>
    <a href="Configuracoes.php" class="drawer-link"><svg class="ic"><use href="#i-gear"/></svg> Configurações <svg class="ic chev"><use href="#i-chev"/></svg></a>
    <a href="contato.php" class="drawer-link"><svg class="ic"><use href="#i-help"/></svg> Ajuda e contato <svg class="ic chev"><use href="#i-chev"/></svg></a>
  </nav>

  <div class="drawer-foot">
    <?php if ($logado): ?>
      <a href="Logout.php" class="btn btn-outline drawer-logout"><svg class="ic"><use href="#i-logout"/></svg> Sair da conta</a>
    <?php else: ?>
      <a href="Login.php" class="btn btn-gold">Entrar <svg class="ic"><use href="#i-arrow"/></svg></a>
      <a href="Cadastro.php" class="btn btn-outline">Criar conta</a>
    <?php endif; ?>
  </div>
</aside>

<script src="js/JsIndex.js"></script>

</body>
</html>