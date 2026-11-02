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
    error_log("Erro ao verificar permissão para perfil da equipe: " . $c->error);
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
$nivelAtor = (int)$ator["nivel_cargo"];
if ($nivelAtor < 60) {
    $c->close();
    http_response_code(403);
    exit("A consulta dos perfis da equipe é restrita a Dono, Diretor e Gerente.");
}

$idAlvo = (int)($_GET["id"] ?? $_POST["id_func"] ?? 0);
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente novamente.";
    } else {
        $st = $c->prepare(
            "SELECT f.foto_func, ca.nivel_cargo
             FROM funcionarios f
             JOIN cargos ca ON ca.id_cargo = f.id_cargo
             WHERE f.id_func = ?"
        );
        if (!$st) {
            error_log("Erro ao validar funcionário a editar: " . $c->error);
            $erro = "Não foi possível verificar o funcionário.";
        } else {
            $st->bind_param("i", $idAlvo);
            $st->execute();
            $alvoAntes = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$alvoAntes) {
                $erro = "Funcionário não encontrado.";
            } elseif ((int)$alvoAntes["nivel_cargo"] >= $nivelAtor || $idAlvo === $idFunc) {
                http_response_code(403);
                $erro = "Você só pode gerenciar funcionários em cargos abaixo do seu.";
            } else {
                $acao = $_POST["acao"] ?? "";
                if ($acao === "atualizar_funcionario") {
                    $nome = trim($_POST["nome_func"] ?? "");
                    $email = trim($_POST["email_func"] ?? "");
                    $telefone = trim($_POST["telefone_func"] ?? "");
                    $cpfDigitado = trim($_POST["cpf_func"] ?? "");
                    $cpf = $cpfDigitado === "" ? false : cpf_funcionario_valido($cpfDigitado);
                    $idCargoNovo = (int)($_POST["id_cargo"] ?? 0);

                    if ($nome === "" || mb_strlen($nome) > 100) {
                        $erro = "Informe um nome válido de até 100 caracteres.";
                    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                        $erro = "Informe um e-mail válido.";
                    } elseif (mb_strlen($telefone) > 20) {
                        $erro = "O telefone deve ter no máximo 20 caracteres.";
                    } elseif ($cpf === false) {
                        $erro = "Informe um CPF válido.";
                    } else {
                        $cargoSt = $c->prepare("SELECT nivel_cargo FROM cargos WHERE id_cargo = ?");
                        if (!$cargoSt) {
                            error_log("Erro ao validar cargo do funcionário: " . $c->error);
                            $erro = "Não foi possível validar o cargo.";
                        } else {
                            $cargoSt->bind_param("i", $idCargoNovo);
                            $cargoSt->execute();
                            $cargo = $cargoSt->get_result()->fetch_assoc();
                            $cargoSt->close();
                            if (!$cargo || (int)$cargo["nivel_cargo"] >= $nivelAtor) {
                                $erro = "Você só pode atribuir cargos abaixo do seu nível.";
                            } else {
                                $foto = salvar_foto_funcionario($_FILES["foto_func"] ?? []);
                                if ($foto["erro"]) {
                                    $erro = $foto["erro"];
                                } else {
                                    $fotoNova = $foto["caminho"] ?: $alvoAntes["foto_func"];
                                    $st = $c->prepare(
                                        "UPDATE funcionarios
                                         SET nome_func = ?, email_func = ?, telefone_func = ?, cpf_func = ?,
                                             foto_func = ?, id_cargo = ?
                                         WHERE id_func = ?"
                                    );
                                    if (!$st) {
                                        if ($foto["caminho"]) remover_foto_funcionario($foto["caminho"]);
                                        error_log("Erro ao preparar atualização do funcionário: " . $c->error);
                                        $erro = "Não foi possível atualizar o funcionário.";
                                    } else {
                                        $st->bind_param("sssssii", $nome, $email, $telefone, $cpf, $fotoNova, $idCargoNovo, $idAlvo);
                                        if ($st->execute()) {
                                            $st->close();
                                            if ($foto["caminho"] && $alvoAntes["foto_func"]) {
                                                remover_foto_funcionario($alvoAntes["foto_func"]);
                                            }
                                            $c->close();
                                            flash("ok", "Dados do funcionário atualizados.");
                                            header("Location: PerfilEquipe.php?id=" . $idAlvo);
                                            exit();
                                        }
                                        if ($foto["caminho"]) remover_foto_funcionario($foto["caminho"]);
                                        if ($st->errno === 1062) {
                                            $erro = "Esse e-mail ou CPF já está sendo usado por outra pessoa.";
                                        } else {
                                            error_log("Erro ao atualizar funcionário: " . $st->error);
                                            $erro = "Não foi possível atualizar o funcionário.";
                                        }
                                        $st->close();
                                    }
                                }
                            }
                        }
                    }
                } elseif ($acao === "alternar_ativo") {
                    $ativo = (int)($_POST["ativo_func"] ?? 0) === 1 ? 1 : 0;
                    $st = $c->prepare("UPDATE funcionarios SET ativo_func = ? WHERE id_func = ?");
                    if (!$st) {
                        error_log("Erro ao preparar alteração de disponibilidade: " . $c->error);
                        $erro = "Não foi possível atualizar a disponibilidade.";
                    } else {
                        $st->bind_param("ii", $ativo, $idAlvo);
                        if ($st->execute()) {
                            $st->close();
                            $c->close();
                            flash("ok", $ativo ? "Funcionário reativado." : "Funcionário marcado como indisponível.");
                            header("Location: PerfilEquipe.php?id=" . $idAlvo);
                            exit();
                        }
                        error_log("Erro ao alterar disponibilidade: " . $st->error);
                        $st->close();
                        $erro = "Não foi possível atualizar a disponibilidade.";
                    }
                } elseif ($acao === "excluir_funcionario") {
                    $st = $c->prepare("SELECT COUNT(*) AS total FROM respostas_contatos WHERE id_func = ?");
                    if (!$st) {
                        error_log("Erro ao verificar histórico de respostas do funcionário: " . $c->error);
                        $erro = "Não foi possível verificar o histórico do funcionário.";
                    } else {
                        $st->bind_param("i", $idAlvo);
                        $st->execute();
                        $temRespostas = (int)$st->get_result()->fetch_assoc()["total"] > 0;
                        $st->close();
                        if ($temRespostas) {
                            $erro = "Este funcionário possui respostas registradas. Marque-o como indisponível para preservar o histórico.";
                        } else {
                            $st = $c->prepare("DELETE FROM funcionarios WHERE id_func = ?");
                            if (!$st) {
                                error_log("Erro ao preparar exclusão de funcionário: " . $c->error);
                                $erro = "Não foi possível excluir o funcionário.";
                            } else {
                                $st->bind_param("i", $idAlvo);
                                if ($st->execute()) {
                                    $st->close();
                                    remover_foto_funcionario($alvoAntes["foto_func"]);
                                    $c->close();
                                    flash("ok", "Funcionário excluído.");
                                    header("Location: FuncionariosFuncionario.php");
                                    exit();
                                }
                                error_log("Erro ao excluir funcionário: " . $st->error);
                                $st->close();
                                $erro = "Não foi possível excluir o funcionário.";
                            }
                        }
                    }
                } else {
                    $erro = "Ação inválida.";
                }
            }
        }
    }
}

