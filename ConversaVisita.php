<?php
require_once "funcoes.php";

$ehFuncionario = func_logado();
if (!$ehFuncionario && !logado()) {
    header("Location: Login.php");
    exit();
}

$c = conectar();
$idVisita = (int)($_GET["id"] ?? $_POST["id_visita"] ?? 0);
$erro = "";
$rascunho = "";
$idFunc = 0;
$idUsu = 0;
$podeEnviar = true;

if ($ehFuncionario) {
    $idFunc = (int)$_SESSION["func_id"];
    $st = $c->prepare(
        "SELECT f.nome_func, f.ativo_func, ca.nivel_cargo
         FROM funcionarios f
         JOIN cargos ca ON ca.id_cargo = f.id_cargo
         WHERE f.id_func = ?"
    );
    if (!$st) {
        error_log("Erro ao consultar funcionário da conversa de visita: " . $c->error);
        http_response_code(500);
        exit("Não foi possível verificar seu acesso.");
    }
    $st->bind_param("i", $idFunc);
    $st->execute();
    $ator = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$ator || !(int)$ator["ativo_func"]) {
        unset($_SESSION["func_id"]);
        $c->close();
        header("Location: LoginFuncionario.php");
        exit();
    }
    $podeEnviar = funcionario_pode_operar_agora((int)$ator["nivel_cargo"]);
} else {
    $idUsu = (int)$_SESSION["id_usu"];
}

$st = $c->prepare(
    "SELECT v.id_visita, v.id_usu, v.data_visita, v.hora_visita, v.status_visita,
            v.criado_em, v.mensagem_visita, u.nome_usu, u.email_usu, u.telefone_usu,
            i.titulo_imovel, i.local_imovel, i.tipo_imovel, i.preco_imovel
     FROM visitas v
     JOIN usuarios u ON u.id_usu = v.id_usu
     JOIN imoveis i ON i.id_imovel = v.id_imovel
     WHERE v.id_visita = ?"
);
if (!$st) {
    error_log("Erro ao preparar consulta da conversa da visita: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível abrir a visita.");
}
$st->bind_param("i", $idVisita);
if (!$st->execute()) {
    error_log("Erro ao consultar visita para conversa: " . $st->error);
    $st->close();
    $c->close();
    http_response_code(500);
    exit("Não foi possível abrir a visita.");
}
$visita = $st->get_result()->fetch_assoc();
$st->close();

if (!$visita || (!$ehFuncionario && (int)$visita["id_usu"] !== $idUsu)) {
    $c->close();
    http_response_code(404);
    exit("Visita não encontrada.");
}

