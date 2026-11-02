<?php
require_once "funcoes.php";

if (!func_logado()) {
    header("Location: Loginfuncionario.php");
    exit();
}

$c = conectar();
$st = $c->prepare(
    "SELECT f.id_func, f.nome_func, f.email_func, f.ativo_func,
            ca.nome_cargo, ca.nivel_cargo, ca.pode_cadastrar
     FROM funcionarios f
     JOIN cargos ca ON ca.id_cargo = f.id_cargo
     WHERE f.id_func = ?"
);
if (!$st) {
    error_log("Erro ao consultar funcionário autenticado: " . $c->error);
    http_response_code(500);
    exit("Não foi possível carregar os dados do funcionário. Verifique a estrutura do banco de dados.");
}
$idFunc = (int)$_SESSION["func_id"];
$st->bind_param("i", $idFunc);
$st->execute();
$funcionario = $st->get_result()->fetch_assoc();
$st->close();

if (!$funcionario || !(int)$funcionario["ativo_func"]) {
    unset($_SESSION["func_id"]);
    flash("erro", "Seu acesso está desativado ou não existe.");
    header("Location: Loginfuncionario.php");
    exit();
}

$erro = "";
$nivelCargo = (int)$funcionario["nivel_cargo"];
$ehCargoAlto = $nivelCargo >= 60;
$podeCadastrar = $ehCargoAlto && (int)$funcionario["pode_cadastrar"] === 1;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_ok()) {
        $erro = "Sessão expirada. Atualize a página e tente novamente.";
    } else {
        $acao = $_POST["acao"] ?? "";

        if ($acao === "cadastrar_funcionario") {
            if (!$podeCadastrar) {
                http_response_code(403);
                $erro = "Seu cargo não permite cadastrar funcionários.";
            } else {
                $nome = trim($_POST["nome_func"] ?? "");
                $email = trim($_POST["email_func"] ?? "");
                $telefone = trim($_POST["telefone_func"] ?? "");
                $cpfDigitado = trim($_POST["cpf_func"] ?? "");
                $cpf = $cpfDigitado === "" ? false : cpf_funcionario_valido($cpfDigitado);
                $senha = $_POST["senha_func"] ?? "";
                $idCargoNovo = (int)($_POST["id_cargo"] ?? 0);

                if ($nome === "" || mb_strlen($nome) > 100) {
                    $erro = "Informe um nome válido de até 100 caracteres.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                    $erro = "Informe um e-mail válido.";
                } elseif (mb_strlen($telefone) > 20) {
                    $erro = "O telefone deve ter no máximo 20 caracteres.";
                } elseif ($cpf === false) {
                    $erro = "Informe um CPF válido para o funcionário.";
                } elseif (strlen($senha) < 10) {
                    $erro = "A senha inicial deve ter pelo menos 10 caracteres.";
                } else {
                    $st = $c->prepare("SELECT nivel_cargo FROM cargos WHERE id_cargo = ?");
                    if (!$st) {
                        error_log("Erro ao validar cargo de funcionário: " . $c->error);
                        $erro = "Não foi possível validar o cargo selecionado.";
                    } else {
                        $st->bind_param("i", $idCargoNovo);
                        $st->execute();
                        $cargoNovo = $st->get_result()->fetch_assoc();
                        $st->close();

                        if (!$cargoNovo || (int)$cargoNovo["nivel_cargo"] >= $nivelCargo) {
                            $erro = "Você só pode cadastrar funcionários em cargos abaixo do seu.";
                        } else {
                            $foto = salvar_foto_funcionario($_FILES["foto_func"] ?? []);
                            if ($foto["erro"]) {
                                $erro = $foto["erro"];
                            } else {
                                $hashSenha = password_hash($senha, PASSWORD_DEFAULT);
                                $fotoFunc = $foto["caminho"];
                                $st = $c->prepare(
                                    "INSERT INTO funcionarios
                                        (nome_func, email_func, senha_func, telefone_func, cpf_func, foto_func, id_cargo, ativo_func, trocar_senha_func, criado_por)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, ?)"
                                );
                                if (!$st) {
                                    if ($fotoFunc) remover_foto_funcionario($fotoFunc);
                                    error_log("Erro ao preparar cadastro de funcionário: " . $c->error);
                                    $erro = "Não foi possível preparar o cadastro do funcionário.";
                                } else {
                                    $st->bind_param("ssssssii", $nome, $email, $hashSenha, $telefone, $cpf, $fotoFunc, $idCargoNovo, $idFunc);
                                    if ($st->execute()) {
                                        $st->close();
                                        $c->close();
                                        flash("ok", "Funcionário cadastrado com sucesso.");
                                        header("Location: PainelFuncionario.php#equipe");
                                        exit();
                                    }
                                    if ($fotoFunc) remover_foto_funcionario($fotoFunc);
                                    if ($st->errno === 1062) {
                                        $erro = "Já existe um funcionário cadastrado com esse e-mail ou CPF.";
                                    } else {
                                        error_log("Erro ao cadastrar funcionário: " . $st->error);
                                        $erro = "Não foi possível cadastrar o funcionário.";
                                    }
                                    $st->close();
                                }
                            }
                        }
                    }
                }
            }
        } elseif ($acao === "atualizar_visita" || $acao === "responder_contato") {
            $erro = "Use a página específica de visitas ou mensagens para essa ação.";
        } elseif ($acao === "cadastrar_imovel") {
            if (!$ehCargoAlto) {
                http_response_code(403);
                $erro = "Somente Dono, Diretor e Gerente podem cadastrar imóveis.";
            } else {
                $titulo = trim($_POST["titulo_imovel"] ?? "");
                $local = trim($_POST["local_imovel"] ?? "");
                $tipo = $_POST["tipo_imovel"] ?? "";
                $preco = (float)($_POST["preco_imovel"] ?? 0);
                $quartos = (int)($_POST["quartos_imovel"] ?? 0);
                $banheiros = (int)($_POST["banheiros_imovel"] ?? 0);
                $vagas = (int)($_POST["vagas_imovel"] ?? 0);
                $area = (int)($_POST["area_imovel"] ?? 0);
                $imagem = trim($_POST["img_imovel"] ?? "");
                $descricao = trim($_POST["descricao_imovel"] ?? "");

                if ($titulo === "" || mb_strlen($titulo) > 120 || $local === "" || mb_strlen($local) > 150) {
                    $erro = "Informe o título e a localização do imóvel dentro dos limites indicados.";
                } elseif (!in_array($tipo, ["Venda", "Aluguel"], true) || $preco <= 0 || $quartos < 0 || $banheiros < 0 || $vagas < 0 || $area < 0) {
                    $erro = "Confira o tipo, preço e características do imóvel.";
                } elseif (mb_strlen($imagem) > 255 || mb_strlen($descricao) > 10000) {
                    $erro = "Confira o caminho da imagem e limite a descrição a 10.000 caracteres.";
                } else {
                    $st = $c->prepare(
                        "INSERT INTO imoveis
                            (titulo_imovel, local_imovel, tipo_imovel, preco_imovel, quartos_imovel, banheiros_imovel, vagas_imovel, area_imovel, img_imovel, descricao_imovel)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    if (!$st) {
                        error_log("Erro ao preparar cadastro de imóvel: " . $c->error);
                        $erro = "Não foi possível preparar o cadastro do imóvel.";
                    } else {
                        $st->bind_param("sssdiiiiss", $titulo, $local, $tipo, $preco, $quartos, $banheiros, $vagas, $area, $imagem, $descricao);
                        if ($st->execute()) {
                            $st->close();
                            $c->close();
                            flash("ok", "Imóvel cadastrado com sucesso.");
                            header("Location: PainelFuncionario.php#imoveis");
                            exit();
                        }
                        error_log("Erro ao cadastrar imóvel: " . $st->error);
                        $st->close();
                        $erro = "Não foi possível cadastrar o imóvel.";
                    }
                }
            }
        } elseif ($acao === "editar_imovel") {
            if (!$ehCargoAlto) {
                http_response_code(403);
                $erro = "Somente Dono, Diretor e Gerente podem alterar imóveis.";
            } else {
                $idImovel = (int)($_POST["id_imovel"] ?? 0);
                $titulo = trim($_POST["titulo_imovel"] ?? "");
                $local = trim($_POST["local_imovel"] ?? "");
                $tipo = $_POST["tipo_imovel"] ?? "";
                $preco = (float)($_POST["preco_imovel"] ?? 0);
                $quartos = (int)($_POST["quartos_imovel"] ?? 0);
                $banheiros = (int)($_POST["banheiros_imovel"] ?? 0);
                $vagas = (int)($_POST["vagas_imovel"] ?? 0);
                $area = (int)($_POST["area_imovel"] ?? 0);
                $imagem = trim($_POST["img_imovel"] ?? "");
                $descricao = trim($_POST["descricao_imovel"] ?? "");
                $status = $_POST["status_imovel"] ?? "";
                if ($titulo === "" || mb_strlen($titulo) > 120 || $local === "" || mb_strlen($local) > 150) {
                    $erro = "Informe o título e a localização do imóvel dentro dos limites indicados.";
                } elseif (!in_array($tipo, ["Venda", "Aluguel"], true) || $preco <= 0 || $quartos < 0 || $banheiros < 0 || $vagas < 0 || $area < 0) {
                    $erro = "Confira o tipo, preço e características do imóvel.";
                } elseif (!in_array($status, ["disponivel", "vendido", "alugado", "indisponivel"], true) || mb_strlen($imagem) > 255 || mb_strlen($descricao) > 10000) {
                    $erro = "Confira o status, caminho da imagem e descrição do imóvel.";
                } else {
                    $st = $c->prepare(
                        "UPDATE imoveis SET titulo_imovel = ?, local_imovel = ?, tipo_imovel = ?, preco_imovel = ?,
                         quartos_imovel = ?, banheiros_imovel = ?, vagas_imovel = ?, area_imovel = ?, img_imovel = ?,
                         descricao_imovel = ?, status_imovel = ? WHERE id_imovel = ?"
                    );
                    if (!$st) {
                        error_log("Erro ao preparar edição do imóvel: " . $c->error);
                        $erro = "Não foi possível preparar a edição do imóvel.";
                    } else {
                        $st->bind_param("sssdiiiisssi", $titulo, $local, $tipo, $preco, $quartos, $banheiros, $vagas, $area, $imagem, $descricao, $status, $idImovel);
                        if ($st->execute()) {
                            $st->close();
                            $c->close();
                            flash("ok", "Imóvel atualizado. Os registros de visitas e favoritos foram preservados.");
                            header("Location: PainelFuncionario.php#imoveis");
                            exit();
                        }
                        error_log("Erro ao atualizar imóvel: " . $st->error);
                        $st->close();
                        $erro = "Não foi possível atualizar o imóvel.";
                    }
                }
            }
        } elseif ($acao === "alternar_destaque") {
            if (!$ehCargoAlto) {
                http_response_code(403);
                $erro = "Somente Dono, Diretor e Gerente podem alterar imóveis.";
            } else {
                $idImovel = (int)($_POST["id_imovel"] ?? 0);
                $destaque = (int)($_POST["destaque_imovel"] ?? 0) === 1 ? 1 : 0;
                $st = $c->prepare("UPDATE imoveis SET destaque_imovel = ? WHERE id_imovel = ?");
                if (!$st) {
                    error_log("Erro ao preparar atualização de destaque: " . $c->error);
                    $erro = "Não foi possível atualizar o destaque do imóvel.";
                } else {
                    $st->bind_param("ii", $destaque, $idImovel);
                    if ($st->execute()) {
                        $st->close();
                        $c->close();
                        flash("ok", "Destaque do imóvel atualizado.");
                        header("Location: PainelFuncionario.php#imoveis");
                        exit();
                    }
                    error_log("Erro ao atualizar destaque do imóvel: " . $st->error);
                    $st->close();
                    $erro = "Não foi possível atualizar o destaque do imóvel.";
                }
            }
        } else {
            $erro = "Ação inválida.";
        }
    }
}

