<?php
require_once "funcoes.php";

if (!func_logado()) {
    header("Location: Loginfuncionario.php");
    exit();
}

$c = conectar();
$idFunc = (int)$_SESSION["func_id"];
$st = $c->prepare(
    "SELECT f.nome_func, f.email_func, f.telefone_func, f.cpf_func, f.foto_func,
            f.senha_func, f.ativo_func, ca.nome_cargo
     FROM funcionarios f
     JOIN cargos ca ON ca.id_cargo = f.id_cargo
     WHERE f.id_func = ?"
);
if (!$st) {
    error_log("Erro ao consultar perfil do funcionário: " . $c->error);
    http_response_code(500);
    exit("Não foi possível carregar o perfil do funcionário. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis e confira o log do PHP.");
}
$st->bind_param("i", $idFunc);
$st->execute();
$funcionario = $st->get_result()->fetch_assoc();
$st->close();

if (!$funcionario || !(int)$funcionario["ativo_func"]) {
    unset($_SESSION["func_id"]);
    $c->close();
    flash("erro", "Seu acesso está desativado ou não existe.");
    header("Location: Loginfuncionario.php");
    exit();
}

$erro = "";
$nome = $funcionario["nome_func"];
$email = $funcionario["email_func"];
$telefone = $funcionario["telefone_func"];
$cpf = $funcionario["cpf_func"] ? substr($funcionario["cpf_func"], 0, 3) . "." . substr($funcionario["cpf_func"], 3, 3) . "." . substr($funcionario["cpf_func"], 6, 3) . "-" . substr($funcionario["cpf_func"], 9, 2) : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente novamente.";
    } elseif (($_POST["acao"] ?? "") === "atualizar_perfil") {
        $nome = trim($_POST["nome_func"] ?? "");
        $email = trim($_POST["email_func"] ?? "");
        $telefone = trim($_POST["telefone_func"] ?? "");
        $cpfDigitado = trim($_POST["cpf_func"] ?? "");
        $cpf = $cpfDigitado;
        $cpfValidado = $cpfDigitado === "" ? null : cpf_funcionario_valido($cpfDigitado);

        if ($nome === "" || mb_strlen($nome) > 100) {
            $erro = "Informe um nome válido de até 100 caracteres.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $erro = "Informe um e-mail válido.";
        } elseif (mb_strlen($telefone) > 20) {
            $erro = "O telefone deve ter no máximo 20 caracteres.";
        } elseif ($cpfDigitado !== "" && $cpfValidado === false) {
            $erro = "Informe um CPF válido.";
        } else {
            $foto = salvar_foto_funcionario($_FILES["foto_func"] ?? []);
            if ($foto["erro"]) {
                $erro = $foto["erro"];
            } else {
                $fotoNova = $foto["caminho"] ?: $funcionario["foto_func"];
                $cpfSalvo = $cpfDigitado === "" ? null : $cpfValidado;
                $st = $c->prepare(
                    "UPDATE funcionarios
                     SET nome_func = ?, email_func = ?, telefone_func = ?, cpf_func = ?, foto_func = ?
                     WHERE id_func = ?"
                );
                if (!$st) {
                    if ($foto["caminho"]) remover_foto_funcionario($foto["caminho"]);
                    error_log("Erro ao preparar atualização do perfil: " . $c->error);
                    $erro = "Não foi possível atualizar o perfil.";
                } else {
                    $st->bind_param("sssssi", $nome, $email, $telefone, $cpfSalvo, $fotoNova, $idFunc);
                    if ($st->execute()) {
                        $st->close();
                        if ($foto["caminho"] && $funcionario["foto_func"]) {
                            remover_foto_funcionario($funcionario["foto_func"]);
                        }
                        $c->close();
                        flash("ok", "Perfil atualizado com sucesso.");
                        header("Location: PerfilFuncionario.php");
                        exit();
                    }
                    if ($foto["caminho"]) remover_foto_funcionario($foto["caminho"]);
                    if ($st->errno === 1062) {
                        $erro = "Esse e-mail ou CPF já está sendo usado por outro funcionário.";
                    } else {
                        error_log("Erro ao atualizar perfil: " . $st->error);
                        $erro = "Não foi possível atualizar o perfil.";
                    }
                    $st->close();
                }
            }
        }
    } elseif (($_POST["acao"] ?? "") === "alterar_senha") {
        $senhaAtual = $_POST["senha_atual"] ?? "";
        $senhaNova = $_POST["senha_nova"] ?? "";
        $confirmacao = $_POST["confirmar_senha"] ?? "";

        if (!password_verify($senhaAtual, $funcionario["senha_func"])) {
            $erro = "A senha atual está incorreta.";
        } elseif (strlen($senhaNova) < 10) {
            $erro = "A nova senha deve ter pelo menos 10 caracteres.";
        } elseif ($senhaNova !== $confirmacao) {
            $erro = "A confirmação da nova senha não corresponde.";
        } elseif (password_verify($senhaNova, $funcionario["senha_func"])) {
            $erro = "Escolha uma senha diferente da atual.";
        } else {
            $hashSenha = password_hash($senhaNova, PASSWORD_DEFAULT);
            $st = $c->prepare(
                "UPDATE funcionarios SET senha_func = ?, trocar_senha_func = 0 WHERE id_func = ?"
            );
            if (!$st) {
                error_log("Erro ao preparar alteração de senha: " . $c->error);
                $erro = "Não foi possível alterar a senha.";
            } else {
                $st->bind_param("si", $hashSenha, $idFunc);
                if ($st->execute()) {
                    $st->close();
                    session_regenerate_id(true);
                    $c->close();
                    flash("ok", "Senha alterada com sucesso.");
                    header("Location: PerfilFuncionario.php");
                    exit();
                }
                error_log("Erro ao alterar senha do funcionário: " . $st->error);
                $st->close();
                $erro = "Não foi possível alterar a senha.";
            }
        }
    } else {
        $erro = "Ação inválida.";
    }
}

