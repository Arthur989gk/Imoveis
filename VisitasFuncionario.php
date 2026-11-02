<?php
require_once "funcoes.php";

if (!func_logado()) {
    header("Location: LoginFuncionario.php");
    exit();
}

$c = conectar();
$idFunc = (int)$_SESSION["func_id"];
$st = $c->prepare(
    "SELECT f.nome_func, f.ativo_func, ca.nivel_cargo
     FROM funcionarios f
     JOIN cargos ca ON ca.id_cargo = f.id_cargo
     WHERE f.id_func = ?"
);
if (!$st) {
    error_log("Erro ao consultar funcionário na agenda: " . $c->error);
    http_response_code(500);
    exit("Não foi possível carregar a agenda.");
}
$st->bind_param("i", $idFunc);
$st->execute();
$funcionario = $st->get_result()->fetch_assoc();
$st->close();
if (!$funcionario || !(int)$funcionario["ativo_func"]) {
    unset($_SESSION["func_id"]);
    $c->close();
    header("Location: LoginFuncionario.php");
    exit();
}

$podeOperar = funcionario_pode_operar_agora((int)$funcionario["nivel_cargo"]);
$erro = "";
$visitas = [];
$r = $c->query(
    "SELECT v.id_visita, v.data_visita, v.hora_visita, v.status_visita,
            u.nome_usu, i.titulo_imovel
     FROM visitas v
     JOIN usuarios u ON u.id_usu = v.id_usu
     JOIN imoveis i ON i.id_imovel = v.id_imovel
     ORDER BY CASE WHEN v.status_visita IN ('agendada', 'confirmada') THEN 0 ELSE 1 END,
              v.data_visita, v.hora_visita"
);
if (!$r) {
    error_log("Erro ao carregar agenda de visitas: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar as visitas. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis e atualize a página.");
}
while ($row = $r->fetch_assoc()) {
    $visitas[] = $row;
}
$c->close();
$rotulos = ["agendada" => "Aguardando confirmação", "confirmada" => "Confirmada", "cancelada" => "Cancelada", "realizada" => "Realizada"];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Visitas — Velmora Imóveis</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="Css/styleIndex.css">
<link rel="stylesheet" href="Css/styleconta.css">
<link rel="stylesheet" href="Css/painelFuncionario.css">
</head>
<body>
<?= sprite_icones() ?>
<header class="header solid">
  <div class="container header-inner">
    <a href="PainelFuncionario.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width:150px;height:78px;object-fit:contain"></a>
    <nav class="func-nav" aria-label="Navegação do painel"><a href="PainelFuncionario.php">Painel</a><a href="MensagensFuncionario.php">Mensagens</a><a href="PerfilFuncionario.php">Meu perfil</a><a href="logoutFuncionario.php">Sair</a></nav>
  </div>
</header>
<main class="container painel-func">
  <div class="pagina-topo">
    <span class="eyebrow small">Agenda da imobiliária</span>
    <h1>Visitas <em>agendadas</em></h1>
    <p>Consulte as visitas, responda mensagens dos clientes e atualize as confirmações.<?php if (!$podeOperar && (int)$funcionario["nivel_cargo"] < 60): ?> Alterações disponíveis durante <?= e(horario_atendimento_texto()) ?><?php elseif ((int)$funcionario["nivel_cargo"] >= 60): ?> Seu cargo permite realizar alterações também fora do horário de atendimento.<?php endif; ?></p>
  </div>
  <?php if (!empty($_SESSION["flash"])): ?><?= alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]) ?><?php unset($_SESSION["flash"]); ?><?php endif; ?>
  <?php if ($erro): ?><?= alerta("erro", $erro) ?><?php endif; ?>
  <?php if (!$visitas): ?>
    <section class="painel glass"><p class="muted">Ainda não há visitas cadastradas.</p></section>
  <?php else: ?>
    <section class="func-visitas-grid">
      <?php foreach ($visitas as $visita): ?>
        <article class="painel glass func-visita-card">
          <div class="func-visita-topo">
            <div><span class="eyebrow small"><?= e(date("d/m/Y", strtotime($visita["data_visita"]))) ?> · <?= e(substr($visita["hora_visita"], 0, 5)) ?></span><h2><?= e($visita["titulo_imovel"]) ?></h2><p><?= e($visita["nome_usu"]) ?></p></div>
            <span class="status"><?= e($rotulos[$visita["status_visita"]] ?? $visita["status_visita"]) ?></span>
          </div>
          <a class="btn btn-outline btn-sm" href="ConversaVisita.php?id=<?= (int)$visita["id_visita"] ?>&amp;perfil=funcionario">Abrir visita e mensagens</a>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