$resumo = $c->query(
    "SELECT
        (SELECT COUNT(*) FROM imoveis WHERE status_imovel = 'disponivel') AS total_imoveis,
        (SELECT COUNT(*) FROM visitas WHERE status_visita = 'agendada') AS visitas_pendentes,
        (SELECT COUNT(*) FROM visitas WHERE status_visita = 'confirmada') AS visitas_confirmadas,
        (SELECT COUNT(*) FROM contatos WHERE status_contato = 'nova') AS mensagens_novas,
        (SELECT COUNT(*) FROM funcionarios WHERE ativo_func = 1) AS funcionarios_ativos"
);
if (!$resumo) {
    error_log("Erro ao carregar resumo do painel: " . $c->error);
    http_response_code(500);
    exit("Não foi possível carregar os dados do painel. Execute os arquivos SQL do sistema, incluindo migracao_painel_funcionarios.sql, no banco velmoraimoveis.");
}
$resumo = $resumo->fetch_assoc();

$imoveis = [];
$r = $c->query("SELECT id_imovel, titulo_imovel, local_imovel, tipo_imovel, preco_imovel, quartos_imovel,
                       banheiros_imovel, vagas_imovel, area_imovel, img_imovel, descricao_imovel,
                       status_imovel, destaque_imovel
                FROM imoveis ORDER BY id_imovel DESC LIMIT 50");
if (!$r) {
    error_log("Erro ao carregar imóveis: " . $c->error);
    http_response_code(500);
    exit("Não foi possível carregar os imóveis. Execute migracao_painel_funcionarios.sql no banco velmoraimoveis.");
}
while ($row = $r->fetch_assoc()) {
    $imoveis[] = $row;
}

$cargosDisponiveis = [];
if ($podeCadastrar) {
    $st = $c->prepare("SELECT id_cargo, nome_cargo FROM cargos WHERE nivel_cargo < ? ORDER BY nivel_cargo DESC");
    if (!$st) {
        error_log("Erro ao carregar cargos disponíveis: " . $c->error);
        http_response_code(500);
        exit("Não foi possível carregar os cargos disponíveis.");
    }
    $st->bind_param("i", $nivelCargo);
    $st->execute();
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) {
        $cargosDisponiveis[] = $row;
    }
    $st->close();
}
$c->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel da equipe — Velmora Imóveis</title>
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
      <a href="#resumo">Resumo</a>
        <a href="VisitasFuncionario.php">Visitas</a>
        <a href="MensagensFuncionario.php">Mensagens</a>
      <a href="#imoveis">Imóveis</a>
      <?php if ($ehCargoAlto): ?><a href="FuncionariosFuncionario.php">Equipe</a><?php endif; ?>
        <a href="Sobre.php?perfil=funcionario">Sobre nós</a>
      <a href="PerfilFuncionario.php" class="func-nav-perfil">Meu perfil</a>
      <a href="logoutFuncionario.php">Sair</a>
    </nav>
  </div>
