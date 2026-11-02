
<?php

require_once "funcoes.php";

$mensagemErro = "";

if (isset($_POST["btnLogin"])) {

    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["senha"] ?? "";

    if ($email == "" || $senha == "") {

        $mensagemErro = "Preencha todos os campos!";

    } else {

        $conexao = new mysqli("localhost", "root", "", "velmoraimoveis");

        if ($conexao->connect_error) {
            die("Erro na conexão: " . $conexao->connect_error);
        }

        $sql = "SELECT id_usu, nome_usu, email_usu, senha_usu, telefone_usu, perfil_usu FROM usuarios WHERE email_usu = ?";

        $consulta = $conexao->prepare($sql);

        $consulta->bind_param("s", $email);
        $consulta->execute();

        $resultado = $consulta->get_result();

        if ($resultado->num_rows > 0) {

            $usuario = $resultado->fetch_assoc();

            if (password_verify($senha, $usuario["senha_usu"])) {

                $_SESSION = [];
                session_regenerate_id(true);

                $_SESSION["id_usu"] = $usuario["id_usu"];
                $_SESSION["nome_usu"] = $usuario["nome_usu"];
                $_SESSION["email_usu"] = $usuario["email_usu"];
                $_SESSION["telefone_usu"] = $usuario["telefone_usu"];
                $_SESSION["perfil_usu"] = $usuario["perfil_usu"];

                if ($usuario["perfil_usu"] == "corretor") {

                    header("Location: Corretor.php");
                    exit();

                } else {

                    header("Location: index.php");
                    exit();

                }

            } else {

                $mensagemErro = "Senha incorreta!";

            }

        } else {

            $mensagemErro = "E-mail não cadastrado!";

        }

        $consulta->close();
        $conexao->close();
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Entrar — Morada Imóveis</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="Css/styleLogin.css">
</head>
<body class="page-auth">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

<main class="auth">

  <!-- Lado esquerdo: imagem + texto -->
  <section class="auth-visual">
    <!-- Troque img/login.jpg pela sua foto -->
    <div class="auth-visual-bg" style="background-image:url('img/login.jpg')"></div>
    <div class="auth-visual-inner">
      <a href="" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width: 150px; height: 78px;"></a>

      <div class="auth-visual-text">
        <span class="eyebrow">Que bom te ver</span>
        <h2>Bem-vindo de volta<br>à sua <em>morada</em>.</h2>
        <ul class="benefits">
          <li><svg class="ic"><use href="#i-check"/></svg> Seus imóveis favoritos salvos</li>
          <li><svg class="ic"><use href="#i-check"/></svg> Suas visitas agendadas</li>
          <li><svg class="ic"><use href="#i-check"/></svg> Alertas de novos lançamentos</li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Lado direito: formulário -->
  <section class="auth-panel">
    <div class="auth-top">
      Ainda não tem conta? <a href="Cadastro.php">Criar conta</a>
      <a href="./Loginfuncionario.php" class="btn btn-gold" style="margin-left: 10px; color: #000000;">Sou funcionário</a>
    </div>

    <form class="auth-card glass" action="Login.php" method="POST" id="formLogin">
      <h1>Entrar</h1>
      <p class="auth-sub">Acesse sua conta para continuar.</p>

      <?php if ($mensagemErro !== ""): ?>
        <div class="alert" id="alertLogin" role="alert"><?= e($mensagemErro) ?></div>
      <?php endif; ?>

      <div class="input-group">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" placeholder="voce@email.com" autocomplete="email" required>
      </div>

      <div class="input-group">
        <label for="senha">Senha</label>
        <div class="pass">
          <input type="password" id="senha" name="senha" placeholder="Sua senha" autocomplete="current-password" required>
          <button type="button" class="pass-toggle" data-target="senha">Mostrar</button>
        </div>
      </div>

      <div class="forgot"><a href="#">Esqueci minha senha</a></div>

      <button type="submit" name="btnLogin" class="btn btn-gold btn-block">Entrar <svg class="ic"><use href="#i-arrow"/></svg></button>
    </form>
  </section>

</main>

<script>
  document.querySelectorAll(".pass-toggle").forEach((botao) => {
    botao.addEventListener("click", () => {
      const campo = document.getElementById(botao.dataset.target);
      if (!campo) return;
      const mostrar = campo.type === "password";
      campo.type = mostrar ? "text" : "password";
      botao.textContent = mostrar ? "Ocultar" : "Mostrar";
      botao.setAttribute("aria-pressed", String(mostrar));
    });
  });
</script>
</body>
</html>