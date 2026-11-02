<?php
require_once "siteLayout.php";

$c = conectar();
$erro = "";
$funcionarioAtivo = false;
$idFunc = (int)($_SESSION["func_id"] ?? 0);

if ($idFunc > 0) {
    $st = $c->prepare("SELECT ativo_func FROM funcionarios WHERE id_func = ?");
    if (!$st) {
        error_log("Erro ao verificar acesso à edição da página Sobre: " . $c->error);
        $c->close();
        http_response_code(500);
        exit("Não foi possível verificar seu acesso.");
    }
    $st->bind_param("i", $idFunc);
    $st->execute();
    $funcionario = $st->get_result()->fetch_assoc();
    $st->close();
    $funcionarioAtivo = $funcionario && (int)$funcionario["ativo_func"] === 1;
    if (!$funcionarioAtivo) {
        unset($_SESSION["func_id"]);
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$funcionarioAtivo) {
        http_response_code(403);
        $erro = "Somente funcionários ativos podem editar esta página.";
    } elseif (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente novamente.";
    } else {
        $titulo = trim($_POST["titulo"] ?? "");
        $subtitulo = trim($_POST["subtitulo"] ?? "");
        $historia = trim($_POST["historia"] ?? "");
        $missao = trim($_POST["missao"] ?? "");
        $valores = trim($_POST["valores"] ?? "");

        if ($titulo === "" || mb_strlen($titulo) > 120 || $subtitulo === "" || mb_strlen($subtitulo) > 255) {
            $erro = "Informe um título de até 120 caracteres e um subtítulo de até 255 caracteres.";
        } elseif ($historia === "" || mb_strlen($historia) > 10000 || $missao === "" || mb_strlen($missao) > 3000 || $valores === "" || mb_strlen($valores) > 3000) {
            $erro = "Preencha história, missão e valores respeitando os limites indicados.";
        } else {
            $st = $c->prepare(
                "UPDATE pagina_sobre
                 SET titulo = ?, subtitulo = ?, historia = ?, missao = ?, valores = ?, atualizado_por = ?
                 WHERE id_pagina = 1"
            );
            if (!$st) {
                error_log("Erro ao preparar atualização da página Sobre: " . $c->error);
                $erro = "Não foi possível salvar o conteúdo. Confirme se a migração do painel foi executada.";
            } else {
                $st->bind_param("sssssi", $titulo, $subtitulo, $historia, $missao, $valores, $idFunc);
                if ($st->execute()) {
                    if ($st->affected_rows === 0) {
                        $st->close();
                        $st = $c->prepare(
                            "INSERT INTO pagina_sobre (id_pagina, titulo, subtitulo, historia, missao, valores, atualizado_por)
                             VALUES (1, ?, ?, ?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE titulo = VALUES(titulo), subtitulo = VALUES(subtitulo),
                             historia = VALUES(historia), missao = VALUES(missao), valores = VALUES(valores),
                             atualizado_por = VALUES(atualizado_por)"
                        );
                        if (!$st) {
                            error_log("Erro ao preparar criação do conteúdo Sobre: " . $c->error);
                            $erro = "Não foi possível salvar o conteúdo.";
                        } else {
                            $st->bind_param("sssssi", $titulo, $subtitulo, $historia, $missao, $valores, $idFunc);
                            if (!$st->execute()) {
                                error_log("Erro ao criar conteúdo Sobre: " . $st->error);
                                $erro = "Não foi possível salvar o conteúdo.";
                            }
                            $st->close();
                        }
                    } else {
                        $st->close();
                    }
                    if ($erro === "") {
                        $c->close();
                        flash("ok", "Página Sobre atualizada.");
                        header("Location: Sobre.php?perfil=funcionario");
                        exit();
                    }
                } else {
                    error_log("Erro ao salvar conteúdo Sobre: " . $st->error);
                    $st->close();
                    $erro = "Não foi possível salvar o conteúdo.";
                }
            }
        }
    }
}

$r = $c->query(
    "SELECT p.*, f.nome_func AS nome_editor
     FROM pagina_sobre p
     LEFT JOIN funcionarios f ON f.id_func = p.atualizado_por
     WHERE p.id_pagina = 1"
);
if (!$r) {
    error_log("Erro ao consultar página Sobre: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar a página Sobre. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis.");
}
$sobre = $r->fetch_assoc();
$c->close();
if (!$sobre) {
    http_response_code(500);
    exit("Conteúdo não encontrado. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis.");
}

site_topo("Sobre nós", "sobre");
?>
<div class="pagina-topo">
  <span class="eyebrow small">Conheça a Velmora</span>
  <h1><?= e($sobre["titulo"]) ?></h1>
  <p><?= e($sobre["subtitulo"]) ?></p>
</div>
<?php if ($erro): ?><?= alerta("erro", $erro) ?><?php endif; ?>
<section class="sobre-conteudo">
  <article class="painel glass">
    <span class="eyebrow small">Nossa história</span>
    <p><?= nl2br(e($sobre["historia"])) ?></p>
  </article>
  <div class="sobre-duas-colunas">
    <article class="painel glass">
      <span class="eyebrow small">Nossa missão</span>
      <p><?= nl2br(e($sobre["missao"])) ?></p>
    </article>
    <article class="painel glass">
      <span class="eyebrow small">Nossos valores</span>
      <p><?= nl2br(e($sobre["valores"])) ?></p>
    </article>
  </div>
  <?php if ($sobre["atualizado_em"]): ?><p class="sobre-atualizacao">Conteúdo atualizado em <?= e(date("d/m/Y", strtotime($sobre["atualizado_em"]))) ?><?= $sobre["nome_editor"] ? " por " . e($sobre["nome_editor"]) : "" ?>.</p><?php endif; ?>
</section>

<?php if ($funcionarioAtivo): ?>
<form method="post" class="painel glass func-form sobre-edicao">
  <input type="hidden" name="perfil" value="funcionario">
  <span class="eyebrow small">Área da equipe</span><h2>Editar “Sobre nós”</h2>
  <?= csrf_campo() ?>
  <div class="input-group"><label for="titulo">Título</label><input id="titulo" name="titulo" maxlength="120" value="<?= e($sobre["titulo"]) ?>" required></div>
  <div class="input-group"><label for="subtitulo">Subtítulo</label><input id="subtitulo" name="subtitulo" maxlength="255" value="<?= e($sobre["subtitulo"]) ?>" required></div>
  <div class="input-group"><label for="historia">Nossa história</label><textarea id="historia" name="historia" rows="6" maxlength="10000" required><?= e($sobre["historia"]) ?></textarea></div>
  <div class="input-group"><label for="missao">Nossa missão</label><textarea id="missao" name="missao" rows="4" maxlength="3000" required><?= e($sobre["missao"]) ?></textarea></div>
  <div class="input-group"><label for="valores">Nossos valores</label><textarea id="valores" name="valores" rows="4" maxlength="3000" required><?= e($sobre["valores"]) ?></textarea></div>
  <button class="btn btn-gold" type="submit">Salvar conteúdo</button>
</form>
<?php endif; ?>
<?php site_rodape(); ?>
