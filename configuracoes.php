<?php
require_once "ContaLayout.php";
exigir_login();

$id_usu = (int)$_SESSION["id_usu"];
$conexao = conectar();
$erroSenha = "";
$erroExcluir = "";

/* ---------- Ações ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $acao = $_POST["acao"] ?? "";

    if (!csrf_ok()) {
        flash("erro", "Sessão expirada. Atualize a página e tente de novo.");
        header("Location: Configuracoes.php");
        exit();
    }

    /* Notificações */
    if ($acao === "preferencias") {
        $lancamentos = isset($_POST["alerta_lancamentos"]) ? 1 : 0;
        $lembretes = isset($_POST["lembrete_visitas"]) ? 1 : 0;
        $novidades = isset($_POST["novidades"]) ? 1 : 0;

        $st = $conexao->prepare(
            "INSERT INTO preferencias_usu (id_usu, alerta_lancamentos, lembrete_visitas, novidades)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                alerta_lancamentos = VALUES(alerta_lancamentos),
                lembrete_visitas = VALUES(lembrete_visitas),
                novidades = VALUES(novidades)"
        );
        $st->bind_param("iiii", $id_usu, $lancamentos, $lembretes, $novidades);
        $st->execute();
        $st->close();

        flash("ok", "Preferências salvas.");
        header("Location: Configuracoes.php");
        exit();
    }

    /* Trocar senha */
    if ($acao === "senha") {
        $atual = $_POST["senha_atual"] ?? "";
        $nova = $_POST["senha_nova"] ?? "";
        $confirma = $_POST["senha_confirma"] ?? "";

        $st = $conexao->prepare("SELECT senha_usu FROM usuarios WHERE id_usu = ?");
        $st->bind_param("i", $id_usu);
        $st->execute();
        $hash = $st->get_result()->fetch_assoc()["senha_usu"] ?? "";
        $st->close();

        if ($atual === "" || $nova === "" || $confirma === "") {
            $erroSenha = "Preencha os três campos de senha.";
        } elseif (!password_verify($atual, $hash)) {
            $erroSenha = "A senha atual está incorreta.";
        } elseif (strlen($nova) < 8) {
            $erroSenha = "A nova senha precisa ter pelo menos 8 caracteres.";
        } elseif ($nova !== $confirma) {
            $erroSenha = "A confirmação não é igual à nova senha.";
        } else {
            $novoHash = password_hash($nova, PASSWORD_DEFAULT);
            $st = $conexao->prepare("UPDATE usuarios SET senha_usu = ? WHERE id_usu = ?");
            $st->bind_param("si", $novoHash, $id_usu);
            $st->execute();
            $st->close();

            session_regenerate_id(true);
            flash("ok", "Senha alterada com sucesso.");
            header("Location: Configuracoes.php");
            exit();
        }
    }

    /* Excluir conta */
    if ($acao === "excluir") {
        $senha = $_POST["senha_excluir"] ?? "";

        $st = $conexao->prepare("SELECT senha_usu FROM usuarios WHERE id_usu = ?");
        $st->bind_param("i", $id_usu);
        $st->execute();
        $hash = $st->get_result()->fetch_assoc()["senha_usu"] ?? "";
        $st->close();

        if ($senha === "" || !password_verify($senha, $hash)) {
            $erroExcluir = "Senha incorreta. Sua conta não foi excluída.";
        } else {
            // favoritos, visitas e preferências são apagados junto (ON DELETE CASCADE)
            $st = $conexao->prepare("DELETE FROM usuarios WHERE id_usu = ?");
            $st->bind_param("i", $id_usu);
            $st->execute();
            $st->close();
            $conexao->close();

            $_SESSION = [];
            session_destroy();
            header("Location: Index.php");
            exit();
        }
    }
}

/* ---------- Preferências atuais ---------- */
$pref = ["alerta_lancamentos" => 1, "lembrete_visitas" => 1, "novidades" => 0];
$st = $conexao->prepare("SELECT alerta_lancamentos, lembrete_visitas, novidades FROM preferencias_usu WHERE id_usu = ?");
$st->bind_param("i", $id_usu);
$st->execute();
$linha = $st->get_result()->fetch_assoc();
$st->close();
if ($linha) $pref = $linha;
$conexao->close();

conta_topo("Configurações", "config", "Escolha o que você quer receber e mantenha sua conta segura.");
?>

<form class="painel glass" method="POST" action="Configuracoes.php">
  <h2>Notificações</h2>
  <?= csrf_campo() ?>
  <input type="hidden" name="acao" value="preferencias">

  <label class="opcao">
    <span>
      <b>Novos lançamentos</b>
      <small>Avisar por e-mail quando entrarem imóveis novos.</small>
    </span>
    <input type="checkbox" class="switch" name="alerta_lancamentos" <?= $pref["alerta_lancamentos"] ? "checked" : "" ?>>
  </label>

  <label class="opcao">
    <span>
      <b>Lembrete de visitas</b>
      <small>Lembrar de cada visita um dia antes.</small>
    </span>
    <input type="checkbox" class="switch" name="lembrete_visitas" <?= $pref["lembrete_visitas"] ? "checked" : "" ?>>
  </label>

  <label class="opcao">
    <span>
      <b>Novidades da Velmora</b>
      <small>Dicas de mercado e ofertas selecionadas.</small>
    </span>
    <input type="checkbox" class="switch" name="novidades" <?= $pref["novidades"] ? "checked" : "" ?>>
  </label>

  <div class="acoes">
    <button type="submit" class="btn btn-gold">Salvar preferências</button>
  </div>
</form>

<form class="painel glass" method="POST" action="Configuracoes.php" novalidate>
  <h2>Alterar senha</h2>
  <?= csrf_campo() ?>
  <input type="hidden" name="acao" value="senha">
  <?php if ($erroSenha) echo alerta("erro", $erroSenha); ?>

  <div class="input-group" style="max-width: 340px;">
    <label for="senha_atual">Senha atual</label>
    <input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
  </div>

  <div class="input-row">
    <div class="input-group">
      <label for="senha_nova">Nova senha</label>
      <input type="password" id="senha_nova" name="senha_nova" minlength="8" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required>
    </div>
    <div class="input-group">
      <label for="senha_confirma">Confirmar nova senha</label>
      <input type="password" id="senha_confirma" name="senha_confirma" autocomplete="new-password" required>
    </div>
  </div>

  <div class="acoes">
    <button type="submit" class="btn btn-gold">Alterar senha</button>
  </div>
</form>

<form class="painel glass perigo" method="POST" action="Configuracoes.php" onsubmit="return confirm('Excluir sua conta de forma definitiva? Favoritos e visitas serão apagados.');" novalidate>
  <h2>Excluir conta</h2>
  <p class="muted">Isso apaga sua conta, seus favoritos e suas visitas. Não dá para desfazer.</p>
  <?= csrf_campo() ?>
  <input type="hidden" name="acao" value="excluir">
  <?php if ($erroExcluir) echo alerta("erro", $erroExcluir); ?>

  <div class="input-group" style="max-width: 340px;">
    <label for="senha_excluir">Digite sua senha para confirmar</label>
    <input type="password" id="senha_excluir" name="senha_excluir" autocomplete="current-password" required>
  </div>

  <div class="acoes">
    <button type="submit" class="btn btn-danger">Excluir minha conta</button>
  </div>
</form>

<?php conta_rodape(); ?>