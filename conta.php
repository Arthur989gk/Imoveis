<?php
require_once "ContaLayout.php";
exigir_login();

$id_usu = (int)$_SESSION["id_usu"];
$conexao = conectar();
$erro = "";

/* ---------- Salvar dados ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefone = trim($_POST["telefone"] ?? "");
    $nascimento = $_POST["data_nascimento"] ?? "";

    $data = DateTime::createFromFormat("Y-m-d", $nascimento);
    $dataValida = $data && $data->format("Y-m-d") === $nascimento && $data <= new DateTime("today");

    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente de novo.";
    } elseif ($nome === "" || $email === "" || $nascimento === "") {
        $erro = "Preencha nome, e-mail e data de nascimento.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Digite um e-mail válido.";
    } elseif (!$dataValida) {
        $erro = "Digite uma data de nascimento válida.";
    } else {
        $st = $conexao->prepare("SELECT id_usu FROM usuarios WHERE email_usu = ? AND id_usu <> ?");
        $st->bind_param("si", $email, $id_usu);
        $st->execute();
        $existe = $st->get_result()->num_rows > 0;
        $st->close();

        if ($existe) {
            $erro = "Este e-mail já está em uso por outra conta.";
        } else {
            $st = $conexao->prepare("UPDATE usuarios SET nome_usu = ?, email_usu = ?, telefone_usu = ?, data_nascusu = ? WHERE id_usu = ?");
            $st->bind_param("ssssi", $nome, $email, $telefone, $nascimento, $id_usu);
            $st->execute();
            $st->close();

            $_SESSION["nome_usu"] = $nome;
            $_SESSION["email_usu"] = $email;
            $_SESSION["telefone_usu"] = $telefone;

            flash("ok", "Dados atualizados com sucesso.");
            header("Location: Conta.php");
            exit();
        }
    }
}

/* ---------- Carregar dados ---------- */
$st = $conexao->prepare("SELECT nome_usu, email_usu, telefone_usu, data_nascusu FROM usuarios WHERE id_usu = ?");
$st->bind_param("i", $id_usu);
$st->execute();
$u = $st->get_result()->fetch_assoc();
$st->close();

if (!$u) { // conta não existe mais
    header("Location: Logout.php");
    exit();
}

if ($erro) { // mantém o que a pessoa digitou
    $u["nome_usu"] = $nome;
    $u["email_usu"] = $email;
    $u["telefone_usu"] = $telefone;
    $u["data_nascusu"] = $nascimento;
}

/* Resumo */
$totalFavs = count(ids_favoritos($conexao, $id_usu));
$st = $conexao->prepare("SELECT COUNT(*) AS t FROM visitas WHERE id_usu = ? AND status_visita IN ('agendada', 'confirmada') AND data_visita >= CURDATE()");
$st->bind_param("i", $id_usu);
$st->execute();
$totalVisitas = (int)$st->get_result()->fetch_assoc()["t"];
$st->close();
$conexao->close();

conta_topo("Minha conta", "conta", "Mantenha seus dados atualizados para que a gente possa falar com você.");
if ($erro) echo alerta("erro", $erro);
?>

<div class="resumo">
  <a href="Favoritos.php" class="resumo-item glass">
    <strong><?= $totalFavs ?></strong>
    <span><?= $totalFavs === 1 ? "imóvel favorito" : "imóveis favoritos" ?></span>
  </a>
  <a href="Visitas.php" class="resumo-item glass">
    <strong><?= $totalVisitas ?></strong>
    <span><?= $totalVisitas === 1 ? "visita agendada" : "visitas agendadas" ?></span>
  </a>
</div>

<form class="painel glass" method="POST" action="Conta.php" novalidate>
  <h2>Dados pessoais</h2>
  <?= csrf_campo() ?>

  <div class="input-group">
    <label for="nome">Nome completo</label>
    <input type="text" id="nome" name="nome" value="<?= e($u["nome_usu"]) ?>" autocomplete="name" required>
  </div>

  <div class="input-row">
    <div class="input-group">
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" value="<?= e($u["email_usu"]) ?>" autocomplete="email" required>
    </div>
    <div class="input-group">
      <label for="telefone">Telefone</label>
      <input type="tel" id="telefone" name="telefone" value="<?= e($u["telefone_usu"]) ?>" placeholder="(11) 99999-9999" autocomplete="tel">
    </div>
  </div>

  <div class="input-group" style="max-width: 280px;">
    <label for="data_nascimento">Data de nascimento</label>
    <input type="date" id="data_nascimento" name="data_nascimento" value="<?= e($u["data_nascusu"]) ?>" max="<?= date("Y-m-d") ?>" required>
  </div>

  <div class="acoes">
    <button type="submit" class="btn btn-gold">Salvar alterações</button>
    <a href="Configuracoes.php" class="link-arrow">Alterar senha</a>
  </div>
</form>

<?php conta_rodape(); ?>