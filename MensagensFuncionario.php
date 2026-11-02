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
    error_log("Erro ao consultar funcionário no atendimento: " . $c->error);
    http_response_code(500);
    exit("Não foi possível carregar o atendimento.");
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

$erro = "";
$respostaRascunho = "";
$idContatoRascunho = 0;
$podeResponder = funcionario_pode_operar_agora((int)$funcionario["nivel_cargo"]);
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idContato = (int)($_POST["id_contato"] ?? 0);
    $resposta = trim($_POST["resposta"] ?? "");
    $respostaRascunho = $resposta;
    $idContatoRascunho = $idContato;
    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente novamente.";
    } elseif (!$podeResponder) {
        $erro = "As respostas só podem ser enviadas durante o horário de atendimento: " . horario_atendimento_texto();
    } elseif ($idContato < 1 || $resposta === "" || mb_strlen($resposta) > 3000) {
        $erro = "Escreva uma resposta de até 3000 caracteres.";
    } else {
        $st = $c->prepare("SELECT id_contato FROM contatos WHERE id_contato = ?");
        if (!$st) {
            error_log("Erro ao verificar mensagem para resposta: " . $c->error);
            $erro = "Não foi possível abrir essa mensagem.";
        } else {
            $st->bind_param("i", $idContato);
            $st->execute();
            $existe = $st->get_result()->num_rows > 0;
            $st->close();
            if (!$existe) {
                $erro = "Mensagem não encontrada.";
            } else {
                $insert = $c->prepare("INSERT INTO respostas_contatos (id_contato, id_func, resposta) VALUES (?, ?, ?)");
                $update = $c->prepare("UPDATE contatos SET status_contato = 'respondida' WHERE id_contato = ?");
                if (!$insert || !$update) {
                    if ($insert) $insert->close();
                    if ($update) $update->close();
                    error_log("Erro ao preparar resposta de contato: " . $c->error);
                    $erro = "Não foi possível preparar a resposta.";
                } else {
                    $insert->bind_param("iis", $idContato, $idFunc, $resposta);
                    $update->bind_param("i", $idContato);
                    $c->begin_transaction();
                    if (!$insert->execute() || !$update->execute() || !$c->commit()) {
                        $c->rollback();
                        error_log("Erro ao salvar resposta do atendimento: " . $c->error . " " . $insert->error . " " . $update->error);
                        $erro = "Não foi possível salvar a resposta.";
                    } else {
                        $insert->close();
                        $update->close();
                        $c->close();
                        flash("ok", "Resposta enviada. Ela já aparece na área logada do cliente.");
                        header("Location: MensagensFuncionario.php");
                        exit();
                    }
                    $insert->close();
                    $update->close();
                }
            }
        }
    }
}

$contatos = [];
$r = $c->query(
    "SELECT id_contato, id_usu, nome_contato, email_contato, telefone_contato,
            assunto_contato, mensagem_contato, status_contato, criado_em
     FROM contatos
     ORDER BY CASE WHEN status_contato = 'nova' THEN 0 ELSE 1 END, criado_em DESC
     LIMIT 100"
);
if (!$r) {
    error_log("Erro ao carregar caixa de mensagens: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar as mensagens.");
}
$idsContato = [];
while ($row = $r->fetch_assoc()) {
    $row["respostas"] = [];
    $contatos[(int)$row["id_contato"]] = $row;
    $idsContato[] = (int)$row["id_contato"];
}
if ($idsContato) {
    $respostas = $c->query(
        "SELECT r.id_contato, r.resposta, r.criado_em, f.nome_func
         FROM respostas_contatos r
         JOIN funcionarios f ON f.id_func = r.id_func
         WHERE r.id_contato IN (" . implode(",", $idsContato) . ")
         ORDER BY r.criado_em, r.id_resposta"
    );
    if (!$respostas) {
        error_log("Erro ao carregar respostas anteriores: " . $c->error);
        $c->close();
        http_response_code(500);
        exit("Não foi possível carregar as respostas.");
    }
    while ($row = $respostas->fetch_assoc()) {
        $contatos[(int)$row["id_contato"]]["respostas"][] = $row;
    }
}
$c->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mensagens — Velmora Imóveis</title>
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
    <nav class="func-nav" aria-label="Navegação do painel"><a href="PainelFuncionario.php">Painel</a><a href="VisitasFuncionario.php">Visitas</a><a href="PerfilFuncionario.php">Meu perfil</a><a href="logoutFuncionario.php">Sair</a></nav>
  </div>