</header>

<main class="container painel-func">
  <section class="painel-boas-vindas">
    <div>
      <span class="eyebrow small">Área da equipe · <?= e($funcionario["nome_cargo"]) ?></span>
      <h1>Painel da <em>Velmora</em></h1>
      <p>Olá, <?= e($funcionario["nome_func"]) ?>. Acompanhe a operação da imobiliária por aqui.</p>
    </div>
  </section>

  <?php if (!empty($_SESSION["flash"])): ?>
    <?= alerta($_SESSION["flash"]["tipo"], $_SESSION["flash"]["msg"]) ?>
    <?php unset($_SESSION["flash"]); ?>
  <?php endif; ?>
  <?php if ($erro): ?>
    <?= alerta("erro", $erro) ?>
  <?php endif; ?>

  <section class="func-resumo" id="resumo" aria-label="Resumo da imobiliária">
    <article class="glass func-indicador"><strong><?= (int)$resumo["total_imoveis"] ?></strong><span>Imóveis disponíveis</span></article>
    <article class="glass func-indicador"><strong><?= (int)$resumo["visitas_pendentes"] ?></strong><span>Aguardando confirmação</span></article>
    <article class="glass func-indicador"><strong><?= (int)$resumo["visitas_confirmadas"] ?></strong><span>Visitas confirmadas</span></article>
    <article class="glass func-indicador"><strong><?= (int)$resumo["mensagens_novas"] ?></strong><span>Mensagens novas</span></article>
    <article class="glass func-indicador"><strong><?= (int)$resumo["funcionarios_ativos"] ?></strong><span>Funcionários ativos</span></article>
  </section>

  <section class="func-acessos">
    <a class="painel glass func-acesso" href="VisitasFuncionario.php">
      <span class="eyebrow small">Agenda</span><h2>Gerenciar visitas</h2>
      <p>Acesse os horários, confirme visitas e responda às mensagens dos clientes.</p>
      <strong><?= (int)$resumo["visitas_pendentes"] ?> aguardando confirmação · <?= (int)$resumo["visitas_confirmadas"] ?> confirmadas</strong>
    </a>
    <a class="painel glass func-acesso" href="MensagensFuncionario.php">
      <span class="eyebrow small">Atendimento</span><h2>Mensagens</h2>
      <p>Leia as mensagens recebidas e responda pela área do cliente.</p>
      <strong><?= (int)$resumo["mensagens_novas"] ?> sem resposta</strong>
    </a>
  </section>

  <section class="painel glass func-secao" id="imoveis">
    <div class="func-secao-topo"><div><span class="eyebrow small">Portfólio</span><h2>Imóveis</h2></div><span class="status"><?= count($imoveis) ?> exibidos</span></div>
    <?php if ($ehCargoAlto): ?>
    <form method="post" class="func-form">
      <h3>Cadastrar imóvel</h3>
      <?= csrf_campo() ?><input type="hidden" name="acao" value="cadastrar_imovel">
      <div class="input-row">
        <div class="input-group"><label for="titulo_imovel">Título</label><input id="titulo_imovel" name="titulo_imovel" maxlength="120" required></div>
        <div class="input-group"><label for="local_imovel">Localização</label><input id="local_imovel" name="local_imovel" maxlength="150" required></div>
      </div>
      <div class="func-campos-imovel">
        <div class="input-group"><label for="tipo_imovel">Tipo</label><select id="tipo_imovel" name="tipo_imovel"><option>Venda</option><option>Aluguel</option></select></div>
        <div class="input-group"><label for="preco_imovel">Preço (R$)</label><input id="preco_imovel" name="preco_imovel" type="number" min="0.01" step="0.01" required></div>
        <div class="input-group"><label for="quartos_imovel">Quartos</label><input id="quartos_imovel" name="quartos_imovel" type="number" min="0" value="0" required></div>
        <div class="input-group"><label for="banheiros_imovel">Banheiros</label><input id="banheiros_imovel" name="banheiros_imovel" type="number" min="0" value="0" required></div>
        <div class="input-group"><label for="vagas_imovel">Vagas</label><input id="vagas_imovel" name="vagas_imovel" type="number" min="0" value="0" required></div>
        <div class="input-group"><label for="area_imovel">Área (m²)</label><input id="area_imovel" name="area_imovel" type="number" min="0" value="0" required></div>
      </div>
      <div class="input-group"><label for="descricao_imovel">Descrição</label><textarea id="descricao_imovel" name="descricao_imovel" rows="4" maxlength="10000"></textarea></div>
      <div class="input-group"><label for="img_imovel">Caminho da imagem (opcional)</label><input id="img_imovel" name="img_imovel" maxlength="255" placeholder="img/imovel.jpg"></div>
      <button class="btn btn-gold" type="submit">Cadastrar imóvel</button>
    </form>
    <?php else: ?>
      <p class="muted">A edição e o cadastro de imóveis estão disponíveis para Dono, Diretor e Gerente.</p>
    <?php endif; ?>
    <?php if ($imoveis): ?>
      <div class="func-tabela-wrap"><table class="func-tabela">
        <thead><tr><th>Imóvel</th><th>Tipo / status</th><th>Preço</th><th>Detalhes</th><th>Destaque</th></tr></thead>
        <tbody><?php foreach ($imoveis as $imovel): ?>
          <tr>
            <td><?= e($imovel["titulo_imovel"]) ?><small><?= e($imovel["local_imovel"]) ?></small></td>
            <td><?= e($imovel["tipo_imovel"]) ?><small><?= e(rotulo_status_imovel($imovel["status_imovel"])) ?></small></td>
            <td>R$ <?= number_format((float)$imovel["preco_imovel"], 2, ",", ".") ?></td>
            <td><details class="func-imovel-detalhes"><summary>Ver detalhes</summary>
              <p><?= e($imovel["descricao_imovel"] ?: "Sem descrição cadastrada.") ?></p>
              <small><?= (int)$imovel["quartos_imovel"] ?> quartos · <?= (int)$imovel["banheiros_imovel"] ?> banheiros · <?= (int)$imovel["vagas_imovel"] ?> vagas · <?= (int)$imovel["area_imovel"] ?> m²</small>
              <?php if ($imovel["img_imovel"]): ?><small>Imagem: <?= e($imovel["img_imovel"]) ?></small><?php endif; ?>
              <?php if ($ehCargoAlto): ?>
                <details class="func-imovel-editar"><summary>Editar imóvel</summary>
                  <form method="post" class="func-form">
                    <?= csrf_campo() ?><input type="hidden" name="acao" value="editar_imovel"><input type="hidden" name="id_imovel" value="<?= (int)$imovel["id_imovel"] ?>">
                    <div class="input-group"><label>Título<input name="titulo_imovel" maxlength="120" value="<?= e($imovel["titulo_imovel"]) ?>" required></label></div>
                    <div class="input-group"><label>Localização<input name="local_imovel" maxlength="150" value="<?= e($imovel["local_imovel"]) ?>" required></label></div>
                    <div class="func-campos-imovel">
                      <div class="input-group"><label>Tipo<select name="tipo_imovel"><option value="Venda" <?= $imovel["tipo_imovel"] === "Venda" ? "selected" : "" ?>>Venda</option><option value="Aluguel" <?= $imovel["tipo_imovel"] === "Aluguel" ? "selected" : "" ?>>Aluguel</option></select></label></div>
                      <div class="input-group"><label>Preço<input name="preco_imovel" type="number" min="0.01" step="0.01" value="<?= e($imovel["preco_imovel"]) ?>" required></label></div>
                      <div class="input-group"><label>Quartos<input name="quartos_imovel" type="number" min="0" value="<?= (int)$imovel["quartos_imovel"] ?>" required></label></div>
                      <div class="input-group"><label>Banheiros<input name="banheiros_imovel" type="number" min="0" value="<?= (int)$imovel["banheiros_imovel"] ?>" required></label></div>
                      <div class="input-group"><label>Vagas<input name="vagas_imovel" type="number" min="0" value="<?= (int)$imovel["vagas_imovel"] ?>" required></label></div>
                      <div class="input-group"><label>Área (m²)<input name="area_imovel" type="number" min="0" value="<?= (int)$imovel["area_imovel"] ?>" required></label></div>
                    </div>
                    <div class="input-group"><label>Status<select name="status_imovel"><option value="disponivel" <?= $imovel["status_imovel"] === "disponivel" ? "selected" : "" ?>>Disponível</option><option value="vendido" <?= $imovel["status_imovel"] === "vendido" ? "selected" : "" ?>>Vendido</option><option value="alugado" <?= $imovel["status_imovel"] === "alugado" ? "selected" : "" ?>>Alugado</option><option value="indisponivel" <?= $imovel["status_imovel"] === "indisponivel" ? "selected" : "" ?>>Indisponível</option></select></label></div>
                    <div class="input-group"><label>Descrição<textarea name="descricao_imovel" rows="4" maxlength="10000"><?= e($imovel["descricao_imovel"]) ?></textarea></label></div>
                    <div class="input-group"><label>Caminho da imagem<input name="img_imovel" maxlength="255" value="<?= e($imovel["img_imovel"]) ?>"></label></div>
                    <button class="btn btn-gold" type="submit">Salvar imóvel</button>
                  </form>
                </details>
              <?php endif; ?>
            </details></td>
            <td><?php if ($ehCargoAlto && $imovel["status_imovel"] === "disponivel"): ?>
              <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="alternar_destaque"><input type="hidden" name="id_imovel" value="<?= (int)$imovel["id_imovel"] ?>"><input type="hidden" name="destaque_imovel" value="<?= (int)!$imovel["destaque_imovel"] ?>"><button class="btn btn-outline btn-sm" type="submit"><?= (int)$imovel["destaque_imovel"] ? "Remover destaque" : "Destacar" ?></button></form>
            <?php else: ?><?= (int)$imovel["destaque_imovel"] ? "Sim" : "Não" ?><?php endif; ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </section>

  <?php if ($ehCargoAlto || $podeCadastrar): ?>
  <section class="painel glass func-secao" id="equipe">
    <div class="func-secao-topo"><div><span class="eyebrow small">Pessoas</span><h2>Equipe</h2></div></div>
    <?php if ($ehCargoAlto): ?>
      <p class="muted">Os dados completos dos funcionários são restritos a Dono, Diretor e Gerente.</p>
      <a class="btn btn-outline" href="FuncionariosFuncionario.php">Consultar perfis da equipe</a>
    <?php endif; ?>
    <?php if ($podeCadastrar && $cargosDisponiveis): ?>
      <form method="post" enctype="multipart/form-data" class="func-form">
        <h3>Cadastrar funcionário</h3>
        <p class="muted">Cadastre funcionários em cargos abaixo do seu nível. CPF válido é obrigatório; a foto pode ser adicionada agora ou pelo perfil.</p>
        <?= csrf_campo() ?><input type="hidden" name="acao" value="cadastrar_funcionario">
        <div class="input-row">
          <div class="input-group"><label for="nome_func">Nome</label><input id="nome_func" name="nome_func" maxlength="100" required></div>
          <div class="input-group"><label for="email_func">E-mail</label><input id="email_func" name="email_func" type="email" maxlength="150" required></div>
        </div>
        <div class="input-row">
          <div class="input-group"><label for="telefone_func">Telefone</label><input id="telefone_func" name="telefone_func" maxlength="20"></div>
          <div class="input-group"><label for="cpf_func">CPF</label><input id="cpf_func" name="cpf_func" inputmode="numeric" maxlength="14" placeholder="000.000.000-00" required></div>
        </div>
        <div class="input-row">
          <div class="input-group"><label for="senha_func">Senha inicial</label><input id="senha_func" name="senha_func" type="password" minlength="10" autocomplete="new-password" required></div>
          <div class="input-group"><label for="foto_func">Foto (JPG, PNG ou WebP, até 5 MB)</label><input id="foto_func" name="foto_func" type="file" accept="image/jpeg,image/png,image/webp"></div>
        </div>
        <div class="input-group"><label for="id_cargo">Cargo</label><select id="id_cargo" name="id_cargo" required><option value="">Selecione</option><?php foreach ($cargosDisponiveis as $cargo): ?><option value="<?= (int)$cargo["id_cargo"] ?>"><?= e($cargo["nome_cargo"]) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-gold" type="submit">Cadastrar funcionário</button>
      </form>
    <?php elseif ($podeCadastrar): ?>
      <p class="muted">Não há cargos abaixo do seu disponíveis para cadastro.</p>
    <?php else: ?>
      <p class="muted">O cadastro de funcionários está disponível apenas para Dono, Diretor e Gerente.</p>
    <?php endif; ?>

  </section>
  <?php endif; ?>
</main>
</body>
</html>
