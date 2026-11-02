<?php

$script = "";

if (isset($_POST["btnCadastrar"])) {

    $perfil = $_POST["perfil"] ?? "";
    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefone = trim($_POST["telefone"] ?? "");
    $senha = $_POST["senha"] ?? "";
    $data_nascimento = $_POST["data_nascimento"] ?? "";

    if ($nome == "" || $email == "" || $senha == "" || $data_nascimento == "") {

        $script = "alert('Preencha todos os campos!');";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $script = "alert('Digite um e-mail válido!');";

    } else {

        $conexao = new mysqli("localhost", "root", "", "velmoraimoveis");

        if ($conexao->connect_error) {
            die("Erro na conexão: " . $conexao->connect_error);
        }

        $sql = "SELECT id_usu FROM usuarios WHERE email_usu = ?";
        $consulta = $conexao->prepare($sql);
        $consulta->bind_param("s", $email);
        $consulta->execute();
        $resultado = $consulta->get_result();

        if ($resultado->num_rows > 0) {

            $script = "alert('Este e-mail já está cadastrado!');";

        } else {

            $senha_criptografada = password_hash($senha, PASSWORD_DEFAULT);

            $sql = "INSERT INTO usuarios (nome_usu, email_usu, senha_usu, telefone_usu, data_nascusu, perfil_usu) VALUES (?, ?, ?, ?, ?, ?)";

            $cadastro = $conexao->prepare($sql);
            $cadastro->bind_param("ssssss", $nome, $email, $senha_criptografada, $telefone, $data_nascimento, $perfil);

            if ($cadastro->execute()) {

    if ($perfil == "corretor") {

        header("Location: Corretor.php");
        exit();

    } else {

        header("Location: index.php");
        exit();

    }

} else {

    $script = "alert('Erro ao realizar o cadastro!');";

}
            $cadastro->close();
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
<title>Criar conta — Morada Imóveis</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="Css/styleCadastro.css">
</head>
<body class="page-auth">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

<main class="auth">

  <!-- Lado esquerdo: imagem + texto -->
  <section class="auth-visual">
    <!-- Troque img/cadastro.jpg pela sua foto -->
    <div class="auth-visual-bg" style="background-image:url('img/cadastro.jpg')"></div>
    <div class="auth-visual-inner">
      <a href="" class="logo"><img src="velmora_logo_transparente.png" alt="Velmora Imóveis" style="width: 150px; height: 78px;"></a>

      <div class="auth-visual-text">
        <span class="eyebrow">Comece agora</span>
        <h2>Sua próxima <em>morada</em><br>começa aqui.</h2>
        <ul class="benefits">
          <li><svg class="ic"><use href="#i-check"/></svg> Salve seus imóveis favoritos</li>
          <li><svg class="ic"><use href="#i-check"/></svg> Receba alertas de novos lançamentos</li>
          <li><svg class="ic"><use href="#i-check"/></svg> Agende visitas com poucos cliques</li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Lado direito: formulário -->
  <section class="auth-panel">

    <div class="auth-top">
    
    </div>

    <div class="auth-top">
      <a href="LoginFuncionario.php" style="text-decoration: underline; margin-right: 50px;" >Funcionário</a>                                  
      Já tem conta? <a href="Login.php">Entrar</a>
    </div>

    <form class="auth-card glass" action="cadastro.php" method="POST" id="formCadastro" novalidate>
      <h1>Criar conta</h1>
      <p class="auth-sub">Leva menos de um minuto.</p>

      <!-- Mensagem de erro (mostre/esconda pelo PHP ou JS) -->
      <div class="alert" id="alertCadastro" role="alert" hidden></div>

      <div class="input-group">
        <label for="nome">Nome completo</label>
        <input type="text" id="nome" name="nome" placeholder="Seu nome" autocomplete="name" required>
      </div>

      <div class="input-row">
        <div class="input-group">
          <label for="email">E-mail</label>
          <input type="email" id="email" name="email" placeholder="voce@email.com" autocomplete="email" required>
        </div>
        <div class="input-group">
          <label for="telefone">Telefone</label>
          <input type="tel" id="telefone" name="telefone" placeholder="(11) 99999-9999" autocomplete="tel">
        </div>
      </div>

      <div class="input-row">
        <div class="input-group">
          <label for="senha">Senha</label>
          <div class="pass">
            <input type="password" id="senha" name="senha" placeholder="Mínimo 8 caracteres" minlength="8" autocomplete="new-password" required>
            <button type="button" class="pass-toggle" data-target="senha">Mostrar</button>
          </div>
        </div>
        <div class="input-group">
          <label for="data_nascimento">Data de nascimento</label>
          <input type="date" id="data_nascimento" name="data_nascimento" required>
        </div>
      </div>

      <label class="check">
        <input type="checkbox" name="termos" required>
        <span>Li e aceito os <a href="#">Termos de Uso</a> e a <a href="#">Política de Privacidade</a>.</span>
      </label>
      
      <button type="submit" name="btnCadastrar" class="btn btn-gold btn-block">Criar minha conta <svg class="ic"><use href="#i-arrow"/></svg></button>
    </form>
  </section>

</main>

<script src="js/main.js"></script>
</body>
</html>