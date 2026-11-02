<?php
require_once "Funcoes.php";

/* Abre uma página pública: head, header com menu, e <main class="container pagina"> */
function site_topo($titulo, $ativo = "") {
    $favIds = [];
    if (logado()) {
        try {
            $c = conectar();
            $favIds = ids_favoritos($c, (int)$_SESSION["id_usu"]);
            $c->close();
        } catch (Throwable $ex) {
        }
    }

    $links = [
        "comprar" => ["Comprar.php", "Comprar"],
        "alugar"  => ["Alugar.php", "Alugar"],
        "sobre"   => ["Sobre.php", "Sobre"],
        "contato" => ["contato.php", "Contato"],
    ];
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titulo) ?> — Velmora Imóveis</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="Css/styleIndex.css?v=20261101-shared-nav">
<link rel="stylesheet" href="Css/styleConta.css?v=20261101-shared-nav">
<link rel="stylesheet" href="Css/stylePaginas.css?v=20261101-business-hours">
</head>
<body data-logado="<?= logado() ? 1 : 0 ?>" data-csrf="<?= e(csrf_token()) ?>" data-favs="<?= e(json_encode($favIds)) ?>">

<?= sprite_icones() ?>

<header class="header solid">
  <div class="container header-inner">
    <a href="Index.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width: 150px; height: 78px; object-fit: contain;"></a>

    <nav class="nav" id="nav" aria-label="Menu principal">
      <a href="Index.php#destaques">Destaques</a>
      <?php foreach ($links as $chave => $l): ?>
        <a href="<?= $l[0] ?>" class="<?= $chave === $ativo ? 'active' : '' ?>" <?= $chave === $ativo ? 'aria-current="page"' : '' ?>><?= $l[1] ?></a>
      <?php endforeach; ?>
      <button type="button" class="nav-perfil keep" id="perfilBtn" aria-haspopup="dialog" aria-controls="drawer" aria-expanded="false">
        Perfil <span class="badge-dot" data-fav-count data-zero="true">0</span>
      </button>
    </nav>
  </div>
</header>

<main class="container pagina">
<?php
    if (!empty($_SESSION["flash"])) {
        echo alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]);
        unset($_SESSION["flash"]);
    }
}

/* Fecha a página: rodapé, aside do perfil e script */
function site_rodape() {
    $logado = logado();
    $nome = $logado ? $_SESSION["nome_usu"] : "";
    $primeiro = $logado ? explode(" ", trim($nome))[0] : "";
    $inicial = $logado ? mb_strtoupper(mb_substr($nome, 0, 1)) : "";
    ?>
</main>

<footer class="footer">
  <div class="container footer-inner">
    <a href="Index.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width: 150px; height: 78px; object-fit: contain;"></a>
    <p>contato@moradaimoveis.com.br · (11) 99999-9999</p>
    <p class="copy">© 2026 Morada Imóveis. Todos os direitos reservados. · <a href="LoginFuncionario.php" style="text-decoration: underline;">Área do funcionário</a></p>
  </div>
</footer>

<div class="overlay" id="overlay"></div>

<aside class="drawer" id="drawer" role="dialog" aria-modal="true" aria-labelledby="drawerTitulo" aria-hidden="true">
  <div class="drawer-head">
    <span id="drawerTitulo">Meu perfil</span>
    <button type="button" class="drawer-close" id="drawerClose" aria-label="Fechar menu do perfil"><svg class="ic"><use href="#i-close"/></svg></button>
  </div>

  <div class="drawer-user">
    <?php if ($logado): ?>
      <div class="avatar"><?= e($inicial) ?></div>
      <div><strong>Olá, <?= e($primeiro) ?></strong><small><?= e($_SESSION["email_usu"]) ?></small></div>
    <?php else: ?>
      <div class="avatar"><svg class="ic"><use href="#i-user"/></svg></div>
      <div><strong>Visitante</strong><small>Entre para salvar seus favoritos</small></div>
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
<?php
}