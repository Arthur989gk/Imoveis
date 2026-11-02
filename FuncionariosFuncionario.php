<?php
require_once "funcoes.php";

if (!func_logado()) {
    header("Location: LoginFuncionario.php");
    exit();
}

$c = conectar();
$idFunc = (int)$_SESSION["func_id"];
$st = $c->prepare(
    "SELECT ca.nivel_cargo
     FROM funcionarios f
     JOIN cargos ca ON ca.id_cargo = f.id_cargo
     WHERE f.id_func = ? AND f.ativo_func = 1"
);
if (!$st) {
    error_log("Erro ao verificar permissão para consultar equipe: " . $c->error);
    http_response_code(500);
    exit("Não foi possível verificar seu acesso.");
}
$st->bind_param("i", $idFunc);
$st->execute();
$ator = $st->get_result()->fetch_assoc();
$st->close();
if (!$ator) {
    unset($_SESSION["func_id"]);
    $c->close();
    header("Location: LoginFuncionario.php");
    exit();
}
if ((int)$ator["nivel_cargo"] < 60) {
    $c->close();
    http_response_code(403);
    exit("A consulta dos perfis da equipe é restrita a Dono, Diretor e Gerente.");
}

$r = $c->query(
    "SELECT f.id_func, f.nome_func, f.email_func, f.telefone_func, f.foto_func,
            f.ativo_func, ca.nome_cargo
     FROM funcionarios f
     JOIN cargos ca ON ca.id_cargo = f.id_cargo
     ORDER BY ca.nivel_cargo DESC, f.nome_func"
);
if (!$r) {
    error_log("Erro ao carregar diretório de funcionários: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar a equipe. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis e confira o log do PHP.");
}
$funcionarios = [];
while ($row = $r->fetch_assoc()) {
    $funcionarios[] = $row;
}
$c->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Equipe — Velmora Imóveis</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="Css/styleIndex.css">
<link rel="stylesheet" href="Css/styleConta.css">
<link rel="stylesheet" href="Css/painelFuncionario.css">
</head>
<body>
<?= sprite_icones() ?>
<header class="header solid">
  <div class="container header-inner">
    <a href="PainelFuncionario.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width:150px;height:78px;object-fit:contain"></a>
    <nav class="func-nav" aria-label="Navegação do painel"><a href="PainelFuncionario.php">Painel</a><a href="PerfilFuncionario.php">Meu perfil</a><a href="logoutFuncionario.php">Sair</a></nav>
  </div>
</header>
<main class="container painel-func">
  <div class="pagina-topo">
    <span class="eyebrow small">Acesso restrito · Dono, Diretor e Gerente</span>
    <h1>Perfis da <em>equipe</em></h1>
    <p>Dados pessoais e contatos dos funcionários da imobiliária.</p>
  </div>
  <section class="func-equipe-grid">
    <?php foreach ($funcionarios as $membro): ?>
      <a class="glass func-equipe-card" href="PerfilEquipe.php?id=<?= (int)$membro["id_func"] ?>">
        <?php if ($membro["foto_func"]): ?>
          <img class="func-foto" src="FotoFuncionario.php?id=<?= (int)$membro["id_func"] ?>" alt="">
        <?php else: ?>
          <span class="func-foto func-foto-vazia" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($membro["nome_func"], 0, 1))) ?></span>
        <?php endif; ?>
        <span class="func-equipe-info">
          <strong><?= e($membro["nome_func"]) ?></strong>
          <small><?= e($membro["nome_cargo"]) ?> · <?= (int)$membro["ativo_func"] ? "Ativo" : "Inativo" ?></small>
          <small><?= e($membro["email_func"]) ?></small>
          <?php if ($membro["telefone_func"]): ?><small><?= e($membro["telefone_func"]) ?></small><?php endif; ?>
        </span>
        <span class="func-equipe-abrir">Ver dados →</span>
      </a>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