$st = $c->prepare(
    "SELECT f.id_func, f.nome_func, f.email_func, f.telefone_func, f.cpf_func,
            f.foto_func, f.ativo_func, f.criado_em, f.ultimo_login, f.id_cargo,
            ca.nome_cargo, ca.nivel_cargo, criador.nome_func AS nome_criador
     FROM funcionarios f
     JOIN cargos ca ON ca.id_cargo = f.id_cargo
     LEFT JOIN funcionarios criador ON criador.id_func = f.criado_por
     WHERE f.id_func = ?"
);
if (!$st) {
    error_log("Erro ao consultar dados do funcionário: " . $c->error);
    $c->close();
    http_response_code(500);
    exit("Não foi possível carregar o perfil do funcionário. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis e confira o log do PHP.");
}
$st->bind_param("i", $idAlvo);
$st->execute();
$membro = $st->get_result()->fetch_assoc();
$st->close();
if (!$membro) {
    $c->close();
    http_response_code(404);
    exit("Funcionário não encontrado.");
}

$podeGerenciar = (int)$membro["nivel_cargo"] < $nivelAtor && $idAlvo !== $idFunc;
$cargos = [];
if ($podeGerenciar) {
    $st = $c->prepare("SELECT id_cargo, nome_cargo FROM cargos WHERE nivel_cargo < ? ORDER BY nivel_cargo DESC");
    if (!$st) {
        error_log("Erro ao carregar cargos para edição: " . $c->error);
        $c->close();
        http_response_code(500);
        exit("Não foi possível carregar os cargos.");
    }
    $st->bind_param("i", $nivelAtor);
    $st->execute();
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) {
        $cargos[] = $row;
    }
    $st->close();
}
$c->close();

$cpf = $membro["cpf_func"]
    ? substr($membro["cpf_func"], 0, 3) . "." . substr($membro["cpf_func"], 3, 3) . "." . substr($membro["cpf_func"], 6, 3) . "-" . substr($membro["cpf_func"], 9, 2)
    : "Não informado";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Perfil de funcionário — Velmora Imóveis</title>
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
    <nav class="func-nav" aria-label="Navegação do painel"><a href="FuncionariosFuncionario.php">Equipe</a><a href="PainelFuncionario.php">Painel</a><a href="logoutFuncionario.php">Sair</a></nav>
  </div>
