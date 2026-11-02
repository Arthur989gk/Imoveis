<?php
require_once "funcoes.php";

$erro = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["senha"] ?? "";

    // trava simples: 5 erros seguidos bloqueiam por 5 minutos nesta sessão
    $bloqueadoAte = $_SESSION["func_bloqueio"] ?? 0;

    if ($bloqueadoAte > time()) {
        $erro = "Muitas tentativas. Aguarde alguns minutos e tente de novo.";
    } elseif (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente de novo.";
    } elseif ($email === "" || $senha === "") {
        $erro = "Preencha e-mail e senha.";
    } else {
        $c = conectar();
        $st = $c->prepare(
            "SELECT f.id_func, f.senha_func, f.ativo_func
             FROM funcionarios f WHERE f.email_func = ?"
        );
        if (!$st) {
            error_log("Erro ao preparar consulta de login de funcionário: " . $c->error);
            $erro = "Não foi possível consultar o acesso de funcionário. Verifique se a tabela funcionarios está criada no banco velmoraimoveis.";
            $c->close();
        } else {
            $st->bind_param("s", $email);
            $st->execute();
            $f = $st->get_result()->fetch_assoc();
            $st->close();

            // mesma mensagem para e-mail inexistente e senha errada (não revela quem é funcionário)
            $senhaOk = $f && password_verify($senha, $f["senha_func"]);

            if (!$senhaOk) {
                $_SESSION["func_erros"] = ($_SESSION["func_erros"] ?? 0) + 1;
                if ($_SESSION["func_erros"] >= 5) {
                    $_SESSION["func_bloqueio"] = time() + 300;
                    $_SESSION["func_erros"] = 0;
                }
                $erro = "E-mail ou senha incorretos.";
            } elseif (!(int)$f["ativo_func"]) {
                $erro = "Seu acesso está desativado. Fale com a gerência.";
            } else {
                $_SESSION = [];
                session_regenerate_id(true);
                unset($_SESSION["func_erros"], $_SESSION["func_bloqueio"]);
                $_SESSION["func_id"] = (int)$f["id_func"];

                $id = (int)$f["id_func"];
                $c->query("UPDATE funcionarios SET ultimo_login = NOW() WHERE id_func = $id");
                $c->close();

                header("Location: PainelFuncionario.php");
                exit();
            }
            $c->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Área do funcionário — Velmora Imóveis</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="Css/styleLogin.css">
</head>
<body class="page-auth">

<?= sprite_icones() ?>

<main class="auth">

  <section class="auth-visual">
    <div class="auth-visual-bg" style="background-image:url('img/login.jpg')"></div>
    <div class="auth-visual-inner">
      <a href="Index.php" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width: 150px; height: 78px;"></a>

      <div class="auth-visual-text">
        <span class="eyebrow">Área restrita</span>
        <h2>Painel da equipe<br><em>Velmora</em>.</h2>
        <ul class="benefits">
          <li><svg class="ic"><use href="#i-arrow"/></svg> Acompanhe mensagens e visitas</li>
          <li><svg class="ic"><use href="#i-arrow"/></svg> Gerencie a equipe conforme o seu cargo</li>
        </ul>
      </div>
    </div>
  </section>

  <section class="auth-panel">
    <div class="auth-top">
      Não é funcionário? <a href="Login.php">Entrar como cliente</a>
    </div>

    <form class="auth-card glass" action="./Loginfuncionario.php" method="POST" id="formLoginFunc">
      <h1>Funcionário</h1>
      <p class="auth-sub">O acesso é criado pela gerência. Use o e-mail e a senha que você recebeu.</p>

      <?php
      if (!empty($_SESSION["flash"])) {
          echo alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]);
          unset($_SESSION["flash"]);
      }
      if ($erro) echo alerta("erro", $erro);
      ?>

      <?= csrf_campo() ?>

      <div class="input-group">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="voce@velmoraimoveis.com.br" autocomplete="username" required>
      </div>

      <div class="input-group">
        <label for="senha">Senha</label>
        <div class="pass">
          <input type="password" id="senha" name="senha" placeholder="Sua senha" autocomplete="current-password" required>
          <button type="button" class="pass-toggle" id="verSenha">Mostrar</button>
        </div>
      </div>

      <button type="submit" class="btn btn-gold btn-block">Entrar <svg class="ic"><use href="#i-arrow"/></svg></button>
    </form>
  </section>

</main>

<script>
  document.getElementById('verSenha').addEventListener('click', function () {
    var campo = document.getElementById('senha');
    var mostrar = campo.type === 'password';
    campo.type = mostrar ? 'text' : 'password';
    this.textContent = mostrar ? 'Ocultar' : 'Mostrar';
  });
</script>
</body>
</html>