</header>
<main class="container painel-func">
  <div class="pagina-topo">
    <span class="eyebrow small">Atendimento · <?= e($funcionario["nome_func"]) ?></span>
    <h1>Mensagens dos <em>clientes</em></h1>
    <p>As respostas ficam registradas na conta do cliente. Mensagens enviadas sem login podem ser encontradas pela conta que usa o mesmo e-mail cadastrado.</p>
  </div>
  <aside class="aviso-horario glass <?= $podeResponder ? "aberto" : "fechado" ?>" role="status">
    <strong><?= $podeResponder ? "Respostas liberadas" : "Atendimento fechado" ?></strong>
    <p>Horário: <?= e(horario_atendimento_texto()) ?><?php if ((int)$funcionario["nivel_cargo"] >= 60): ?> Seu cargo permite responder também fora desse horário.<?php else: ?> Fora desse horário, as respostas ficam disponíveis para envio no próximo expediente.<?php endif; ?></p>
  </aside>
  <?php if (!empty($_SESSION["flash"])): ?><?= alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]) ?><?php unset($_SESSION["flash"]); ?><?php endif; ?>
  <?php if ($erro): ?><?= alerta("erro", $erro) ?><?php endif; ?>
  <?php if (!$contatos): ?>
    <section class="painel glass"><p class="muted">Não há mensagens recebidas.</p></section>
  <?php else: ?>
    <section class="func-lista-mensagens">
    <?php foreach ($contatos as $contato): ?>
      <article class="painel glass func-mensagem" id="mensagem-<?= (int)$contato["id_contato"] ?>">
        <div class="func-mensagem-topo">
          <div><strong><?= e($contato["nome_contato"]) ?></strong><small><a href="mailto:<?= e($contato["email_contato"]) ?>"><?= e($contato["email_contato"]) ?></a><?php if ($contato["telefone_contato"]): ?> · <?= e($contato["telefone_contato"]) ?><?php endif; ?></small></div>
          <span class="status"><?= e(ucfirst($contato["status_contato"])) ?></span>
        </div>
        <p><b><?= e($contato["assunto_contato"]) ?></b> · <?= e(date("d/m/Y H:i", strtotime($contato["criado_em"]))) ?></p>
        <p class="func-texto-mensagem"><?= nl2br(e($contato["mensagem_contato"])) ?></p>
        <?php foreach ($contato["respostas"] as $item): ?>
          <div class="func-resposta"><strong>Resposta de <?= e($item["nome_func"]) ?></strong><small><?= e(date("d/m/Y H:i", strtotime($item["criado_em"]))) ?></small><p><?= nl2br(e($item["resposta"])) ?></p></div>
        <?php endforeach; ?>
        <form method="post" class="func-form func-responder">
          <?= csrf_campo() ?>
          <input type="hidden" name="id_contato" value="<?= (int)$contato["id_contato"] ?>">
          <div class="input-group"><label for="resposta-<?= (int)$contato["id_contato"] ?>">Responder</label><textarea id="resposta-<?= (int)$contato["id_contato"] ?>" name="resposta" maxlength="3000" rows="4" required <?= !$podeResponder ? "disabled" : "" ?>><?= $idContatoRascunho === (int)$contato["id_contato"] ? e($respostaRascunho) : "" ?></textarea></div>
          <button class="btn btn-gold" type="submit" <?= !$podeResponder ? "disabled" : "" ?>>Enviar resposta</button>
        </form>
      </article>
    <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