</header>
<main class="container painel-func">
  <a class="link-arrow" href="FuncionariosFuncionario.php">← Voltar à equipe</a>
  <?php if (!empty($_SESSION["flash"])): ?><?= alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]) ?><?php unset($_SESSION["flash"]); ?><?php endif; ?>
  <?php if ($erro): ?><?= alerta("erro", $erro) ?><?php endif; ?>
  <section class="painel glass func-perfil-equipe">
    <?php if ($membro["foto_func"]): ?>
      <img class="func-foto func-foto-grande" src="FotoFuncionario.php?id=<?= (int)$membro["id_func"] ?>" alt="Foto de <?= e($membro["nome_func"]) ?>">
    <?php else: ?>
      <span class="func-foto func-foto-grande func-foto-vazia" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($membro["nome_func"], 0, 1))) ?></span>
    <?php endif; ?>
    <div><span class="eyebrow small"><?= e($membro["nome_cargo"]) ?></span><h1><?= e($membro["nome_func"]) ?></h1><span class="status"><?= (int)$membro["ativo_func"] ? "Ativo" : "Indisponível" ?></span></div>
  </section>
  <section class="painel glass">
    <h2>Dados do funcionário</h2>
    <dl class="func-dados">
      <div><dt>E-mail</dt><dd><a href="mailto:<?= e($membro["email_func"]) ?>"><?= e($membro["email_func"]) ?></a></dd></div>
      <div><dt>Telefone</dt><dd><?php if ($membro["telefone_func"]): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $membro["telefone_func"])) ?>"><?= e($membro["telefone_func"]) ?></a><?php else: ?>Não informado<?php endif; ?></dd></div>
      <div><dt>CPF</dt><dd><?= e($cpf) ?></dd></div>
      <div><dt>Cadastrado em</dt><dd><?= e(date("d/m/Y H:i", strtotime($membro["criado_em"]))) ?></dd></div>
      <div><dt>Último acesso</dt><dd><?= $membro["ultimo_login"] ? e(date("d/m/Y H:i", strtotime($membro["ultimo_login"]))) : "Ainda não acessou" ?></dd></div>
      <div><dt>Cadastrado por</dt><dd><?= e($membro["nome_criador"] ?: "Cadastro inicial") ?></dd></div>
    </dl>
  </section>
  <?php if ($podeGerenciar): ?>
    <form method="post" enctype="multipart/form-data" class="painel glass func-form">
      <h2>Editar dados e cargo</h2>
      <?= csrf_campo() ?><input type="hidden" name="acao" value="atualizar_funcionario"><input type="hidden" name="id_func" value="<?= (int)$membro["id_func"] ?>">
      <div class="input-row">
        <div class="input-group"><label for="nome_func">Nome</label><input id="nome_func" name="nome_func" value="<?= e($membro["nome_func"]) ?>" maxlength="100" required></div>
        <div class="input-group"><label for="email_func">E-mail</label><input id="email_func" name="email_func" type="email" value="<?= e($membro["email_func"]) ?>" maxlength="150" required></div>
      </div>
      <div class="input-row">
        <div class="input-group"><label for="telefone_func">Telefone</label><input id="telefone_func" name="telefone_func" value="<?= e($membro["telefone_func"]) ?>" maxlength="20"></div>
        <div class="input-group"><label for="cpf_func">CPF</label><input id="cpf_func" name="cpf_func" value="<?= $membro["cpf_func"] ? e(substr($membro["cpf_func"], 0, 3) . "." . substr($membro["cpf_func"], 3, 3) . "." . substr($membro["cpf_func"], 6, 3) . "-" . substr($membro["cpf_func"], 9, 2)) : "" ?>" inputmode="numeric" maxlength="14" required></div>
      </div>
      <div class="input-row">
        <div class="input-group"><label for="id_cargo">Cargo (apenas abaixo do seu)</label><select id="id_cargo" name="id_cargo" required><?php foreach ($cargos as $cargo): ?><option value="<?= (int)$cargo["id_cargo"] ?>" <?= (int)$membro["id_cargo"] === (int)$cargo["id_cargo"] ? "selected" : "" ?>><?= e($cargo["nome_cargo"]) ?></option><?php endforeach; ?></select></div>
        <div class="input-group"><label for="foto_func">Substituir foto (opcional)</label><input id="foto_func" name="foto_func" type="file" accept="image/jpeg,image/png,image/webp"></div>
      </div>
      <button class="btn btn-gold" type="submit">Salvar alterações</button>
    </form>
    <section class="painel glass func-gestao">
      <h2>Acesso e desligamento</h2>
      <p class="muted">Marcar como indisponível bloqueia o login sem apagar o histórico. A exclusão permanente só é possível sem respostas registradas.</p>
      <form method="post" class="func-inline-form">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="alternar_ativo"><input type="hidden" name="id_func" value="<?= (int)$membro["id_func"] ?>"><input type="hidden" name="ativo_func" value="<?= (int)!$membro["ativo_func"] ?>">
        <button class="btn <?= (int)$membro["ativo_func"] ? "btn-outline" : "btn-gold" ?>" type="submit"><?= (int)$membro["ativo_func"] ? "Marcar indisponível" : "Reativar funcionário" ?></button>
      </form>
      <form method="post" class="func-inline-form" onsubmit="return confirm('Excluir permanentemente este funcionário? Esta ação não pode ser desfeita.');">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="excluir_funcionario"><input type="hidden" name="id_func" value="<?= (int)$membro["id_func"] ?>">
        <button class="btn btn-danger" type="submit">Excluir permanentemente</button>
      </form>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