if (isset($_GET["poll"])) {
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    $desdeId = max(0, (int)($_GET["desde"] ?? 0));
    $st = $c->prepare(
        "SELECT r.id_resposta, r.id_func, r.resposta, r.criado_em,
                f.nome_func, u.nome_usu
         FROM respostas_visitas r
         LEFT JOIN funcionarios f ON f.id_func = r.id_func
         LEFT JOIN usuarios u ON u.id_usu = r.id_usu
         WHERE r.id_visita = ? AND r.id_resposta > ?
         ORDER BY r.id_resposta"
    );
    if (!$st) {
        error_log("Erro ao preparar atualização da conversa: " . $c->error);
        http_response_code(500);
        echo json_encode(["erro" => "Não foi possível atualizar as mensagens."]);
        $c->close();
        exit();
    }
    $st->bind_param("ii", $idVisita, $desdeId);
    if (!$st->execute()) {
        error_log("Erro ao atualizar conversa da visita: " . $st->error);
        http_response_code(500);
        echo json_encode(["erro" => "Não foi possível atualizar as mensagens."]);
        $st->close();
        $c->close();
        exit();
    }
    $novasMensagens = [];
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) {
        $novasMensagens[] = [
            "id" => (int)$row["id_resposta"],
            "equipe" => $row["id_func"] !== null,
            "autor" => $row["id_func"] !== null ? ($row["nome_func"] ?? "Equipe") : ($row["nome_usu"] ?? "Cliente"),
            "data" => date("d/m/Y H:i", strtotime($row["criado_em"])),
            "texto" => $row["resposta"],
        ];
    }
    $st->close();
    $c->close();
    echo json_encode(["mensagens" => $novasMensagens], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";
    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente novamente.";
    } elseif (!$podeEnviar) {
        http_response_code(403);
        $erro = "Alterações disponíveis durante o horário de atendimento: " . horario_atendimento_texto();
    } elseif ($ehFuncionario && $acao === "atualizar_visita") {
        $novoStatus = $_POST["status_visita"] ?? "";
        if (!in_array($novoStatus, ["confirmada", "cancelada", "realizada"], true)) {
            $erro = "Status de visita inválido.";
        } else {
            $st = $c->prepare(
                "UPDATE visitas SET status_visita = ?
                 WHERE id_visita = ?
                   AND (
                       (? = 'confirmada' AND status_visita = 'agendada')
                       OR (? = 'cancelada' AND status_visita IN ('agendada', 'confirmada'))
                       OR (? = 'realizada' AND status_visita = 'confirmada')
                   )"
            );
            if (!$st) {
                error_log("Erro ao preparar atualização de status da visita: " . $c->error);
                $erro = "Não foi possível atualizar a visita.";
            } else {
                $st->bind_param("sisss", $novoStatus, $idVisita, $novoStatus, $novoStatus, $novoStatus);
                if ($st->execute() && $st->affected_rows > 0) {
                    $st->close();
                    $c->close();
                    flash("ok", "Status da visita atualizado.");
                    header("Location: ConversaVisita.php?id=" . $idVisita . ($ehFuncionario ? "&perfil=funcionario" : ""));
                    exit();
                }
                if ($st->errno) {
                    error_log("Erro ao atualizar status da visita: " . $st->error);
                }
                $st->close();
                $erro = "Não foi possível atualizar a visita. Confira o status atual.";
            }
        }
    } elseif ($acao !== "mensagem") {
        $erro = "Ação inválida.";
    } else {
        $mensagem = trim($_POST["mensagem"] ?? "");
        $rascunho = $mensagem;
        if ($mensagem === "" || mb_strlen($mensagem) > 3000) {
            $erro = "Escreva uma mensagem de até 3000 caracteres.";
        } else {
            if ($ehFuncionario) {
                $st = $c->prepare("INSERT INTO respostas_visitas (id_visita, id_func, resposta) VALUES (?, ?, ?)");
                if ($st) {
                    $st->bind_param("iis", $idVisita, $idFunc, $mensagem);
                }
            } else {
                $st = $c->prepare("INSERT INTO respostas_visitas (id_visita, id_usu, resposta) VALUES (?, ?, ?)");
                if ($st) {
                    $st->bind_param("iis", $idVisita, $idUsu, $mensagem);
                }
            }

            if (!$st) {
                error_log("Erro ao preparar envio na conversa da visita: " . $c->error);
                $erro = "A conversa ainda não está configurada. Execute migracao_conversa_visitas.sql no banco velmoraimoveis.";
            } elseif ($st->execute()) {
                $st->close();
                $c->close();
                flash("ok", "Mensagem enviada.");
                header("Location: ConversaVisita.php?id=" . $idVisita . ($ehFuncionario ? "&perfil=funcionario" : ""));
                exit();
            } else {
                error_log("Erro ao salvar mensagem na conversa da visita: " . $st->error);
                $st->close();
                $erro = "Não foi possível enviar a mensagem.";
            }
        }
    }
}