$c->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meu perfil — Velmora Imóveis</title>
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
    <nav class="func-nav" aria-label="Navegação do painel">
      <a href="PainelFuncionario.php">Painel</a>
      <a href="VisitasFuncionario.php">Visitas</a>
      <a href="MensagensFuncionario.php">Mensagens</a>
      <a href="logoutFuncionario.php">Sair</a>
    </nav>
  </div>
</header>

<main class="container painel-func perfil-func">
  <div class="pagina-topo">
    <span class="eyebrow small">Área da equipe · <?= e($funcionario["nome_cargo"]) ?></span>
    <h1>Meu <em>perfil</em></h1>
    <p>Atualize seus dados e mantenha sua senha segura.</p>
  </div>

  <?php if (!empty($_SESSION["flash"])): ?>
    <?= alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]) ?>
    <?php unset($_SESSION["flash"]); ?>
  <?php endif; ?>
  <?php if ($erro): ?>
    <?= alerta("erro", $erro) ?>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="painel glass func-form">
    <h2>Dados pessoais</h2>
    <?= csrf_campo() ?>
    <input type="hidden" name="acao" value="atualizar_perfil">
    <div class="input-group">
      <label for="nome_func">Nome</label>
      <input id="nome_func" name="nome_func" value="<?= e($nome) ?>" maxlength="100" autocomplete="name" required>
    </div>
    <div class="input-row">
      <div class="input-group">
        <label for="email_func">E-mail</label>
        <input id="email_func" name="email_func" type="email" value="<?= e($email) ?>" maxlength="150" autocomplete="email" required>
      </div>
      <div class="input-group">
        <label for="telefone_func">Telefone</label>
        <input id="telefone_func" name="telefone_func" type="tel" value="<?= e($telefone) ?>" maxlength="20" autocomplete="tel">
      </div>
    </div>
    <div class="input-row">
      <div class="input-group">
        <label for="cpf_func">CPF</label>
        <input id="cpf_func" name="cpf_func" value="<?= e($cpf) ?>" inputmode="numeric" autocomplete="off" maxlength="14" placeholder="000.000.000-00">
      </div>
      <div class="input-group">
        <label for="foto_func">Foto de perfil (JPG, PNG ou WebP, até 5 MB)</label>
        <input id="foto_func" name="foto_func" type="file" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <?php if ($funcionario["foto_func"]): ?>
      <img class="func-foto perfil-foto" src="FotoFuncionario.php?id=<?= $idFunc ?>" alt="Foto de perfil atual">
    <?php endif; ?>
    <button class="btn btn-gold perfil-submit" type="submit">Salvar dados <svg class="ic"><use href="#i-check"/></svg></button>
  </form>

  <form method="post" class="painel glass func-form">
    <h2>Alterar senha</h2>
    <?= csrf_campo() ?>
    <input type="hidden" name="acao" value="alterar_senha">
    <div class="input-group">
      <label for="senha_atual">Senha atual</label>
      <input id="senha_atual" name="senha_atual" type="password" autocomplete="current-password" required>
    </div>
    <div class="input-row">
      <div class="input-group">
        <label for="senha_nova">Nova senha</label>
        <input id="senha_nova" name="senha_nova" type="password" minlength="10" autocomplete="new-password" required>
      </div>
      <div class="input-group">
        <label for="confirmar_senha">Confirme a nova senha</label>
        <input id="confirmar_senha" name="confirmar_senha" type="password" minlength="10" autocomplete="new-password" required>
      </div>
    </div>
    <p class="muted">Use pelo menos 10 caracteres e evite reutilizar senhas de outros serviços.</p>
    <button class="btn btn-gold perfil-submit" type="submit">Alterar senha <svg class="ic"><use href="#i-arrow"/></svg></button>
  </form>
</main>
</body>
</html>
