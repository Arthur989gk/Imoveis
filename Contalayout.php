<?php
require_once "Funcoes.php";

/* Abre a página: head, header, menu lateral e o início da área principal */
function conta_topo($titulo, $ativo, $subtitulo = "") {
    $nome = $_SESSION["nome_usu"] ?? "";
    $inicial = mb_strtoupper(mb_substr($nome, 0, 1));

    $itens = [
        "conta"    => ["Conta.php",         "Minha conta",        "i-user"],
        "favoritos"=> ["Favoritos.php",     "Favoritos",          "i-heart"],
        "visitas"  => ["Visitas.php",       "Visitas agendadas",  "i-calendar"],
        "mensagens"=> ["Mensagens.php",     "Mensagens",           "i-help"],
        "config"   => ["Configuracoes.php", "Configurações",      "i-gear"],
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
<link rel="stylesheet" href="Css/styleIndex.css">
<link rel="stylesheet" href="Css/styleconta.css?v=2">
<link rel="stylesheet" href="Css/painelFuncionario.css">
</head>
<body class="page-conta">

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
  <symbol id="i-logout" viewBox="0 0 24 24"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

<header class="header solid">
  <div class="container header-inner">
    <a href="Index.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width: 150px; height: 78px; object-fit: contain;"></a>
    <a href="Index.php" class="link-arrow">Voltar ao site <svg class="ic"><use href="#i-arrow"/></svg></a>
  </div>
</header>

<main class="container conta">

  <aside class="conta-side glass">
    <div class="conta-user">
      <div class="avatar"><?= e($inicial) ?></div>
      <div>
        <strong><?= e($nome) ?></strong>
        <small><?= e($_SESSION["email_usu"] ?? "") ?></small>
      </div>
    </div>
    <nav class="conta-nav" aria-label="Menu da conta">
      <?php foreach ($itens as $chave => $item): ?>
        <a href="<?= $item[0] ?>" class="<?= $chave === $ativo ? 'active' : '' ?>" <?= $chave === $ativo ? 'aria-current="page"' : '' ?>>
          <svg class="ic"><use href="#<?= $item[2] ?>"/></svg> <?= $item[1] ?>
        </a>
      <?php endforeach; ?>
      <a href="Logout.php" class="sair"><svg class="ic"><use href="#i-logout"/></svg> Sair da conta</a>
    </nav>
  </aside>

  <section class="conta-main">
    <h1 class="conta-titulo"><?= e($titulo) ?></h1>
    <?php if ($subtitulo): ?><p class="conta-sub"><?= e($subtitulo) ?></p><?php endif; ?>
    <?php
    if (!empty($_SESSION["flash"])) {
        echo alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]);
        unset($_SESSION["flash"]);
    }
}

/* Fecha a página */
function conta_rodape() {
    ?>
  </section>
</main>

<footer class="footer">
  <div class="container footer-inner">
    <p class="copy">© 2026 Morada Imóveis. Todos os direitos reservados.</p>
  </div>
</footer>

</body>
</html>
<?php
}