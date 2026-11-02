<?php
require_once "SiteLayout.php";

$erro = "";
$assuntos = ["Quero comprar", "Quero alugar", "Visitas", "Minha conta", "Outro assunto"];

$nome = $_POST["nome"] ?? ($_SESSION["nome_usu"] ?? "");
$email = $_POST["email"] ?? ($_SESSION["email_usu"] ?? "");
$telefone = $_POST["telefone"] ?? ($_SESSION["telefone_usu"] ?? "");
$assunto = $_POST["assunto"] ?? "";
$mensagem = $_POST["mensagem"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($nome);
    $email = trim($email);
    $telefone = trim($telefone);
    $mensagem = trim($mensagem);

    if (!empty($_POST["site"])) {
        // campo escondido preenchido: é robô, finge que deu certo
        header("Location: contato.php");
        exit();
    }

    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente de novo.";
    } elseif ($nome === "" || $email === "" || $mensagem === "") {
        $erro = "Preencha nome, e-mail e mensagem.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Digite um e-mail válido.";
    } elseif (!in_array($assunto, $assuntos, true)) {
        $erro = "Escolha o assunto da mensagem.";
    } elseif (mb_strlen($mensagem) > 2000) {
        $erro = "A mensagem pode ter no máximo 2000 caracteres.";
    } elseif (isset($_SESSION["ultimo_contato"]) && time() - $_SESSION["ultimo_contato"] < 30) {
        $erro = "Aguarde alguns segundos antes de enviar outra mensagem.";
    } else {
        try {
            $c = conectar();
            $idUsu = logado() ? (int)$_SESSION["id_usu"] : null;
            $st = $c->prepare("INSERT INTO contatos (id_usu, nome_contato, email_contato, telefone_contato, assunto_contato, mensagem_contato) VALUES (?, ?, ?, ?, ?, ?)");
            $st->bind_param("isssss", $idUsu, $nome, $email, $telefone, $assunto, $mensagem);
            $st->execute();
            $st->close();
            $c->close();

            $_SESSION["ultimo_contato"] = time();
            flash("ok", "Recebemos sua mensagem. A equipe vai ler e responder durante o horário de atendimento; mensagens enviadas fora do expediente ficam aguardando a próxima abertura.");
            header("Location: contato.php");
            exit();
        } catch (Throwable $ex) {
            error_log("Erro ao salvar mensagem de contato: " . $ex->getMessage());
            $erro = "Não foi possível enviar. Confira se o banco velmoraimoveis está ativo e execute migracao_painel_funcionarios.sql no phpMyAdmin.";
        }
    }
}

site_topo("Contato e ajuda", "contato");
?>
  <div class="pagina-topo">
    <span class="eyebrow small">Fale com a gente</span>
    <h1>Contato e ajuda</h1>
    <p>Tire dúvidas sobre imóveis, visitas ou sua conta. As mensagens são atendidas durante nosso horário de funcionamento.</p>
  </div>

  <?php if ($erro) echo alerta("erro", $erro); ?>

  <div class="contato-grid">

    <div>
      <div class="contato-canais">
        <div class="canal glass">
          <svg class="ic"><use href="#i-mail"/></svg>
          <div><b>E-mail</b><small>contato@moradaimoveis.com.br</small></div>
        </div>
        <div class="canal glass">
          <svg class="ic"><use href="#i-phone"/></svg>
          <div><b>Telefone e WhatsApp</b><small>(11) 99999-9999</small></div>
        </div>
        <div class="canal glass">
          <svg class="ic"><use href="#i-clock"/></svg>
          <div><b>Horário de funcionamento</b><small><?= e(horario_atendimento_texto()) ?></small></div>
        </div>
      </div>
      <aside class="aviso-horario glass" role="note">
        <strong>Sobre o atendimento</strong>
        <p>Você pode enviar sua mensagem a qualquer momento. A equipe recebe e responde durante o horário de funcionamento; mensagens enviadas fora desse período ficam aguardando o próximo expediente.</p>
      </aside>

      <div class="faq">
        <h2>Perguntas frequentes</h2>
        <details>
          <summary>Como agendo uma visita?</summary>
          <p>Entre na sua conta, abra Visitas agendadas no menu Perfil e escolha o imóvel, a data e o horário. Você também pode tocar em “Agendar visita” direto no card do imóvel.</p>
        </details>
        <details>
          <summary>Posso cancelar uma visita?</summary>
          <p>Sim. Em Visitas agendadas, use o botão Cancelar ao lado da visita. O horário volta a ficar livre para outras pessoas.</p>
        </details>
        <details>
          <summary>Como salvo imóveis para ver depois?</summary>
          <p>Toque no coração do imóvel. Se você estiver logado, ele fica salvo na sua conta e aparece em Favoritos em qualquer aparelho.</p>
        </details>
        <details>
          <summary>Esqueci minha senha. E agora?</summary>
          <p>Se você está logado, troque a senha em Configurações. Se não consegue entrar, envie uma mensagem por aqui com o e-mail da sua conta e ajudamos você.</p>
        </details>
        <details>
          <summary>Como excluo minha conta?</summary>
          <p>Em Configurações, no fim da página, use Excluir conta. Seus favoritos e visitas também são apagados.</p>
        </details>
      </div>
    </div>

    <form class="painel glass" method="POST" action="contato.php" novalidate>
      <h2>Envie uma mensagem</h2>
      <p class="muted contato-horario-nota">Atendimento: <?= e(horario_atendimento_texto()) ?></p>
      <?= csrf_campo() ?>
      <div class="hp" aria-hidden="true">
        <label>Não preencha <input type="text" name="site" tabindex="-1" autocomplete="off"></label>
      </div>

      <div class="input-group">
        <label for="nome">Nome</label>
        <input type="text" id="nome" name="nome" value="<?= e($nome) ?>" autocomplete="name" required>
      </div>

      <div class="input-row">
        <div class="input-group">
          <label for="email">E-mail</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
        </div>
        <div class="input-group">
          <label for="telefone">Telefone (opcional)</label>
          <input type="tel" id="telefone" name="telefone" value="<?= e($telefone) ?>" placeholder="(11) 99999-9999" autocomplete="tel">
        </div>
      </div>

      <div class="input-group">
        <label for="assunto">Assunto</label>
        <select id="assunto" name="assunto" required>
          <option value="">Escolha um assunto</option>
          <?php foreach ($assuntos as $a): ?>
            <option value="<?= e($a) ?>" <?= $assunto === $a ? "selected" : "" ?>><?= e($a) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="input-group">
        <label for="mensagem">Mensagem</label>
        <textarea id="mensagem" name="mensagem" maxlength="2000" required><?= e($mensagem) ?></textarea>
      </div>

      <div class="acoes">
        <button type="submit" class="btn btn-gold">Enviar mensagem <svg class="ic"><use href="#i-arrow"/></svg></button>
      </div>
    </form>

  </div>
<?php site_rodape(); ?>