$st = $c->prepare(
    "SELECT r.id_resposta, r.id_func, r.id_usu, r.resposta, r.criado_em,
            f.nome_func, u.nome_usu
     FROM respostas_visitas r
     LEFT JOIN funcionarios f ON f.id_func = r.id_func
     LEFT JOIN usuarios u ON u.id_usu = r.id_usu
     WHERE r.id_visita = ?
     ORDER BY r.criado_em, r.id_resposta"
);
if (!$st) {
    error_log("Erro ao preparar leitura da conversa da visita: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("A conversa ainda não está configurada. Execute migracao_conversa_visitas.sql no banco velmoraimoveis.");
}
$st->bind_param("i", $idVisita);
if (!$st->execute()) {
    error_log("Erro ao ler conversa da visita: " . $st->error);
    $st->close();
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar as mensagens da visita.");
}
$mensagens = [];
$r = $st->get_result();
while ($row = $r->fetch_assoc()) {
    $mensagens[] = $row;
}
$st->close();
$c->close();

$rotulos = ["agendada" => "Aguardando confirmação", "confirmada" => "Confirmada", "cancelada" => "Cancelada", "realizada" => "Realizada"];
$voltar = $ehFuncionario ? "VisitasFuncionario.php" : "Visitas.php";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Conversa da visita — Velmora Imóveis</title>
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
    <a href="<?= $ehFuncionario ? "PainelFuncionario.php" : "Visitas.php" ?>" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width:150px;height:78px;object-fit:contain"></a>
    <nav class="conversa-nav <?= $ehFuncionario ? "func-nav" : "" ?>" aria-label="Navegação">
      <?php if ($ehFuncionario): ?>
        <a href="PainelFuncionario.php">Painel</a><a href="VisitasFuncionario.php">Visitas</a><a href="MensagensFuncionario.php">Mensagens</a><a href="logoutFuncionario.php">Sair</a>
      <?php else: ?>
        <a href="Visitas.php">Minhas visitas</a><a href="Mensagens.php">Mensagens</a><a href="Logout.php">Sair</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container <?= $ehFuncionario ? "painel-func" : "conversa-cliente" ?>">
  <a class="btn btn-outline btn-sm" href="<?= e($voltar) ?>">← Voltar às visitas</a>
  <div class="pagina-topo conversa-topo">
    <span class="eyebrow small">Visita · <?= e(date("d/m/Y", strtotime($visita["data_visita"]))) ?> às <?= e(substr($visita["hora_visita"], 0, 5)) ?></span>
    <h1><?= e($visita["titulo_imovel"]) ?></h1>
    <p><?= e($visita["local_imovel"]) ?> · <span class="status"><?= e($rotulos[$visita["status_visita"]] ?? $visita["status_visita"]) ?></span></p>
  </div>
  <?php if (!empty($_SESSION["flash"])): ?><?= alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]) ?><?php unset($_SESSION["flash"]); ?><?php endif; ?>
  <?php if ($erro): ?><?= alerta("erro", $erro) ?><?php endif; ?>
  <section class="painel glass conversa-detalhes">
    <h2>Detalhes da visita</h2>
    <dl class="func-dados func-dados-visita">
      <div><dt>Data e horário</dt><dd><?= e(date("d/m/Y", strtotime($visita["data_visita"]))) ?> às <?= e(substr($visita["hora_visita"], 0, 5)) ?></dd></div>
      <div><dt>Tipo e valor</dt><dd><?= e($visita["tipo_imovel"]) ?> · R$ <?= number_format((float)$visita["preco_imovel"], 2, ",", ".") ?></dd></div>
      <?php if ($ehFuncionario): ?>
        <div><dt>Cliente</dt><dd><?= e($visita["nome_usu"]) ?></dd></div>
        <div><dt>E-mail</dt><dd><a href="mailto:<?= e($visita["email_usu"]) ?>"><?= e($visita["email_usu"]) ?></a></dd></div>
        <div><dt>Telefone</dt><dd><?= e($visita["telefone_usu"] ?: "Não informado") ?></dd></div>
      <?php endif; ?>
      <div><dt>Solicitada em</dt><dd><?= e(date("d/m/Y H:i", strtotime($visita["criado_em"]))) ?></dd></div>
    </dl>
  </section>
  <?php if ($ehFuncionario && in_array($visita["status_visita"], ["agendada", "confirmada"], true)): ?>
    <section class="painel glass conversa-status">
      <h2>Atualizar visita</h2>
      <form method="post" class="func-inline-form">
        <?= csrf_campo() ?>
        <?php if ($ehFuncionario): ?><input type="hidden" name="perfil" value="funcionario"><?php endif; ?>
        <input type="hidden" name="acao" value="atualizar_visita">
        <input type="hidden" name="id_visita" value="<?= (int)$idVisita ?>">
        <?php if ($visita["status_visita"] === "agendada"): ?>
          <button class="btn btn-gold btn-sm" name="status_visita" value="confirmada" <?= !$podeEnviar ? "disabled" : "" ?>>Confirmar visita</button>
          <button class="btn btn-danger btn-sm" name="status_visita" value="cancelada" <?= !$podeEnviar ? "disabled" : "" ?>>Cancelar visita</button>
        <?php else: ?>
          <button class="btn btn-outline btn-sm" name="status_visita" value="realizada" <?= !$podeEnviar ? "disabled" : "" ?>>Marcar realizada</button>
          <button class="btn btn-danger btn-sm" name="status_visita" value="cancelada" <?= !$podeEnviar ? "disabled" : "" ?>>Cancelar visita</button>
        <?php endif; ?>
      </form>
    </section>
  <?php endif; ?>
  <section class="painel glass conversa-painel">
    <h2>Mensagens</h2>
    <div class="conversa-lista">
      <?php if ($visita["mensagem_visita"]): ?>
        <article class="conversa-mensagem cliente">
          <strong><?= e($visita["nome_usu"]) ?> · mensagem inicial</strong>
          <small><?= e(date("d/m/Y H:i", strtotime($visita["criado_em"]))) ?></small>
          <p><?= nl2br(e($visita["mensagem_visita"])) ?></p>
        </article>
      <?php endif; ?>
      <?php foreach ($mensagens as $item): ?>
        <?php $ehDaEquipe = $item["id_func"] !== null; ?>
        <article class="conversa-mensagem <?= $ehDaEquipe ? "equipe" : "cliente" ?>" data-message-id="<?= (int)$item["id_resposta"] ?>">
          <strong><?= e($ehDaEquipe ? ($item["nome_func"] ?? "Equipe") : ($item["nome_usu"] ?? "Cliente")) ?></strong>
          <small><?= e(date("d/m/Y H:i", strtotime($item["criado_em"]))) ?></small>
          <p><?= nl2br(e($item["resposta"])) ?></p>
        </article>
      <?php endforeach; ?>
      <?php if (!$visita["mensagem_visita"] && !$mensagens): ?><p class="muted">Ainda não há mensagens nesta visita.</p><?php endif; ?>
    </div>
    <p class="conversa-atualizacao" role="status" aria-live="polite"></p>
    <form method="post" class="conversa-form" data-visita-id="<?= (int)$idVisita ?>" data-ator="<?= $ehFuncionario ? "funcionario" : "cliente" ?>" data-perfil="<?= $ehFuncionario ? "funcionario" : "cliente" ?>">
      <?= csrf_campo() ?>
      <?php if ($ehFuncionario): ?><input type="hidden" name="perfil" value="funcionario"><?php endif; ?>
      <input type="hidden" name="acao" value="mensagem">
      <input type="hidden" name="id_visita" value="<?= (int)$idVisita ?>">
      <label for="mensagem">Escreva uma mensagem</label>
      <textarea id="mensagem" name="mensagem" maxlength="3000" rows="5" required <?= !$podeEnviar ? "disabled" : "" ?>><?= e($rascunho) ?></textarea>
      <?php if (!$podeEnviar): ?><small>Envio liberado durante <?= e(horario_atendimento_texto()) ?></small><?php endif; ?>
      <button type="submit" class="btn btn-gold" <?= !$podeEnviar ? "disabled" : "" ?>>Enviar mensagem</button>
    </form>
  </section>
</main>
<script>
(() => {
  const form = document.querySelector(".conversa-form");
  const campo = form?.querySelector("textarea");
  if (!form || !campo) return;

  const chave = `conversa-visita:${form.dataset.visitaId}:${form.dataset.ator}`;
  const posicaoSalva = sessionStorage.getItem(chave);
  if (posicaoSalva !== null) {
    sessionStorage.removeItem(chave);
    requestAnimationFrame(() => {
      const topoAtual = campo.getBoundingClientRect().top + window.scrollY;
      window.scrollTo(0, topoAtual - Number(posicaoSalva));
    });
  }

  form.addEventListener("submit", () => {
    sessionStorage.setItem(chave, String(campo.getBoundingClientRect().top));
  });

  const lista = document.querySelector(".conversa-lista");
  const aviso = document.querySelector(".conversa-atualizacao");
  let ultimaMensagem = Array.from(lista.querySelectorAll("[data-message-id]"))
    .reduce((maiorId, item) => Math.max(maiorId, Number(item.dataset.messageId) || 0), 0);
  const perfil = form.dataset.perfil === "funcionario" ? "&perfil=funcionario" : "";

  const atualizarMensagens = async () => {
    try {
      const resposta = await fetch(`ConversaVisita.php?id=${form.dataset.visitaId}${perfil}&poll=1&desde=${ultimaMensagem}`, {
        cache: "no-store",
        credentials: "same-origin"
      });
      if (!resposta.ok) throw new Error("Falha ao consultar as mensagens.");
      const dados = await resposta.json();
      if (!Array.isArray(dados.mensagens)) throw new Error(dados.erro || "Resposta inválida do servidor.");

      for (const mensagem of dados.mensagens) {
        if (mensagem.id <= ultimaMensagem) continue;
        const vazio = lista.querySelector(".muted");
        if (vazio) vazio.remove();
        const artigo = document.createElement("article");
        artigo.className = `conversa-mensagem ${mensagem.equipe ? "equipe" : "cliente"}`;
        artigo.dataset.messageId = String(mensagem.id);
        const autor = document.createElement("strong");
        autor.textContent = mensagem.autor;
        const data = document.createElement("small");
        data.textContent = mensagem.data;
        const texto = document.createElement("p");
        texto.textContent = mensagem.texto;
        artigo.append(autor, data, texto);
        lista.append(artigo);
        ultimaMensagem = mensagem.id;
      }
      aviso.textContent = dados.mensagens.length ? "Novas mensagens recebidas." : "";
    } catch (erro) {
      aviso.textContent = "Não foi possível atualizar as mensagens. Tentaremos novamente.";
    } finally {
      window.setTimeout(atualizarMensagens, 3000);
    }
  };
  window.setTimeout(atualizarMensagens, 3000);
})();
</script>
</body>
</html>
